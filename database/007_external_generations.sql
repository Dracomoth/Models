-- =============================================================================
-- Migration: 007_external_generations.sql
-- Description: Create external_generations table and register screen in Generations.
-- Dialect: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. External Generations Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `external_generations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `base_model_id` INT UNSIGNED NOT NULL,
    `style` VARCHAR(150) NULL DEFAULT NULL,
    `positive_prompt` TEXT NULL,
    `negative_prompt` TEXT NULL,
    `image_guid` VARCHAR(64) NULL,
    `has_image` TINYINT(1) NOT NULL DEFAULT 0,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_external_generations_base_model` FOREIGN KEY (`base_model_id`) REFERENCES `base_models` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Register External Generations Screen in Generations Group
-- -----------------------------------------------------------------------------
INSERT INTO `screens` (`screen_key`, `name`, `category`, `sort_order`, `grouped`) VALUES
    ('external-generations', 'External Generations', 'Generations', 80, 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `sort_order` = VALUES(`sort_order`),
    `grouped` = VALUES(`grouped`),
    `modified` = CURRENT_TIMESTAMP;

-- -----------------------------------------------------------------------------
-- 3. Grant SuperAdmin Write Access to External Generations Screen
-- -----------------------------------------------------------------------------
INSERT INTO `role_permissions` (`role_id`, `screen_id`, `access_pc`, `access_other`)
SELECT r.id, s.id, 'write', 'write'
FROM `roles` r
CROSS JOIN `screens` s
WHERE r.name = 'SuperAdmin'
  AND s.screen_key = 'external-generations'
ON DUPLICATE KEY UPDATE
    `access_pc` = VALUES(`access_pc`),
    `access_other` = VALUES(`access_other`),
    `updated` = CURRENT_TIMESTAMP;
