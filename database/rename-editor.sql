-- Upgrade an existing data_consulting_db on XAMPP MariaDB 10.4 or later.
-- Each table is upgraded in a single ALTER. Running this file again skips renamed columns.
USE data_consulting_db;

SET @statement = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'updated_by'
    ),
    'ALTER TABLE clients DROP FOREIGN KEY fk_clients_updated_by,
        CHANGE COLUMN updated_by last_updated_by INT UNSIGNED NULL DEFAULT NULL,
        ADD CONSTRAINT fk_clients_last_updated_by FOREIGN KEY (last_updated_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE editor_migration FROM @statement;
EXECUTE editor_migration;
DEALLOCATE PREPARE editor_migration;

SET @statement = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'updated_by'
    ),
    'ALTER TABLE projects DROP FOREIGN KEY fk_projects_updated_by,
        CHANGE COLUMN updated_by last_updated_by INT UNSIGNED NULL DEFAULT NULL,
        ADD CONSTRAINT fk_projects_last_updated_by FOREIGN KEY (last_updated_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE editor_migration FROM @statement;
EXECUTE editor_migration;
DEALLOCATE PREPARE editor_migration;
