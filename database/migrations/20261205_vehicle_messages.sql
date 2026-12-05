-- Add an owner-scoped message thread for each customer vehicle.
USE autocare_hub;

CREATE TABLE IF NOT EXISTS vehicle_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_vehicle_messages_vehicle_created (vehicle_id, created_at, id),
    KEY idx_vehicle_messages_vehicle_unread (vehicle_id, is_read, sender_id),
    CONSTRAINT fk_vehicle_messages_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_vehicle_messages_sender FOREIGN KEY (sender_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_vehicle_messages_content CHECK (CHAR_LENGTH(TRIM(message)) > 0)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
