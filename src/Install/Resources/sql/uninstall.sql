-- 2007-2025 PrestaShop
--
-- NOTICE OF LICENSE
--
-- This source file is subject to the Academic Free License (AFL 3.0)
--
-- @author    drSoft.fr <contact@drsoft.fr>
-- @copyright 2007-2025 drSoft.fr
-- @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)

-- Deleting tables during uninstallation
DROP TABLE IF EXISTS `PREFIX_drsoft_fr_order_exporter_order_export`;
DROP TABLE IF EXISTS `PREFIX_drsoft_fr_order_exporter_export_history`;
DROP TABLE IF EXISTS `PREFIX_drsoft_fr_order_exporter_export_template`;
