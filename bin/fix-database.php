<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Environment;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command must be run from the command line.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
require_once $basePath . '/app/Helpers/functions.php';

spl_autoload_register(static function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = $basePath . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

Environment::load($basePath . '/.env');
$databaseConfig = require $basePath . '/config/database.php';

/**
 * Check whether a column exists on the given table in the active database.
 */
function hasColumn(PDO $pdo, string $dbName, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = :column
         LIMIT 1'
    );
    $stmt->execute(['schema' => $dbName, 'table' => $table, 'column' => $column]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Check whether an index exists on the given table in the active database.
 */
function hasIndex(PDO $pdo, string $dbName, string $table, string $indexName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND INDEX_NAME = :index_name
         LIMIT 1'
    );
    $stmt->execute(['schema' => $dbName, 'table' => $table, 'index_name' => $indexName]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Check whether a foreign key constraint exists in the active database.
 */
function hasForeignKey(PDO $pdo, string $dbName, string $constraintName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM information_schema.REFERENTIAL_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = :schema AND CONSTRAINT_NAME = :name
         LIMIT 1'
    );
    $stmt->execute(['schema' => $dbName, 'name' => $constraintName]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Add missing columns to an existing table based on column => ALTER fragment pairs.
 *
 * @param array<string, string> $columns
 */
function ensureColumns(PDO $pdo, string $dbName, string $table, array $columns): void
{
    foreach ($columns as $column => $alterSql) {
        if (!hasColumn($pdo, $dbName, $table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` {$alterSql}");
            echo " -> Added column '{$column}' to '{$table}'.\n";
        }
    }
}

/**
 * Ensure the `id` primary key column of each listed existing table has AUTO_INCREMENT.
 *
 * @param list<string> $tables
 */
function ensureAutoIncrementIds(PDO $pdo, string $dbName, array $tables): void
{
    $stmt = $pdo->prepare(
        'SELECT COLUMN_TYPE, EXTRA
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = \'id\'
         LIMIT 1'
    );

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach ($tables as $table) {
            $stmt->execute(['schema' => $dbName, 'table' => $table]);
            $col = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($col === false) {
                continue;
            }

            $extra = strtolower((string) ($col['EXTRA'] ?? ''));
            if (str_contains($extra, 'auto_increment')) {
                continue;
            }

            $colType = strtoupper((string) $col['COLUMN_TYPE']);
            $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` {$colType} NOT NULL AUTO_INCREMENT");
            echo " -> Enabled AUTO_INCREMENT on '{$table}.id'.\n";
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}

try {
    $dbName = (string) $databaseConfig['name'];
    echo "Connecting to database '{$dbName}'...\n";
    $pdo = Database::connection($databaseConfig);
    echo "Connected successfully!\n\n";

    // 1. Vehicles image column
    echo "[1/8] Checking 'image_path' in table 'vehicles'...\n";
    ensureColumns($pdo, $dbName, 'vehicles', [
        'image_path' => 'ADD COLUMN `image_path` VARCHAR(255) NULL AFTER `vehicle_model_id`',
    ]);

    // 2. Appointments booking type and cancellation columns/history
    echo "[2/8] Checking appointment workflow columns and 'appointment_cancellation_events'...\n";
    ensureColumns($pdo, $dbName, 'appointments', [
        'appointment_type' => "ADD COLUMN `appointment_type` ENUM('onsite', 'online') NOT NULL DEFAULT 'onsite' AFTER `appointment_code`",
        'cancellation_reason' => 'ADD COLUMN `cancellation_reason` VARCHAR(500) NULL AFTER `admin_note`',
        'cancellation_status' => "ADD COLUMN `cancellation_status` ENUM('none', 'requested', 'approved', 'rejected') NOT NULL DEFAULT 'none' AFTER `cancellation_reason`",
        'cancellation_requested_at' => 'ADD COLUMN `cancellation_requested_at` DATETIME NULL AFTER `cancellation_status`',
        'cancellation_decided_by' => 'ADD COLUMN `cancellation_decided_by` BIGINT UNSIGNED NULL AFTER `cancellation_requested_at`',
        'cancellation_decided_at' => 'ADD COLUMN `cancellation_decided_at` DATETIME NULL AFTER `cancellation_decided_by`',
    ]);
    if (!hasIndex($pdo, $dbName, 'appointments', 'idx_appointments_cancellation_status')) {
        $pdo->exec('ALTER TABLE `appointments` ADD KEY `idx_appointments_cancellation_status` (`cancellation_status`, `cancellation_requested_at`)');
        echo " -> Added index 'idx_appointments_cancellation_status'.\n";
    }
    if (!hasForeignKey($pdo, $dbName, 'fk_appointments_cancellation_decider')) {
        $pdo->exec(
            'ALTER TABLE `appointments`
             ADD CONSTRAINT `fk_appointments_cancellation_decider`
             FOREIGN KEY (`cancellation_decided_by`) REFERENCES `users` (`id`)
             ON UPDATE CASCADE ON DELETE SET NULL'
        );
        echo " -> Added foreign key 'fk_appointments_cancellation_decider'.\n";
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `appointment_cancellation_events` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `appointment_id` BIGINT UNSIGNED NOT NULL,
            `actor_id` BIGINT UNSIGNED NULL,
            `action` ENUM('requested', 'approved', 'rejected') NOT NULL,
            `reason` VARCHAR(500) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_appointment_cancellation_events_appointment` (`appointment_id`, `created_at`),
            KEY `idx_appointment_cancellation_events_actor` (`actor_id`, `created_at`),
            CONSTRAINT `fk_appointment_cancellation_events_appointment`
                FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
                ON UPDATE CASCADE ON DELETE RESTRICT,
            CONSTRAINT `fk_appointment_cancellation_events_actor`
                FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)
                ON UPDATE CASCADE ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");

    // 3. Password resets
    echo "[3/8] Checking table 'password_resets'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `password_resets` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `token` CHAR(64) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_password_resets_token` (`token`),
            KEY `idx_password_resets_user` (`user_id`),
            CONSTRAINT `fk_password_resets_user`
                FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
                ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");

    // 4. Garage booking schedule
    echo "[4/8] Checking tables 'garage_business_hours' & 'garage_closed_dates'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `garage_business_hours` (
            `weekday` TINYINT UNSIGNED NOT NULL,
            `is_open` TINYINT(1) NOT NULL DEFAULT 1,
            `opens_at` TIME NOT NULL,
            `closes_at` TIME NOT NULL,
            `slot_interval_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
            `slot_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            `daily_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`weekday`),
            CONSTRAINT `chk_garage_business_hours_weekday` CHECK (`weekday` BETWEEN 1 AND 7),
            CONSTRAINT `chk_garage_business_hours_times` CHECK (`closes_at` > `opens_at`),
            CONSTRAINT `chk_garage_business_hours_interval` CHECK (`slot_interval_minutes` BETWEEN 5 AND 240),
            CONSTRAINT `chk_garage_business_hours_capacity` CHECK (`slot_capacity` > 0 AND `daily_capacity` > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $pdo->exec("
        INSERT IGNORE INTO `garage_business_hours`
            (`weekday`, `is_open`, `opens_at`, `closes_at`, `slot_interval_minutes`, `slot_capacity`, `daily_capacity`)
        VALUES
            (1, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (2, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (3, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (4, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (5, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (6, 1, '07:30:00', '22:00:00', 30, 1, 15),
            (7, 1, '07:30:00', '22:00:00', 30, 1, 15);
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `garage_closed_dates` (
            `closed_date` DATE NOT NULL,
            `reason` VARCHAR(255) NULL,
            `created_by` BIGINT UNSIGNED NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`closed_date`),
            KEY `idx_garage_closed_dates_creator` (`created_by`),
            CONSTRAINT `fk_garage_closed_dates_creator` FOREIGN KEY (`created_by`)
                REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 5. Service catalog & service_code
    echo "[5/8] Checking 'service_categories', 'services', and 'services.service_code'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `service_categories` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_service_categories_name` (`name`),
            KEY `idx_service_categories_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `services` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `category_id` BIGINT UNSIGNED NOT NULL,
            `service_code` VARCHAR(40) NULL,
            `name` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `duration` INT UNSIGNED NOT NULL DEFAULT 60,
            `image` VARCHAR(255) NULL,
            `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_services_code` (`service_code`),
            KEY `idx_service_category` (`category_id`),
            CONSTRAINT `fk_services_category_ensure` FOREIGN KEY (`category_id`)
                REFERENCES `service_categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    ensureColumns($pdo, $dbName, 'services', [
        'service_code' => 'ADD COLUMN `service_code` VARCHAR(40) NULL AFTER `category_id`',
    ]);
    if (!hasIndex($pdo, $dbName, 'services', 'uq_services_code')) {
        $pdo->exec('ALTER TABLE `services` ADD UNIQUE KEY `uq_services_code` (`service_code`)');
        echo " -> Added unique index 'uq_services_code' to 'services'.\n";
    }
    $pdo->exec("
        UPDATE `services`
        SET `service_code` = CONCAT('DV-', LPAD(`id`, 4, '0'))
        WHERE `service_code` IS NULL OR TRIM(`service_code`) = ''
    ");

    // 6. Maintenance ticket tables
    echo "[6/8] Checking tables 'maintenance_tickets', 'maintenance_details', 'maintenance_histories'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `maintenance_tickets` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `appointment_id` BIGINT UNSIGNED NOT NULL,
            `vehicle_id` BIGINT UNSIGNED NOT NULL,
            `admin_id` BIGINT UNSIGNED NOT NULL,
            `ticket_code` VARCHAR(30) NOT NULL,
            `mileage` INT UNSIGNED NOT NULL DEFAULT 0,
            `initial_condition` TEXT NULL,
            `diagnosis` TEXT NULL,
            `result` TEXT NULL,
            `status` ENUM('received', 'diagnosing', 'in_progress', 'waiting_parts', 'quality_check', 'completed', 'cancelled') NOT NULL DEFAULT 'received',
            `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `completed_at` DATETIME NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `appointment_id` (`appointment_id`),
            UNIQUE KEY `ticket_code` (`ticket_code`),
            KEY `admin_id` (`admin_id`),
            KEY `idx_ticket_vehicle` (`vehicle_id`),
            KEY `idx_ticket_status` (`status`),
            CONSTRAINT `maintenance_tickets_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
            CONSTRAINT `maintenance_tickets_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
            CONSTRAINT `maintenance_tickets_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `maintenance_details` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `ticket_id` BIGINT UNSIGNED NOT NULL,
            `service_id` BIGINT UNSIGNED NULL,
            `item_name` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `status` ENUM('pending', 'in_progress', 'completed', 'skipped') NOT NULL DEFAULT 'pending',
            `note` TEXT NULL,
            PRIMARY KEY (`id`),
            KEY `service_id` (`service_id`),
            KEY `idx_detail_ticket` (`ticket_id`),
            CONSTRAINT `maintenance_details_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`) ON DELETE CASCADE,
            CONSTRAINT `maintenance_details_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `maintenance_histories` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `ticket_id` BIGINT UNSIGNED NOT NULL,
            `admin_id` BIGINT UNSIGNED NOT NULL,
            `old_status` VARCHAR(30) NULL,
            `new_status` VARCHAR(30) NOT NULL,
            `description` TEXT NOT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `admin_id` (`admin_id`),
            KEY `idx_history_ticket` (`ticket_id`, `created_at`),
            CONSTRAINT `maintenance_histories_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`) ON DELETE CASCADE,
            CONSTRAINT `maintenance_histories_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");

    // 7. Invoices, payments, reviews, notifications
    echo "[7/8] Checking tables 'invoices', 'invoice_details', 'payments', 'reviews', 'notifications'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `invoices` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `ticket_id` BIGINT UNSIGNED NOT NULL,
            `invoice_code` VARCHAR(30) NOT NULL,
            `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `status` ENUM('unpaid', 'partial', 'paid', 'cancelled') NOT NULL DEFAULT 'unpaid',
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `ticket_id` (`ticket_id`),
            UNIQUE KEY `invoice_code` (`invoice_code`),
            CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `invoice_details` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `invoice_id` BIGINT UNSIGNED NOT NULL,
            `item_name` VARCHAR(150) NOT NULL,
            `item_type` ENUM('service', 'part', 'other') NOT NULL DEFAULT 'service',
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `unit_price` DECIMAL(12,2) NOT NULL,
            `total_price` DECIMAL(12,2) NOT NULL,
            PRIMARY KEY (`id`),
            KEY `invoice_id` (`invoice_id`),
            CONSTRAINT `invoice_details_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payments` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `invoice_id` BIGINT UNSIGNED NOT NULL,
            `payment_code` VARCHAR(50) NOT NULL,
            `payment_method` ENUM('cash', 'bank_transfer', 'online') NOT NULL,
            `provider` VARCHAR(50) NULL,
            `transaction_code` VARCHAR(150) NULL,
            `amount` DECIMAL(12,2) NOT NULL,
            `status` ENUM('pending', 'success', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
            `paid_at` DATETIME NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `payment_code` (`payment_code`),
            KEY `idx_payment_invoice` (`invoice_id`),
            KEY `idx_payment_transaction` (`transaction_code`),
            CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reviews` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `ticket_id` BIGINT UNSIGNED NOT NULL,
            `rating` TINYINT UNSIGNED NOT NULL,
            `comment` TEXT NULL,
            `status` ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `ticket_id` (`ticket_id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
            CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `title` VARCHAR(150) NOT NULL,
            `content` TEXT NOT NULL,
            `type` VARCHAR(50) NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_notification_user` (`user_id`, `is_read`),
            CONSTRAINT `fk_notifications_user_ensure` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ");

    // 8. FAQs and Contact Messages
    echo "[8/9] Checking tables 'faqs' and 'contact_messages'...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `faqs` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `question` VARCHAR(255) NOT NULL,
            `answer` TEXT NOT NULL,
            `category` VARCHAR(100) NULL,
            `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_faqs_status_category_sort` (`status`, `category`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `contact_messages` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `full_name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(20) NOT NULL,
            `subject` ENUM('tuvan', 'lichhen', 'baogia', 'khac') NOT NULL,
            `message` TEXT NOT NULL,
            `status` ENUM('new', 'read', 'closed') NOT NULL DEFAULT 'new',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_contact_messages_status_created` (`status`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $faqCount = (int) $pdo->query('SELECT COUNT(*) FROM `faqs`')->fetchColumn();
    if ($faqCount === 0) {
        $starterFaqs = [
            ['Gara có hỗ trợ giao nhận xe đến nhà không?', 'Có, AutoCare Hub hỗ trợ dịch vụ giao nhận xe tại nhà. Bạn có thể chọn dịch vụ "Giao nhận xe tại nhà" khi đặt lịch hoặc liên hệ trực tiếp để được hỗ trợ.', 'Dịch vụ', 1],
            ['Tôi có thể hủy lịch hẹn sau khi đã đặt không?', 'Có, khách hàng có thể hủy lịch hẹn thông qua mục "Lịch hẹn" trong tài khoản. Nếu lịch đã được gara xác nhận, vui lòng liên hệ trực tiếp để được hỗ trợ.', 'Lịch hẹn', 2],
            ['Phí sửa chữa được tính toán như thế nào?', 'Tổng tiền hóa đơn được tính từ các hạng mục sửa chữa, phụ tùng thay thế và công việc thực hiện. Bạn có thể xem chi tiết chi phí trong mục "Hóa đơn" trước khi thanh toán.', 'Hóa đơn', 3],
            ['Thời gian bảo dưỡng định kỳ thường mất bao lâu?', 'Thời gian bảo dưỡng định kỳ thường từ 45 đến 120 phút tùy vào gói dịch vụ. Bạn có thể xem thời lượng dự kiến tại trang chi tiết từng dịch vụ.', 'Dịch vụ', 4],
            ['Tôi cần mang theo giấy tờ gì khi đưa xe sửa chữa?', 'Vui lòng mang theo giấy phép lái xe, giấy chứng nhận đăng ký xe và thẻ bảo hiểm (nếu có) để gara hỗ trợ nhanh nhất.', 'Lịch hẹn', 5],
            ['Có thể thanh toán qua các phương thức nào?', 'AutoCare Hub hỗ trợ thanh toán tiền mặt, chuyển khoản ngân hàng và thanh toán trực tuyến qua cổng thanh toán.', 'Hóa đơn', 6],
            ['Lịch sử bảo dưỡng của tôi được lưu ở đâu?', 'Tất cả lịch sử bảo dưỡng, phiếu sửa chữa và hóa đơn được lưu trữ trong tài khoản của bạn tại mục "Tiến độ" và "Hóa đơn".', 'Tài khoản', 7],
            ['Tôi có thể cập nhật thông tin xe của mình không?', 'Có, bạn có thể thêm, sửa hoặc xóa phương tiện trong mục "Xe của tôi" trong tài khoản.', 'Tài khoản', 8],
        ];
        $insertFaq = $pdo->prepare(
            'INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`) VALUES (?, ?, ?, ?, 1)'
        );
        foreach ($starterFaqs as $faq) {
            $insertFaq->execute($faq);
        }
        echo " -> Seeded starter FAQs.\n";
    }

    // 9. Ensure AUTO_INCREMENT is enabled on id columns across all tables
    echo "[9/9] Verifying AUTO_INCREMENT on primary keys...\n";
    ensureAutoIncrementIds($pdo, $dbName, [
        'users',
        'vehicle_brands',
        'vehicle_models',
        'vehicles',
        'service_categories',
        'services',
        'appointments',
        'appointment_details',
        'appointment_cancellation_events',
        'maintenance_tickets',
        'maintenance_details',
        'maintenance_histories',
        'invoices',
        'invoice_details',
        'payments',
        'payment_webhooks',
        'reviews',
        'notifications',
        'password_resets',
        'system_settings',
        'vehicle_import_sessions',
        'vehicle_import_errors',
        'faqs',
        'contact_messages',
    ]);

    echo "\n============================================\n";
    echo "SUCCESS: Database '{$dbName}' has been updated completely!\n";
    echo "============================================\n";
} catch (Throwable $e) {
    fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
    exit(1);
}
