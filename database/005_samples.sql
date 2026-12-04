-- =============================================================================
-- Migration: 005_samples.sql
-- Description: Create samples table and register Samples screen in Generations.
-- Dialect: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Samples Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `samples` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `base_model_id` INT UNSIGNED NOT NULL,
    `model_type_id` INT UNSIGNED NOT NULL,
    `style_id` INT UNSIGNED NOT NULL,
    `model_id` INT UNSIGNED NOT NULL,
    `positive` TEXT NULL,
    `negative` TEXT NULL,
    `seed` BIGINT UNSIGNED NULL DEFAULT NULL,
    `steps` INT UNSIGNED NULL DEFAULT NULL,
    `cfg` DECIMAL(5,2) NULL DEFAULT NULL,
    `denoise` DECIMAL(5,2) NULL DEFAULT NULL,
    `image_guid` VARCHAR(64) NULL,
    `has_image` TINYINT(1) NOT NULL DEFAULT 0,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_samples_base_model` FOREIGN KEY (`base_model_id`) REFERENCES `base_models` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_samples_model_type` FOREIGN KEY (`model_type_id`) REFERENCES `model_types` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_samples_style` FOREIGN KEY (`style_id`) REFERENCES `styles` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_samples_model` FOREIGN KEY (`model_id`) REFERENCES `models` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Register Samples Screen in Generations Group
-- -----------------------------------------------------------------------------
INSERT INTO `screens` (`screen_key`, `name`, `category`, `sort_order`, `grouped`) VALUES
    ('samples', 'Samples', 'Generations', 70, 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `sort_order` = VALUES(`sort_order`),
    `grouped` = VALUES(`grouped`),
    `modified` = CURRENT_TIMESTAMP;

-- -----------------------------------------------------------------------------
-- 3. Grant SuperAdmin Write Access to Samples Screen
-- -----------------------------------------------------------------------------
INSERT INTO `role_permissions` (`role_id`, `screen_id`, `access_pc`, `access_other`)
SELECT r.id, s.id, 'write', 'write'
FROM `roles` r
CROSS JOIN `screens` s
WHERE r.name = 'SuperAdmin'
  AND s.screen_key = 'samples'
ON DUPLICATE KEY UPDATE
    `access_pc` = VALUES(`access_pc`),
    `access_other` = VALUES(`access_other`),
    `updated` = CURRENT_TIMESTAMP;
