-- Drink customization migration for an existing TMF3973_Project_Prototype database.
-- Select the existing project database in phpMyAdmin before running this script.
-- Safe to run more than once.

-- The application's custom PHP session handler requires this table.
CREATE TABLE IF NOT EXISTS `php_sessions` (
    `id` VARCHAR(128) NOT NULL,
    `data` MEDIUMBLOB NOT NULL,
    `timestamp` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_php_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add customization_notes only when it is not already present.
SET @customization_notes_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'order_items'
      AND COLUMN_NAME = 'customization_notes'
);

SET @customization_notes_sql = IF(
    @customization_notes_exists = 0,
    'ALTER TABLE order_items ADD COLUMN customization_notes VARCHAR(255) NULL',
    'SELECT 1'
);

PREPARE customization_notes_stmt FROM @customization_notes_sql;
EXECUTE customization_notes_stmt;
DEALLOCATE PREPARE customization_notes_stmt;

-- Normalize existing rows and match the fresh-install schema.
UPDATE order_items
SET customization_notes = ''
WHERE customization_notes IS NULL;

ALTER TABLE order_items
MODIFY COLUMN customization_notes VARCHAR(255) NOT NULL DEFAULT '';
