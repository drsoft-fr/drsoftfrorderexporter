<?php
/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use DrSoftFr\Module\OrderExporter\Enum\ExportStatusEnum;

class DrSoftFrOrderStatus extends ObjectModel
{
    public int $id_order_export;
    public int $id_order;
    public string $export_status;
    public ?string $last_export_date;
    public int $export_count;
    public ?string $last_error;
    public string $date_add;
    public string $date_upd;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table' => 'drsoft_fr_order_exporter_order_export',
        'primary' => 'id_order_export',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true],
            'export_status' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50],
            'last_export_date' => ['type' => self::TYPE_DATE, 'validate' => 'isDateFormat'],
            'export_count' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'last_error' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Get export status of an order
     */
    public static function getOrderExportStatus(int $idOrder): array|false
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export`
                WHERE `id_order` = ' . (int)$idOrder;

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Update export status of an order
     */
    public static function updateOrderExportStatus(
        int                     $idOrder,
        ExportStatusEnum|string $status,
        ?string                 $error = null
    ): bool
    {
        $statusValue = $status instanceof ExportStatusEnum ? $status->value : $status;
        $existingStatus = self::getOrderExportStatus($idOrder);

        if ($existingStatus) {
            // Update
            $sql = 'UPDATE `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export`
                    SET `export_status` = "' . pSQL($statusValue) . '",
                        `last_export_date` = NOW(),
                        `export_count` = `export_count` + 1,
                        `last_error` = ' . ($error ? '"' . pSQL($error) . '"' : 'NULL') . ',
                        `date_upd` = NOW()
                    WHERE `id_order` = ' . (int)$idOrder;
        } else {
            // Insert
            $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export`
                    (`id_order`, `export_status`, `last_export_date`, `export_count`, `last_error`, `date_add`, `date_upd`)
                    VALUES (
                        ' . (int)$idOrder . ',
                        "' . pSQL($statusValue) . '",
                        NOW(),
                        1,
                        ' . ($error ? '"' . pSQL($error) . '"' : 'NULL') . ',
                        NOW(),
                        NOW()
                    )';
        }

        return Db::getInstance()->execute($sql);
    }

    /**
     * Reset export status of an order
     */
    public static function resetOrderExportStatus(int $idOrder): bool
    {
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export`
                WHERE `id_order` = ' . (int)$idOrder;

        return Db::getInstance()->execute($sql);
    }

    /**
     * Alias for resetOrderExportStatus for compatibility
     */
    public static function resetExportStatus(int $idOrder): bool
    {
        return self::resetOrderExportStatus($idOrder);
    }

    /**
     * Get all orders with their export status
     * @throws PrestaShopDatabaseException
     */
    public static function getAllOrdersWithStatus(ExportStatusEnum|string|null $status = null): array
    {
        $statusValue = $status instanceof ExportStatusEnum ? $status->value : $status;
        $sql = 'SELECT o.*, goe.*
                FROM `' . _DB_PREFIX_ . 'orders` o
                LEFT JOIN `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export` goe ON (goe.id_order = o.id_order)';

        if ($statusValue) {
            $sql .= ' WHERE goe.export_status = "' . pSQL($statusValue) . '"';
        }

        $sql .= ' ORDER BY o.date_add DESC';

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Count orders by export status
     * @throws PrestaShopDatabaseException
     */
    public static function getExportStatusCounts(): array
    {
        $sql = 'SELECT export_status, COUNT(*) as count
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export`
                GROUP BY export_status';

        $results = Db::getInstance()->executeS($sql);

        // Initialize counts using enum values for type safety
        $counts = [
            ExportStatusEnum::NOT_SENT->value => 0,
            ExportStatusEnum::SENT->value => 0,
            ExportStatusEnum::ERROR->value => 0,
            ExportStatusEnum::PENDING->value => 0,
        ];

        foreach ($results as $result) {
            $counts[$result['export_status']] = (int)$result['count'];
        }

        // Count orders without status (never exported)
        $totalOrders = (int)Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'orders`');
        $exportedOrders = array_sum($counts);
        $counts[ExportStatusEnum::NOT_SENT->value] = $totalOrders - $exportedOrders;

        return $counts;
    }

    /**
     * Check if an order has already been exported
     */
    public static function isOrderExported(int $idOrder): bool
    {
        $status = self::getOrderExportStatus($idOrder);
        return $status && $status['export_status'] === ExportStatusEnum::SENT->value;
    }

    /**
     * Get a status label
     *
     * @param ExportStatusEnum|string $status Status enum or string value
     * @return string Translated status label
     */
    public static function getStatusLabel(ExportStatusEnum|string $status): string
    {
        // Convert string to enum if necessary
        $statusEnum = $status instanceof ExportStatusEnum ? $status : ExportStatusEnum::tryFrom($status);

        if (!$statusEnum) {
            return is_string($status) ? $status : '';
        }

        $module = Module::getInstanceByName('drsoftfrorderexporter');

        // Translate the enum label
        return $module->trans($statusEnum->label());
    }

    /**
     * Get CSS class for status badge
     *
     * @param ExportStatusEnum|string $status Status enum or string value
     * @return string Badge CSS class
     */
    public static function getStatusBadgeClass(ExportStatusEnum|string $status): string
    {
        // Convert string to enum if necessary
        $statusEnum = $status instanceof ExportStatusEnum ? $status : ExportStatusEnum::tryFrom($status);

        if (!$statusEnum) {
            return 'badge-secondary';
        }

        // Use enum method directly
        return $statusEnum->badgeClass();
    }
}
