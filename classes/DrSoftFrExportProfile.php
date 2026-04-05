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

class DrSoftFrExportProfile extends ObjectModel
{
    public int $id_export_profile;
    public string $name;
    public string $export_format;
    public string $export_method;

    /** @var string JSON array of ExportFieldEnum values, e.g. ["order_id","order_reference"] */
    public string $columns;

    /** @var string|null JSON object of custom labels, e.g. {"order_id":"N° Commande"} */
    public ?string $column_labels;

    /** @var string|null JSON object of format-specific options (delimiter, etc.) */
    public ?string $options;

    public bool $is_default;
    public string $date_add;
    public string $date_upd;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table' => 'drsoft_fr_order_exporter_export_profile',
        'primary' => 'id_export_profile',
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 255, 'required' => true],
            'export_format' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50, 'required' => true],
            'export_method' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 50, 'required' => true],
            'columns' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml', 'required' => true],
            'column_labels' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'options' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'is_default' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    // -------------------------------------------------------------------------
    // Static helpers
    // -------------------------------------------------------------------------

    /**
     * Return all profiles ordered by name.
     *
     * @return array
     */
    public static function getAll(): array
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_profile`
                ORDER BY `is_default` DESC, `name` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * Return the default profile row, or false if none defined.
     *
     * @return array|false
     */
    public static function getDefault(): array|false
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_profile`
                WHERE `is_default` = 1
                LIMIT 1';

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Return a single profile row by ID, or false.
     *
     * @param int $id
     * @return array|false
     */
    public static function getById(int $id): array|false
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_profile`
                WHERE `id_export_profile` = ' . (int)$id;

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Ensure at most one profile is marked as default.
     * Called before saving a profile with is_default = true.
     */
    public static function clearDefault(): void
    {
        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'drsoft_fr_order_exporter_export_profile`
             SET `is_default` = 0'
        );
    }

    // -------------------------------------------------------------------------
    // Decoded accessors
    // -------------------------------------------------------------------------

    /**
     * Return the columns array decoded from JSON.
     *
     * @return string[]
     */
    public function getColumns(): array
    {
        return json_decode($this->columns, true) ?: [];
    }

    /**
     * Return the column_labels object decoded from JSON.
     *
     * @return array<string, string>
     */
    public function getColumnLabels(): array
    {
        return $this->column_labels ? (json_decode($this->column_labels, true) ?: []) : [];
    }

    /**
     * Return format-specific options decoded from JSON.
     *
     * @return array
     */
    public function getOptions(): array
    {
        return $this->options ? (json_decode($this->options, true) ?: []) : [];
    }

    /**
     * Build the $options array expected by the exporters:
     *   'columns'             => string[]   — ordered column keys (may include __custom_N)
     *   'custom_headers'      => string[]   — ordered labels matching columns
     *   'custom_columns'      => array      — [{label, value}] for fixed-value columns
     *   'row_mode'            => string     — 'per_product' or 'per_order' (CSV/Excel only)
     *   'aggregate_separator' => string     — separator for per_order aggregation
     *   + any other format-specific options (delimiter, line_ending, …) from $extra
     *
     * Falls back to ExportFieldEnum default label when no custom label is provided.
     * For __custom_N keys the label comes from extra['custom_columns'][N]['label'].
     *
     * @return array
     */
    public function toExportOptions(): array
    {
        $columns = $this->getColumns();
        $labels = $this->getColumnLabels();
        $extra = $this->getOptions();
        $defaultLabels = \DrSoftFr\Module\OrderExporter\Enum\ExportFieldEnum::toArray();
        $customColumns = $extra['custom_columns'] ?? [];

        $customHeaders = [];
        foreach ($columns as $key) {
            if (str_starts_with($key, '__custom_')) {
                $idx = (int)substr($key, 9);
                $customHeaders[] = $customColumns[$idx]['label'] ?? '';
            } elseif (isset($labels[$key]) && $labels[$key] !== '') {
                $customHeaders[] = $labels[$key];
            } else {
                $customHeaders[] = $defaultLabels[$key] ?? $key;
            }
        }

        return array_merge($extra, [
            'columns' => $columns,
            'custom_headers' => $customHeaders,
        ]);
    }
}
