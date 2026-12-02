-- Ensure service codes, repair ticket tables, and billing/review tables exist
-- with AUTO_INCREMENT primary keys for Admin ticket creation and operations.
USE autocare_hub;
SET @database_name = DATABASE();

-- 1. Service catalog tables and service_code
CREATE TABLE IF NOT EXISTS service_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_categories_name (name),
    KEY idx_service_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    service_code VARCHAR(40) NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    duration INT UNSIGNED NOT NULL DEFAULT 60,
    image VARCHAR(255) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_code (service_code),
    KEY idx_service_category (category_id),
    CONSTRAINT fk_services_category_ensure FOREIGN KEY (category_id)
        REFERENCES service_categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'services'
          AND COLUMN_NAME = 'service_code'
    ),
    'ALTER TABLE services ADD COLUMN service_code VARCHAR(40) NULL AFTER category_id',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'services'
          AND INDEX_NAME = 'uq_services_code'
    ),
    'ALTER TABLE services ADD UNIQUE KEY uq_services_code (service_code)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

UPDATE services
SET service_code = CONCAT('DV-', LPAD(id, 4, '0'))
WHERE service_code IS NULL OR TRIM(service_code) = '';

-- 2. Maintenance ticket tables (Phiếu sửa chữa / dịch vụ)
CREATE TABLE IF NOT EXISTS maintenance_tickets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    appointment_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    ticket_code VARCHAR(30) NOT NULL,
    mileage INT UNSIGNED NOT NULL DEFAULT 0,
    initial_condition TEXT NULL,
    diagnosis TEXT NULL,
    result TEXT NULL,
    status ENUM('received', 'diagnosing', 'in_progress', 'waiting_parts', 'quality_check', 'completed', 'cancelled') NOT NULL DEFAULT 'received',
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY appointment_id (appointment_id),
    UNIQUE KEY ticket_code (ticket_code),
    KEY admin_id (admin_id),
    KEY idx_ticket_vehicle (vehicle_id),
    KEY idx_ticket_status (status),
    CONSTRAINT fk_maintenance_tickets_appointment FOREIGN KEY (appointment_id)
        REFERENCES appointments (id),
    CONSTRAINT fk_maintenance_tickets_vehicle FOREIGN KEY (vehicle_id)
        REFERENCES vehicles (id),
    CONSTRAINT fk_maintenance_tickets_admin FOREIGN KEY (admin_id)
        REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS maintenance_details (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED NULL,
    item_name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'in_progress', 'completed', 'skipped') NOT NULL DEFAULT 'pending',
    note TEXT NULL,
    PRIMARY KEY (id),
    KEY service_id (service_id),
    KEY idx_detail_ticket (ticket_id),
    CONSTRAINT fk_maintenance_details_ticket FOREIGN KEY (ticket_id)
        REFERENCES maintenance_tickets (id) ON DELETE CASCADE,
    CONSTRAINT fk_maintenance_details_service FOREIGN KEY (service_id)
        REFERENCES services (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS maintenance_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY admin_id (admin_id),
    KEY idx_history_ticket (ticket_id, created_at),
    CONSTRAINT fk_maintenance_histories_ticket FOREIGN KEY (ticket_id)
        REFERENCES maintenance_tickets (id) ON DELETE CASCADE,
    CONSTRAINT fk_maintenance_histories_admin FOREIGN KEY (admin_id)
        REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 3. Invoices, payments, reviews, and notifications used by ticket detail & completion flows
CREATE TABLE IF NOT EXISTS invoices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    invoice_code VARCHAR(30) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('unpaid', 'partial', 'paid', 'cancelled') NOT NULL DEFAULT 'unpaid',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ticket_id (ticket_id),
    UNIQUE KEY invoice_code (invoice_code),
    CONSTRAINT fk_invoices_ticket FOREIGN KEY (ticket_id)
        REFERENCES maintenance_tickets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS invoice_details (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_id BIGINT UNSIGNED NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    item_type ENUM('service', 'part', 'other') NOT NULL DEFAULT 'service',
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL,
    total_price DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id),
    KEY invoice_id (invoice_id),
    CONSTRAINT fk_invoice_details_invoice FOREIGN KEY (invoice_id)
        REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_id BIGINT UNSIGNED NOT NULL,
    payment_code VARCHAR(50) NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'online') NOT NULL,
    provider VARCHAR(50) NULL,
    transaction_code VARCHAR(150) NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY payment_code (payment_code),
    KEY idx_payment_invoice (invoice_id),
    KEY idx_payment_transaction (transaction_code),
    CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id)
        REFERENCES invoices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    ticket_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    status ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ticket_id (ticket_id),
    KEY user_id (user_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
        REFERENCES users (id),
    CONSTRAINT fk_reviews_ticket FOREIGN KEY (ticket_id)
        REFERENCES maintenance_tickets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    type VARCHAR(50) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notification_user (user_id, is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 4. Repair missing AUTO_INCREMENT on existing id primary keys (e.g. from older dumps)
SET FOREIGN_KEY_CHECKS = 0;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'maintenance_tickets' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE maintenance_tickets MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'maintenance_details' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE maintenance_details MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'maintenance_histories' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE maintenance_histories MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE invoices MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'invoice_details' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE invoice_details MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE payments MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE reviews MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE notifications MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'services' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE services MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name AND TABLE_NAME = 'service_categories' AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'
    ),
    'ALTER TABLE service_categories MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET FOREIGN_KEY_CHECKS = 1;
