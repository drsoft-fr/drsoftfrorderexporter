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

class DrSoftFrExportHistory extends ObjectModel
{
    // Export status constants
    public const STATUS_SUCCESS = 'success';
    public const STATUS_ERROR = 'error';

    public int $id_export_history;
    public int $id_order;
    public string $export_format;
    public string $export_method;
    public ?string $file_path;
    public string $status;
    public ?string $error_message;
    public ?int $exported_by;
    public string $date_add;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table' => 'drsoft_fr_order_exporter_export_history',
        'primary' => 'id_export_history',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true],
            'export_format' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50, 'required' => true],
            'export_method' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50, 'required' => true],
            'file_path' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'status' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50, 'required' => true],
            'error_message' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'exported_by' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Add entry to export history
     *
     * @param int $idOrder Order ID
     * @param string $format Export format
     * @param string $method Export method
     * @param string $status Export status (success/error)
     * @param string|null $filePath Export file path
     * @param string|null $errorMessage Error message if failed
     * @param int|null $exportedBy Employee ID who exported
     * @return bool True if successfully added
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public static function addEntry(
        int     $idOrder,
        string  $format,
        string  $method,
        string  $status,
        ?string $filePath = null,
        ?string $errorMessage = null,
        ?int    $exportedBy = null
    ): bool
    {
        $history = new self();
        $history->id_order = (int)$idOrder;
        $history->export_format = $format;
        $history->export_method = $method;
        $history->file_path = $filePath;
        $history->status = $status;
        $history->error_message = $errorMessage;

        // Get employee ID safely
        if ($exportedBy) {
            $history->exported_by = (int)$exportedBy;
        } else {
            $employee = Context::getContext()->employee;
            $history->exported_by = $employee ? (int)$employee->id : null;
        }

        $history->date_add = date('Y-m-d H:i:s');

        return $history->add();
    }

    /**
     * Insert multiple history entries in a single query.
     * Use this instead of calling addEntry() in a loop for bulk exports.
     *
     * @param int[] $orderIds Order IDs
     * @param string $format Export format value
     * @param string $method Export method value
     * @param string $status 'success' | 'error'
     * @param string|null $filePath Generated file path
     * @param string|null $errorMessage Error message if failed
     * @param int|null $exportedBy Employee ID (auto-detected if null)
     */
    public static function addEntries(
        array   $orderIds,
        string  $format,
        string  $method,
        string  $status,
        ?string $filePath = null,
        ?string $errorMessage = null,
        ?int    $exportedBy = null
    ): bool
    {
        if (empty($orderIds)) {
            return true;
        }

        if ($exportedBy === null) {
            $employee = Context::getContext()->employee;
            $exportedBy = $employee ? (int)$employee->id : null;
        }

        $now = pSQL(date('Y-m-d H:i:s'));
        $filePathSql = $filePath ? '"' . pSQL($filePath) . '"' : 'NULL';
        $errorSql = $errorMessage ? '"' . pSQL($errorMessage) . '"' : 'NULL';
        $employeeSql = $exportedBy ? (int)$exportedBy : 'NULL';

        $rows = [];
        foreach ($orderIds as $orderId) {
            $rows[] = sprintf(
                '(%d, "%s", "%s", %s, "%s", %s, %s, "%s")',
                (int)$orderId,
                pSQL($format),
                pSQL($method),
                $filePathSql,
                pSQL($status),
                $errorSql,
                $employeeSql,
                $now
            );
        }

        return Db::getInstance()->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history`
             (`id_order`, `export_format`, `export_method`, `file_path`, `status`, `error_message`, `exported_by`, `date_add`)
             VALUES ' . implode(', ', $rows)
        );
    }

    /**
     * Get order export history
     *
     * @param int $idOrder Order ID
     * @param int|null $limit Maximum number of entries to return
     * @return array Export history entries
     * @throws PrestaShopDatabaseException
     */
    public static function getOrderHistory(int $idOrder, ?int $limit = null): array
    {
        $sql = 'SELECT h.*, CONCAT(e.firstname, " ", e.lastname) as employee_name
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history` h
                LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON (e.id_employee = h.exported_by)
                WHERE h.`id_order` = ' . (int)$idOrder . '
                ORDER BY h.`date_add` DESC';

        if ($limit) {
            $sql .= ' LIMIT ' . (int)$limit;
        }

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get the last successful export of an order
     *
     * @param int $idOrder Order ID
     * @return array|false Last successful export or false if none
     */
    public static function getLastSuccessfulExport(int $idOrder): array|false
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history`
                WHERE `id_order` = ' . (int)$idOrder . '
                AND `status` = "' . pSQL(self::STATUS_SUCCESS) . '"
                ORDER BY `date_add` DESC
                LIMIT 1';

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Build SQL WHERE conditions from filters (DRY helper)
     *
     * @param array $filters Filter criteria
     * @return string SQL WHERE conditions
     */
    private static function buildFiltersSQL(array $filters): string
    {
        $conditions = [];

        if (!empty($filters['id_order'])) {
            $conditions[] = 'h.id_order = ' . (int)$filters['id_order'];
        }

        if (!empty($filters['export_format'])) {
            $conditions[] = 'h.export_format = "' . pSQL($filters['export_format']) . '"';
        }

        if (!empty($filters['export_method'])) {
            $conditions[] = 'h.export_method = "' . pSQL($filters['export_method']) . '"';
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'h.status = "' . pSQL($filters['status']) . '"';
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = 'h.date_add >= "' . pSQL($filters['date_from']) . '"';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = 'h.date_add <= "' . pSQL($filters['date_to']) . ' 23:59:59"';
        }

        return !empty($conditions) ? ' AND ' . implode(' AND ', $conditions) : '';
    }

    /**
     * Get all exports with optional filters
     *
     * @param array $filters Filter criteria (id_order, export_format, export_method, status, date_from, date_to)
     * @param int $offset Pagination offset
     * @param int $limit Maximum number of results
     * @return array All matching export history entries
     * @throws PrestaShopDatabaseException
     */
    public static function getAll(array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $sql = 'SELECT h.*, o.reference as order_reference,
                CONCAT(c.firstname, " ", c.lastname) as customer_name,
                CONCAT(e.firstname, " ", e.lastname) as employee_name
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history` h
                LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON (o.id_order = h.id_order)
                LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON (c.id_customer = o.id_customer)
                LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON (e.id_employee = h.exported_by)
                WHERE 1' . self::buildFiltersSQL($filters) . '
                ORDER BY h.date_add DESC
                LIMIT ' . (int)$offset . ', ' . (int)$limit;

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Count the total number of exports
     *
     * @param array $filters Filter criteria (same as getAll)
     * @return int Total count of matching exports
     */
    public static function countAll(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*)
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history` h
                WHERE 1' . self::buildFiltersSQL($filters);

        return (int)Db::getInstance()->getValue($sql);
    }

    /**
     * Delete export history for an order
     *
     * @param int $idOrder Order ID
     * @return bool True if successfully deleted
     */
    public static function deleteOrderHistory(int $idOrder): bool
    {
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history`
                WHERE `id_order` = ' . (int)$idOrder;

        return Db::getInstance()->execute($sql);
    }

    /**
     * Clean history (delete old entries)
     *
     * @param int $days Number of days to keep
     * @return bool
     */
    public static function cleanOldHistory(int $days = 90): bool
    {
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history`
                WHERE `date_add` < DATE_SUB(NOW(), INTERVAL ' . (int)$days . ' DAY)';

        return Db::getInstance()->execute($sql);
    }

    /**
     * Get export statistics
     *
     * @param string|null $period 'today', 'week', 'month', 'year'
     * @return array
     * @throws PrestaShopDatabaseException
     */
    public static function getStatistics(?string $period = null): array
    {
        $dateCondition = '';

        switch ($period) {
            case 'today':
                $dateCondition = 'AND DATE(date_add) = CURDATE()';
                break;
            case 'week':
                $dateCondition = 'AND date_add >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $dateCondition = 'AND date_add >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
                break;
            case 'year':
                $dateCondition = 'AND date_add >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
                break;
        }

        $sql = 'SELECT
                    COUNT(*) as total_exports,
                    SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as successful_exports,
                    SUM(CASE WHEN status = "error" THEN 1 ELSE 0 END) as failed_exports,
                    export_format,
                    export_method
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_history`
                WHERE 1 ' . $dateCondition . '
                GROUP BY export_format, export_method';

        return Db::getInstance()->executeS($sql);
    }
}
