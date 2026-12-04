-- =============================================================================
-- Migration: 003_base_prompts.sql
-- Description: Create base_prompts table and register Base Prompts screen in Metadata.
-- Dialect: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Base Prompts Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `base_prompts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `base_model_id` INT UNSIGNED NOT NULL,
    `image_number` INT NOT NULL,
    `positive` TEXT NOT NULL,
    `negative` TEXT NULL,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_base_prompts_base_model` FOREIGN KEY (`base_model_id`) REFERENCES `base_models` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Register Base Prompts Screen in Metadata Group
-- -----------------------------------------------------------------------------
INSERT INTO `screens` (`screen_key`, `name`, `category`, `sort_order`, `grouped`) VALUES
    ('base-prompts', 'Base Prompts', 'Metadata', 60, 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `sort_order` = VALUES(`sort_order`),
    `grouped` = VALUES(`grouped`),
    `modified` = CURRENT_TIMESTAMP;

-- -----------------------------------------------------------------------------
-- 3. Grant SuperAdmin Write Access to Base Prompts Screen
-- -----------------------------------------------------------------------------
INSERT INTO `role_permissions` (`role_id`, `screen_id`, `access_pc`, `access_other`)
SELECT r.id, s.id, 'write', 'write'
FROM `roles` r
CROSS JOIN `screens` s
WHERE r.name = 'SuperAdmin'
  AND s.screen_key = 'base-prompts'
ON DUPLICATE KEY UPDATE
    `access_pc` = VALUES(`access_pc`),
    `access_other` = VALUES(`access_other`),
    `updated` = CURRENT_TIMESTAMP;
