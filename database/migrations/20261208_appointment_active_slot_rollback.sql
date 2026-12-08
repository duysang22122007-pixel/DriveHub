USE autocare_hub;

SET @database_name = DATABASE();

SET @ddl = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'appointments'
          AND INDEX_NAME = 'uq_appointments_active_slot'
    ),
    'ALTER TABLE appointments DROP INDEX uq_appointments_active_slot',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'appointments'
          AND COLUMN_NAME = 'active_slot'
    ),
    'ALTER TABLE appointments DROP COLUMN active_slot',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
