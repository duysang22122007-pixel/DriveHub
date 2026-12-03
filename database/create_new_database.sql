-- ============================================================================
-- AutoCare Hub / DriveHub - Complete New Database Creation Script
-- Creates a fresh, up-to-date database with all 26 tables, constraints,
-- indexes, and starter seed data (garage schedule, brands, service categories,
-- 22 services with service_code, and 8 starter FAQs).
--
-- Default target database name: autocare_hub_new
-- To use another name (e.g. autocare_hub), change the two lines below or run:
--   php bin/create-database.php <database_name>
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `autocare_hub_new`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE `autocare_hub_new`;

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Users & Password Resets
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
    `avatar` VARCHAR(255) NULL,
    `status` ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

-- ----------------------------------------------------------------------------
-- 2. Vehicle Catalog & Customer Vehicles
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `vehicle_brands` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `logo` VARCHAR(255) NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `data_source` VARCHAR(16) NOT NULL DEFAULT 'admin',
    `source_make_id` INT UNSIGNED NULL,
    `verification_status` VARCHAR(20) NOT NULL DEFAULT 'unverified',
    PRIMARY KEY (`id`),
    UNIQUE KEY `name` (`name`),
    UNIQUE KEY `uq_vehicle_brands_source_make_id_only` (`source_make_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `vehicle_models` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `year_from` SMALLINT UNSIGNED NULL,
    `year_to` SMALLINT UNSIGNED NULL,
    `image` VARCHAR(255) NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `data_source` VARCHAR(16) NOT NULL DEFAULT 'admin',
    `source_make_id` INT UNSIGNED NULL,
    `source_model_id` INT UNSIGNED NULL,
    `verification_status` VARCHAR(20) NOT NULL DEFAULT 'unverified',
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_vehicle_models_brand_name` (`brand_id`, `name`),
    UNIQUE KEY `uq_vehicle_models_source_ids_only` (`source_make_id`, `source_model_id`),
    KEY `idx_vehicle_models_brand_status` (`brand_id`, `status`),
    KEY `idx_vehicle_models_review_queue` (`data_source`, `verification_status`, `brand_id`, `id`),
    KEY `fk_vehicle_models_reviewed_by` (`reviewed_by`),
    CONSTRAINT `fk_vehicle_models_brand`
        FOREIGN KEY (`brand_id`) REFERENCES `vehicle_brands` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_vehicle_models_reviewed_by`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `vehicles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `brand_id` BIGINT UNSIGNED NOT NULL,
    `vehicle_model_id` BIGINT UNSIGNED NULL,
    `image_path` VARCHAR(255) NULL,
    `model` VARCHAR(100) NOT NULL,
    `license_plate` VARCHAR(20) NOT NULL,
    `manufacture_year` YEAR NULL,
    `color` VARCHAR(50) NULL,
    `current_mileage` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `license_plate` (`license_plate`),
    KEY `idx_vehicle_user` (`user_id`),
    KEY `idx_vehicle_brand` (`brand_id`),
    KEY `idx_vehicles_vehicle_model` (`vehicle_model_id`),
    CONSTRAINT `vehicles_ibfk_1`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `vehicles_ibfk_2`
        FOREIGN KEY (`brand_id`) REFERENCES `vehicle_brands` (`id`),
    CONSTRAINT `fk_vehicles_vehicle_model`
        FOREIGN KEY (`vehicle_model_id`) REFERENCES `vehicle_models` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `vehicle_import_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `mode` ENUM('brands', 'models', 'all') NOT NULL,
    `status` ENUM('queued', 'running', 'completed', 'completed_with_errors', 'failed') NOT NULL DEFAULT 'queued',
    `makes_payload` MEDIUMTEXT NOT NULL,
    `next_cursor` INT UNSIGNED NOT NULL DEFAULT 0,
    `makes_total` INT UNSIGNED NOT NULL DEFAULT 0,
    `makes_processed` INT UNSIGNED NOT NULL DEFAULT 0,
    `added_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `duplicate_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `error_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_error` TEXT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_vehicle_import_sessions_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vehicle_import_errors` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id` BIGINT UNSIGNED NOT NULL,
    `stage` VARCHAR(16) NOT NULL,
    `source_make_id` INT UNSIGNED NULL,
    `source_model_id` INT UNSIGNED NULL,
    `error_message` VARCHAR(500) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_vehicle_import_errors_session` (`session_id`, `id`),
    CONSTRAINT `fk_vehicle_import_errors_session`
        FOREIGN KEY (`session_id`) REFERENCES `vehicle_import_sessions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Service Catalog
-- ----------------------------------------------------------------------------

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
    CONSTRAINT `services_ibfk_1`
        FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- 4. Garage Schedule & Appointments
-- ----------------------------------------------------------------------------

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

CREATE TABLE IF NOT EXISTS `garage_closed_dates` (
    `closed_date` DATE NOT NULL,
    `reason` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`closed_date`),
    KEY `idx_garage_closed_dates_creator` (`created_by`),
    CONSTRAINT `fk_garage_closed_dates_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `vehicle_id` BIGINT UNSIGNED NOT NULL,
    `appointment_code` VARCHAR(30) NOT NULL,
    `appointment_type` ENUM('onsite', 'online') NOT NULL DEFAULT 'onsite',
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `note` TEXT NULL,
    `admin_note` TEXT NULL,
    `cancellation_reason` VARCHAR(500) NULL,
    `cancellation_status` ENUM('none', 'requested', 'approved', 'rejected') NOT NULL DEFAULT 'none',
    `cancellation_requested_at` DATETIME NULL,
    `cancellation_decided_by` BIGINT UNSIGNED NULL,
    `cancellation_decided_at` DATETIME NULL,
    `status` ENUM('pending', 'confirmed', 'rejected', 'checked_in', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `appointment_code` (`appointment_code`),
    KEY `idx_appointment_date` (`appointment_date`, `status`),
    KEY `idx_appointment_user` (`user_id`),
    KEY `idx_appointment_vehicle` (`vehicle_id`),
    KEY `idx_appointments_cancellation_status` (`cancellation_status`, `cancellation_requested_at`),
    KEY `fk_appointments_cancellation_decider` (`cancellation_decided_by`),
    CONSTRAINT `appointments_ibfk_1`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `appointments_ibfk_2`
        FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
    CONSTRAINT `fk_appointments_cancellation_decider`
        FOREIGN KEY (`cancellation_decided_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `appointment_details` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `appointment_id` BIGINT UNSIGNED NOT NULL,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `service_name` VARCHAR(150) NOT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `appointment_id` (`appointment_id`),
    KEY `service_id` (`service_id`),
    CONSTRAINT `appointment_details_ibfk_1`
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `appointment_details_ibfk_2`
        FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

-- ----------------------------------------------------------------------------
-- 5. Maintenance Tickets, Invoices, Payments & Reviews
-- ----------------------------------------------------------------------------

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
    CONSTRAINT `maintenance_tickets_ibfk_1`
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
    CONSTRAINT `maintenance_tickets_ibfk_2`
        FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
    CONSTRAINT `maintenance_tickets_ibfk_3`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `maintenance_details_ibfk_1`
        FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `maintenance_details_ibfk_2`
        FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `maintenance_histories_ibfk_1`
        FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `maintenance_histories_ibfk_2`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `invoices_ibfk_1`
        FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `invoice_details_ibfk_1`
        FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `payments_ibfk_1`
        FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `payment_webhooks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_id` BIGINT UNSIGNED NULL,
    `provider` VARCHAR(50) NOT NULL,
    `event_code` VARCHAR(150) NOT NULL,
    `transaction_code` VARCHAR(150) NULL,
    `payload` JSON NOT NULL,
    `status` ENUM('received', 'processed', 'failed') NOT NULL DEFAULT 'received',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `processed_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_provider_event` (`provider`, `event_code`),
    KEY `idx_webhook_transaction` (`transaction_code`),
    KEY `fk_webhook_payment` (`payment_id`),
    CONSTRAINT `fk_webhook_payment`
        FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `reviews_ibfk_1`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `reviews_ibfk_2`
        FOREIGN KEY (`ticket_id`) REFERENCES `maintenance_tickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- 6. Notifications, Settings, FAQs & Contact Messages
-- ----------------------------------------------------------------------------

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
    CONSTRAINT `notifications_ibfk_1`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 7. Seed Data (Garage Hours, Popular Brands, Service Categories & Services, FAQs)
-- ----------------------------------------------------------------------------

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

INSERT IGNORE INTO `vehicle_brands` (`name`, `status`) VALUES
    ('Toyota', 1),
    ('Honda', 1),
    ('Hyundai', 1),
    ('Kia', 1),
    ('Mazda', 1),
    ('Ford', 1),
    ('Mitsubishi', 1),
    ('VinFast', 1),
    ('Mercedes-Benz', 1),
    ('BMW', 1);

INSERT IGNORE INTO `service_categories` (`name`, `description`, `status`) VALUES
    ('Bảo dưỡng định kỳ', 'Kiểm tra, thay thế vật tư và bảo dưỡng theo từng mốc km, giúp xe vận hành ổn định.', 1),
    ('Sửa chữa chung và khắc phục sự cố', 'Chẩn đoán và xử lý các lỗi động cơ, hộp số, gầm, lái, phanh, điện và điện lạnh.', 1),
    ('Đồng sơn và phục hồi thân vỏ', 'Khắc phục thân vỏ, sơn sửa và xử lý các hư hỏng do va chạm.', 1),
    ('Chăm sóc và làm đẹp xe', 'Rửa xe, dọn nội thất, chăm sóc và bảo vệ bề mặt sơn.', 1),
    ('Lắp đặt phụ kiện và nâng cấp xe', 'Lắp đặt thiết bị an toàn, tiện ích và nâng cấp ánh sáng, âm thanh.', 1),
    ('Dịch vụ khẩn cấp và tiện ích', 'Hỗ trợ khẩn cấp, giao nhận xe và kiểm tra chẩn đoán lưu động.', 1);

-- 22 starter services
INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0001', 'Bảo dưỡng cấp 1 – 5.000 km', 'Kiểm tra nhanh các hệ thống thiết yếu, thay dầu và bổ sung dung dịch theo khuyến nghị.', 1200000.00, 0, 'assets/images/services/maintenance/maintenance-5000km.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Bảo dưỡng định kỳ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Bảo dưỡng cấp 1 – 5.000 km');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0002', 'Bảo dưỡng cấp 2 – 10.000 km', 'Mở rộng kiểm tra động cơ, hệ thống treo và các bộ phận hao mòn, thay thế vật tư định kỳ.', 2000000.00, 0, 'assets/images/services/maintenance/maintenance-10000km.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Bảo dưỡng định kỳ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Bảo dưỡng cấp 2 – 10.000 km');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0003', 'Bảo dưỡng cấp 3 – 20.000 km', 'Kiểm tra sâu hơn các hệ thống quan trọng, tập trung vào độ mài mòn và hiệu quả vận hành.', 3500000.00, 0, 'assets/images/services/maintenance/maintenance-20000km.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Bảo dưỡng định kỳ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Bảo dưỡng cấp 3 – 20.000 km');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0004', 'Bảo dưỡng cấp 4 – 40.000 km+', 'Bảo dưỡng lớn, kiểm tra toàn diện và thay thế các bộ phận hao mòn theo khuyến nghị.', 6500000.00, 0, 'assets/images/services/maintenance/maintenance-40000km.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Bảo dưỡng định kỳ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Bảo dưỡng cấp 4 – 40.000 km+');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0005', 'Kiểm tra xe trước chuyến đi xa / trước đăng kiểm', 'Kiểm tra tổng quát các hệ thống an toàn và vận hành trước hành trình dài hoặc trước kỳ đăng kiểm.', 300000.00, 0, 'assets/images/services/maintenance/pre-trip-inspection.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Bảo dưỡng định kỳ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Kiểm tra xe trước chuyến đi xa / trước đăng kiểm');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0006', 'Sửa chữa động cơ – hộp số', 'Chẩn đoán và sửa chữa các lỗi động cơ, hộp số, hệ thống truyền động và tiếng kêu bất thường.', 1500000.00, 0, 'assets/images/services/repair/engine-repair.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Sửa chữa chung và khắc phục sự cố'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Sửa chữa động cơ – hộp số');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0007', 'Sửa chữa hệ thống gầm – lái – phanh', 'Kiểm tra và xử lý các hư hỏng ở gầm, hệ thống lái, treo và phanh để đảm bảo an toàn.', 500000.00, 0, 'assets/images/services/repair/brake-repair.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Sửa chữa chung và khắc phục sự cố'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Sửa chữa hệ thống gầm – lái – phanh');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0008', 'Sửa chữa hệ thống điện – điện lạnh', 'Chẩn đoán lỗi điện, ắc quy, hệ thống sạc, điều hòa và điện lạnh trên xe.', 300000.00, 0, 'assets/images/services/repair/electrical-ac-repair.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Sửa chữa chung và khắc phục sự cố'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Sửa chữa hệ thống điện – điện lạnh');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0009', 'Dịch vụ lốp và mâm xe', 'Kiểm tra, thay thế, cân bằng và xử lý các vấn đề liên quan đến lốp, mâm và độ chụm bánh.', 100000.00, 0, 'assets/images/services/repair/tire-wheel.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Sửa chữa chung và khắc phục sự cố'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Dịch vụ lốp và mâm xe');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0010', 'Sơn dặm / sơn vá', 'Xử lý vết trầy xước, bong tróc hoặc hư hỏng nhỏ trên bề mặt sơn, hạn chế gỉ sét.', 800000.00, 0, 'assets/images/services/body-paint/spot-paint.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Đồng sơn và phục hồi thân vỏ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Sơn dặm / sơn vá');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0011', 'Sơn quây / sơn đổi màu toàn xe', 'Sơn lại toàn bộ hoặc một phần thân vỏ, phù hợp khi xe hư hỏng nhiều bề mặt hoặc cần đổi màu.', 15000000.00, 0, 'assets/images/services/body-paint/full-body-paint.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Đồng sơn và phục hồi thân vỏ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Sơn quây / sơn đổi màu toàn xe');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0012', 'Gò hàn và nắn khung gầm', 'Xử lý hư hỏng kết cấu do va chạm, gò hàn thân vỏ và nắn khung gầm theo tiêu chuẩn an toàn.', 2000000.00, 0, 'assets/images/services/body-paint/frame-repair.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Đồng sơn và phục hồi thân vỏ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Gò hàn và nắn khung gầm');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0013', 'Xử lý bảo hiểm thân vỏ', 'Hỗ trợ kiểm tra, ghi nhận và xử lý các hư hỏng thân vỏ thuộc phạm vi bảo hiểm.', 300000.00, 0, 'assets/images/services/body-paint/insurance-body.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Đồng sơn và phục hồi thân vỏ'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Xử lý bảo hiểm thân vỏ');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0014', 'Rửa xe và dọn nội thất', 'Rửa xe, vệ sinh nội thất và làm sạch các khu vực thường xuyên tiếp xúc.', 300000.00, 0, 'assets/images/services/detailing/wash-interior.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Chăm sóc và làm đẹp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Rửa xe và dọn nội thất');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0015', 'Chăm sóc ngoại thất', 'Chăm sóc bề mặt sơn, nhựa, kính và các chi tiết ngoại thất để duy trì độ bóng.', 500000.00, 0, 'assets/images/services/detailing/exterior-care.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Chăm sóc và làm đẹp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Chăm sóc ngoại thất');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0016', 'Bảo vệ và phủ bề mặt', 'Phủ lớp bảo vệ lên bề mặt sơn hoặc chi tiết ngoại thất, hạn chế bám bẩn và tác động môi trường.', 3000000.00, 0, 'assets/images/services/detailing/ceramic-coating.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Chăm sóc và làm đẹp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Bảo vệ và phủ bề mặt');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0017', 'Vệ sinh khoang máy', 'Vệ sinh khoang máy đúng cách, hạn chế nước xâm nhập cụm điện tử và giúp dễ phát hiện rò rỉ.', 300000.00, 0, 'assets/images/services/detailing/engine-bay-cleaning.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Chăm sóc và làm đẹp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Vệ sinh khoang máy');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0018', 'Lắp thiết bị an toàn và tiện ích', 'Tư vấn và lắp đặt camera, cảm biến, màn hình và các thiết bị hỗ trợ an toàn, tiện ích.', 300000.00, 0, 'assets/images/services/accessories/safety-accessories.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Lắp đặt phụ kiện và nâng cấp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Lắp thiết bị an toàn và tiện ích');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0019', 'Nâng cấp ánh sáng và âm thanh', 'Nâng cấp hệ thống chiếu sáng và âm thanh theo nhu cầu, phù hợp với xe và điều kiện sử dụng.', 500000.00, 0, 'assets/images/services/accessories/lighting-audio.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Lắp đặt phụ kiện và nâng cấp xe'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Nâng cấp ánh sáng và âm thanh');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0020', 'Cứu hộ giao thông 24/7', 'Hỗ trợ cứu hộ khi xe gặp sự cố trên đường, kết nối phương án vận chuyển xe về gara.', 500000.00, 0, 'assets/images/services/roadside/roadside-assistance.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Dịch vụ khẩn cấp và tiện ích'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Cứu hộ giao thông 24/7');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0021', 'Giao nhận xe tại nhà', 'Hỗ trợ nhận xe tại nhà hoặc địa điểm hẹn và giao lại sau khi hoàn tất dịch vụ.', 200000.00, 0, 'assets/images/services/roadside/home-pickup-delivery.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Dịch vụ khẩn cấp và tiện ích'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Giao nhận xe tại nhà');

INSERT INTO `services` (`category_id`, `service_code`, `name`, `description`, `price`, `duration`, `image`, `status`)
SELECT c.id, 'DV-0022', 'Kiểm tra xe và chẩn đoán lỗi', 'Kiểm tra tổng quát hoặc chẩn đoán lỗi theo triệu chứng bằng thiết bị đọc lỗi và kiểm tra trực tiếp.', 300000.00, 0, 'assets/images/services/roadside/diagnostics.jpg', 'active'
FROM `service_categories` c
WHERE c.name = 'Dịch vụ khẩn cấp và tiện ích'
  AND NOT EXISTS (SELECT 1 FROM `services` s WHERE s.name = 'Kiểm tra xe và chẩn đoán lỗi');

-- 8 starter FAQs
INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Gara có hỗ trợ giao nhận xe đến nhà không?',
       'Có, AutoCare Hub hỗ trợ dịch vụ giao nhận xe tại nhà. Bạn có thể chọn dịch vụ "Giao nhận xe tại nhà" khi đặt lịch hoặc liên hệ trực tiếp để được hỗ trợ.',
       'Dịch vụ', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Gara có hỗ trợ giao nhận xe đến nhà không?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Tôi có thể hủy lịch hẹn sau khi đã đặt không?',
       'Có, khách hàng có thể hủy lịch hẹn thông qua mục "Lịch hẹn" trong tài khoản. Nếu lịch đã được gara xác nhận, vui lòng liên hệ trực tiếp để được hỗ trợ.',
       'Lịch hẹn', 2, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Tôi có thể hủy lịch hẹn sau khi đã đặt không?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Phí sửa chữa được tính toán như thế nào?',
       'Tổng tiền hóa đơn được tính từ các hạng mục sửa chữa, phụ tùng thay thế và công việc thực hiện. Bạn có thể xem chi tiết chi phí trong mục "Hóa đơn" trước khi thanh toán.',
       'Hóa đơn', 3, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Phí sửa chữa được tính toán như thế nào?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Thời gian bảo dưỡng định kỳ thường mất bao lâu?',
       'Thời gian bảo dưỡng định kỳ thường từ 45 đến 120 phút tùy vào gói dịch vụ. Bạn có thể xem thời lượng dự kiến tại trang chi tiết từng dịch vụ.',
       'Dịch vụ', 4, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Thời gian bảo dưỡng định kỳ thường mất bao lâu?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Tôi cần mang theo giấy tờ gì khi đưa xe sửa chữa?',
       'Vui lòng mang theo giấy phép lái xe, giấy chứng nhận đăng ký xe và thẻ bảo hiểm (nếu có) để gara hỗ trợ nhanh nhất.',
       'Lịch hẹn', 5, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Tôi cần mang theo giấy tờ gì khi đưa xe sửa chữa?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Có thể thanh toán qua các phương thức nào?',
       'AutoCare Hub hỗ trợ thanh toán tiền mặt, chuyển khoản ngân hàng và thanh toán trực tuyến qua cổng thanh toán.',
       'Hóa đơn', 6, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Có thể thanh toán qua các phương thức nào?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Lịch sử bảo dưỡng của tôi được lưu ở đâu?',
       'Tất cả lịch sử bảo dưỡng, phiếu sửa chữa và hóa đơn được lưu trữ trong tài khoản của bạn tại mục "Tiến độ" và "Hóa đơn".',
       'Tài khoản', 7, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Lịch sử bảo dưỡng của tôi được lưu ở đâu?');

INSERT INTO `faqs` (`question`, `answer`, `category`, `sort_order`, `status`)
SELECT 'Tôi có thể cập nhật thông tin xe của mình không?',
       'Có, bạn có thể thêm, sửa hoặc xóa phương tiện trong mục "Xe của tôi" trong tài khoản.',
       'Tài khoản', 8, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `faqs` WHERE `question` = 'Tôi có thể cập nhật thông tin xe của mình không?');
