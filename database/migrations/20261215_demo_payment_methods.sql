-- Add account-scoped Demo payment methods and idempotency metadata.
-- This migration is intentionally created but must be reviewed before execution.
-- Existing payment_methods tables get missing idempotency columns and indexes below.
-- Core ownership/card columns are not synthesized because existing rows cannot be assigned safe values.
-- A present idempotency column with the wrong type/nullability deliberately triggers a duplicate-column error.
-- Unknown-column SELECTs below deliberately stop execution when a pre-existing schema definition mismatches.
USE autocare_hub;
SET @database_name = DATABASE();

CREATE TABLE IF NOT EXISTS payment_methods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(30) NOT NULL DEFAULT 'demo',
    provider_token CHAR(64) NOT NULL,
    card_brand VARCHAR(20) NOT NULL,
    last_four CHAR(4) NOT NULL,
    status ENUM('active', 'deleted') NOT NULL DEFAULT 'active',
    idempotency_key CHAR(64) NULL,
    request_identity CHAR(64) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_methods_provider_token (provider_token),
    UNIQUE KEY uq_payment_methods_user_idempotency (user_id, idempotency_key),
    KEY idx_payment_methods_user_status (user_id, status),
    CONSTRAINT fk_payment_methods_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

SET @payment_methods_definition_matches = (
    SELECT
        tables_info.ENGINE = 'InnoDB'
        AND tables_info.TABLE_COLLATION = 'utf8mb4_0900_ai_ci'
        AND (
            SELECT COUNT(*) = 9
            FROM information_schema.COLUMNS AS column_info
            WHERE column_info.TABLE_SCHEMA = @database_name
              AND column_info.TABLE_NAME = 'payment_methods'
              AND (
                  (column_info.COLUMN_NAME = 'id' AND column_info.COLUMN_TYPE = 'bigint unsigned' AND column_info.IS_NULLABLE = 'NO' AND column_info.EXTRA = 'auto_increment')
                  OR (column_info.COLUMN_NAME = 'user_id' AND column_info.COLUMN_TYPE = 'bigint unsigned' AND column_info.IS_NULLABLE = 'NO')
                  OR (column_info.COLUMN_NAME = 'provider' AND column_info.COLUMN_TYPE = 'varchar(30)' AND column_info.IS_NULLABLE = 'NO' AND column_info.COLUMN_DEFAULT = 'demo')
                  OR (column_info.COLUMN_NAME = 'provider_token' AND column_info.COLUMN_TYPE = 'char(64)' AND column_info.IS_NULLABLE = 'NO')
                  OR (column_info.COLUMN_NAME = 'card_brand' AND column_info.COLUMN_TYPE = 'varchar(20)' AND column_info.IS_NULLABLE = 'NO')
                  OR (column_info.COLUMN_NAME = 'last_four' AND column_info.COLUMN_TYPE = 'char(4)' AND column_info.IS_NULLABLE = 'NO')
                  OR (column_info.COLUMN_NAME = 'status' AND column_info.COLUMN_TYPE = 'enum(''active'',''deleted'')' AND column_info.IS_NULLABLE = 'NO' AND column_info.COLUMN_DEFAULT = 'active')
                  OR (column_info.COLUMN_NAME = 'created_at' AND column_info.COLUMN_TYPE = 'timestamp' AND column_info.IS_NULLABLE = 'YES' AND LOWER(column_info.COLUMN_DEFAULT) LIKE 'current_timestamp%')
                  OR (column_info.COLUMN_NAME = 'updated_at' AND column_info.COLUMN_TYPE = 'timestamp' AND column_info.IS_NULLABLE = 'YES' AND LOWER(column_info.COLUMN_DEFAULT) LIKE 'current_timestamp%' AND LOWER(column_info.EXTRA) LIKE '%on update current_timestamp%')
              )
        )
        AND EXISTS (
            SELECT 1
            FROM information_schema.STATISTICS AS primary_index
            WHERE primary_index.TABLE_SCHEMA = @database_name
              AND primary_index.TABLE_NAME = 'payment_methods'
              AND primary_index.INDEX_NAME = 'PRIMARY'
              AND primary_index.NON_UNIQUE = 0
              AND primary_index.SUB_PART IS NULL
            GROUP BY primary_index.INDEX_NAME
            HAVING COUNT(*) = 1
               AND SUM(primary_index.SEQ_IN_INDEX = 1 AND primary_index.COLUMN_NAME = 'id') = 1
        )
    FROM information_schema.TABLES AS tables_info
    WHERE tables_info.TABLE_SCHEMA = @database_name
      AND tables_info.TABLE_NAME = 'payment_methods'
);
SET @ddl = IF(
    @payment_methods_definition_matches,
    'SELECT 1',
    'SELECT __payment_methods_schema_definition_mismatch__'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @payment_tables_are_transactional = (
    SELECT COUNT(*) = 2
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = @database_name
      AND ENGINE = 'InnoDB'
      AND TABLE_NAME IN ('invoices', 'payments')
);
SET @payment_invoice_id_matches = (
    SELECT COUNT(*) = 1
    FROM information_schema.COLUMNS AS payment_column
    INNER JOIN information_schema.COLUMNS AS invoice_column
        ON invoice_column.TABLE_SCHEMA = payment_column.TABLE_SCHEMA
        AND invoice_column.TABLE_NAME = 'invoices'
        AND invoice_column.COLUMN_NAME = 'id'
    WHERE payment_column.TABLE_SCHEMA = @database_name
      AND payment_column.TABLE_NAME = 'payments'
      AND payment_column.COLUMN_NAME = 'invoice_id'
      AND payment_column.COLUMN_TYPE = 'bigint unsigned'
      AND payment_column.IS_NULLABLE = 'NO'
      AND invoice_column.COLUMN_TYPE = payment_column.COLUMN_TYPE
      AND invoice_column.IS_NULLABLE = 'NO'
);
SET @ddl = IF(
    @payment_tables_are_transactional AND @payment_invoice_id_matches,
    'SELECT 1',
    'SELECT __payment_invoice_schema_is_not_compatible__'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payment_methods'
          AND COLUMN_NAME = 'idempotency_key'
    ),
    'ALTER TABLE payment_methods ADD COLUMN idempotency_key CHAR(64) NULL',
    IF(
        EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @database_name
              AND TABLE_NAME = 'payment_methods'
              AND COLUMN_NAME = 'idempotency_key'
              AND COLUMN_TYPE = 'char(64)'
              AND IS_NULLABLE = 'YES'
        ),
        'SELECT 1',
        'ALTER TABLE payment_methods ADD COLUMN idempotency_key CHAR(64) NULL'
    )
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payment_methods'
          AND NON_UNIQUE = 0
          AND SUB_PART IS NULL
          AND COLUMN_NAME = 'provider_token'
          AND SEQ_IN_INDEX = 1
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 1
    ),
    'ALTER TABLE payment_methods
     ADD UNIQUE KEY uq_payment_methods_provider_token (provider_token)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payment_methods'
          AND COLUMN_NAME = 'request_identity'
    ),
    'ALTER TABLE payment_methods ADD COLUMN request_identity CHAR(64) NULL',
    IF(
        EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @database_name
              AND TABLE_NAME = 'payment_methods'
              AND COLUMN_NAME = 'request_identity'
              AND COLUMN_TYPE = 'char(64)'
              AND IS_NULLABLE = 'YES'
        ),
        'SELECT 1',
        'ALTER TABLE payment_methods ADD COLUMN request_identity CHAR(64) NULL'
    )
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payment_methods'
          AND NON_UNIQUE = 0
          AND SUB_PART IS NULL
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 2
           AND SUM(SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'user_id') = 1
           AND SUM(SEQ_IN_INDEX = 2 AND COLUMN_NAME = 'idempotency_key') = 1
    ),
    'ALTER TABLE payment_methods
     ADD UNIQUE KEY uq_payment_methods_user_idempotency (user_id, idempotency_key)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payment_methods'
          AND NON_UNIQUE = 1
          AND SUB_PART IS NULL
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 2
           AND SUM(SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'user_id') = 1
           AND SUM(SEQ_IN_INDEX = 2 AND COLUMN_NAME = 'status') = 1
    ),
    'ALTER TABLE payment_methods
     ADD KEY idx_payment_methods_user_status (user_id, status)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.KEY_COLUMN_USAGE AS kcu
        INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS AS constraint_info
            ON constraint_info.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
            AND constraint_info.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
            AND constraint_info.TABLE_NAME = kcu.TABLE_NAME
        WHERE kcu.TABLE_SCHEMA = @database_name
          AND kcu.TABLE_NAME = 'payment_methods'
          AND kcu.COLUMN_NAME = 'user_id'
          AND kcu.REFERENCED_TABLE_NAME = 'users'
          AND kcu.REFERENCED_COLUMN_NAME = 'id'
          AND constraint_info.DELETE_RULE = 'CASCADE'
          AND constraint_info.UPDATE_RULE IN ('RESTRICT', 'NO ACTION')
        GROUP BY kcu.CONSTRAINT_NAME
        HAVING COUNT(*) = 1
    ),
    'SELECT 1',
    IF(
        EXISTS (
            SELECT 1
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = @database_name
              AND TABLE_NAME = 'payment_methods'
              AND COLUMN_NAME = 'user_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ),
        'SELECT __payment_methods_user_foreign_key_definition_mismatch__',
        'ALTER TABLE payment_methods
         ADD CONSTRAINT fk_payment_methods_user
         FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE'
    )
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payments'
          AND COLUMN_NAME = 'idempotency_key'
    ),
    'ALTER TABLE payments ADD COLUMN idempotency_key CHAR(64) NULL',
    IF(
        EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @database_name
              AND TABLE_NAME = 'payments'
              AND COLUMN_NAME = 'idempotency_key'
              AND COLUMN_TYPE = 'char(64)'
              AND IS_NULLABLE = 'YES'
        ),
        'SELECT 1',
        'ALTER TABLE payments ADD COLUMN idempotency_key CHAR(64) NULL'
    )
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payments'
          AND COLUMN_NAME = 'request_fingerprint'
    ),
    'ALTER TABLE payments ADD COLUMN request_fingerprint CHAR(64) NULL',
    IF(
        EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @database_name
              AND TABLE_NAME = 'payments'
              AND COLUMN_NAME = 'request_fingerprint'
              AND COLUMN_TYPE = 'char(64)'
              AND IS_NULLABLE = 'YES'
        ),
        'SELECT 1',
        'ALTER TABLE payments ADD COLUMN request_fingerprint CHAR(64) NULL'
    )
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @ddl = IF(
    NOT EXISTS (
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @database_name
          AND TABLE_NAME = 'payments'
          AND NON_UNIQUE = 0
          AND SUB_PART IS NULL
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 2
           AND SUM(SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'invoice_id') = 1
           AND SUM(SEQ_IN_INDEX = 2 AND COLUMN_NAME = 'idempotency_key') = 1
    ),
    'ALTER TABLE payments
     ADD UNIQUE KEY uq_payments_invoice_idempotency (invoice_id, idempotency_key)',
    'SELECT 1'
);
PREPARE migration_statement FROM @ddl;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
