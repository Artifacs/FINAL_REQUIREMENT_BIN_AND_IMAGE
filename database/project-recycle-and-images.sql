-- Upgrade an existing data_consulting_db on XAMPP MariaDB 10.4 or later.
-- Existing projects remain active and have no image until one is uploaded.
USE data_consulting_db;

ALTER TABLE projects
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS deleted_by INT UNSIGNED NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS image_data MEDIUMBLOB NULL,
    ADD COLUMN IF NOT EXISTS image_mime VARCHAR(32) NULL DEFAULT NULL,
    ADD INDEX IF NOT EXISTS idx_projects_client_deleted (client_id, deleted_at),
    ADD INDEX IF NOT EXISTS idx_projects_deleted (deleted_at, project_id);

SET @statement = IF(
    EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects'
          AND CONSTRAINT_NAME = 'fk_projects_deleted_by' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ),
    'DO 0',
    'ALTER TABLE projects ADD CONSTRAINT fk_projects_deleted_by FOREIGN KEY (deleted_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL'
);
PREPARE project_recycle_migration FROM @statement;
EXECUTE project_recycle_migration;
DEALLOCATE PREPARE project_recycle_migration;
