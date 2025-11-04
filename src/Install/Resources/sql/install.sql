-- 2007-2025 PrestaShop
--
-- NOTICE OF LICENSE
--
-- This source file is subject to the Academic Free License (AFL 3.0)
--
-- @author    drSoft.fr <contact@drsoft.fr>
-- @copyright 2007-2025 drSoft.fr
-- @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)

-- Table for storing the export status of orders
CREATE TABLE IF NOT EXISTS `PREFIX_drsoft_fr_order_exporter_order_export`
(
    `id_order_export`  INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_order`         INT(11) UNSIGNED NOT NULL,
    `export_status`    VARCHAR(50)      NOT NULL DEFAULT 'not_sent',
    `last_export_date` DATETIME         NULL,
    `export_count`     INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `last_error`       TEXT             NULL,
    `date_add`         DATETIME         NOT NULL,
    `date_upd`         DATETIME         NOT NULL,
    PRIMARY KEY (`id_order_export`),
    UNIQUE KEY `id_order` (`id_order`),
    KEY `export_status` (`export_status`)
) ENGINE = ENGINE_TYPE
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Table for export history
CREATE TABLE IF NOT EXISTS `PREFIX_drsoft_fr_order_exporter_export_history`
(
    `id_export_history` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_order`          INT(11) UNSIGNED NOT NULL,
    `export_format`     VARCHAR(50)      NOT NULL,
    `export_method`     VARCHAR(50)      NOT NULL,
    `file_path`         VARCHAR(255)     NULL,
    `status`            VARCHAR(50)      NOT NULL,
    `error_message`     TEXT             NULL,
    `exported_by`       INT(11) UNSIGNED NULL,
    `date_add`          DATETIME         NOT NULL,
    PRIMARY KEY (`id_export_history`),
    KEY `id_order` (`id_order`),
    KEY `export_format` (`export_format`),
    KEY `status` (`status`),
    KEY `date_add` (`date_add`)
) ENGINE = ENGINE_TYPE
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Table for custom templates
CREATE TABLE IF NOT EXISTS `PREFIX_drsoft_fr_order_exporter_export_template`
(
    `id_export_template` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(255)     NOT NULL,
    `format`             VARCHAR(50)      NOT NULL,
    `template_content`   LONGTEXT         NOT NULL,
    `field_mapping`      LONGTEXT         NULL,
    `is_active`          TINYINT(1)       NOT NULL DEFAULT 1,
    `date_add`           DATETIME         NOT NULL,
    `date_upd`           DATETIME         NOT NULL,
    PRIMARY KEY (`id_export_template`),
    KEY `format` (`format`),
    KEY `is_active` (`is_active`)
) ENGINE = ENGINE_TYPE
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
