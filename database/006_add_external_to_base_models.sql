-- =============================================================================
-- Migration: 006_add_external_to_base_models.sql
-- Description: Add external flag column to existing base_models table.
-- Dialect: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- =============================================================================

ALTER TABLE `base_models`
    ADD COLUMN `external` TINYINT(1) NOT NULL DEFAULT 0 AFTER `url`;
