-- Enforce one active booking per exact garage slot at the database level.
-- Rejected, completed, and cancelled appointments do not occupy a slot.
USE autocare_hub;

SET @database_name = DATABASE();

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'appointments'
          AND COLUMN_NAME = 'active_slot'
    ),
    'ALTER TABLE appointments
     ADD COLUMN active_slot DATETIME
     GENERATED ALWAYS AS (
         CASE
             WHEN status IN (''pending'', ''confirmed'', ''checked_in'')
             THEN TIMESTAMP(appointment_date, appointment_time)
             ELSE NULL
         END
     ) STORED',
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
          AND TABLE_NAME = 'appointments'
          AND INDEX_NAME = 'uq_appointments_active_slot'
    ),
    'ALTER TABLE appointments
     ADD UNIQUE KEY uq_appointments_active_slot (active_slot)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
