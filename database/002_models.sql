-- =============================================================================
-- Migration: 002_models.sql
-- Description: Create models table with foreign keys to base_models, model_types, and styles.
-- Dialect: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Models Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `models` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `base_model_id` INT UNSIGNED NOT NULL,
    `model_type_id` INT UNSIGNED NOT NULL,
    `style_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `url` VARCHAR(500) NULL,
    `comments` TEXT NULL,
    `tags` TEXT NULL,
    `score_human_mid_shot` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_human_portrait_shot` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_human_full_shot` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_human_fantasy` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_object_small` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_object_big` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_object_detail` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_scene_fantasy` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_scene_city` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_scene_natural` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_backgrounds` DECIMAL(5,2) NULL DEFAULT NULL,
    `score_text_interpretation` DECIMAL(5,2) NULL DEFAULT NULL,
    `favorite` TINYINT(1) NOT NULL DEFAULT 0,
    `image_guid` VARCHAR(64) NULL,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_models_base_model` FOREIGN KEY (`base_model_id`) REFERENCES `base_models` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_models_model_type` FOREIGN KEY (`model_type_id`) REFERENCES `model_types` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_models_style` FOREIGN KEY (`style_id`) REFERENCES `styles` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Register Models Screen in Catalog Group
-- -----------------------------------------------------------------------------
INSERT INTO `screens` (`screen_key`, `name`, `category`, `sort_order`, `grouped`) VALUES
    ('models', 'Models', 'Catalog', 20, 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `sort_order` = VALUES(`sort_order`),
    `grouped` = VALUES(`grouped`),
    `modified` = CURRENT_TIMESTAMP;

-- -----------------------------------------------------------------------------
-- 3. Grant SuperAdmin Write Access to Models Screen
-- -----------------------------------------------------------------------------
INSERT INTO `role_permissions` (`role_id`, `screen_id`, `access_pc`, `access_other`)
SELECT r.id, s.id, 'write', 'write'
FROM `roles` r
CROSS JOIN `screens` s
WHERE r.name = 'SuperAdmin'
  AND s.screen_key = 'models'
ON DUPLICATE KEY UPDATE
    `access_pc` = VALUES(`access_pc`),
    `access_other` = VALUES(`access_other`),
    `updated` = CURRENT_TIMESTAMP;
