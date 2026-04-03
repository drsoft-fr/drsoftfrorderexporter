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

namespace DrSoftFr\Module\OrderExporter\Exporter;

use Configuration;
use Context;
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * JSON exporter.
 *
 * When a profile defines a column selection (options['columns']):
 *   → Outputs a flat array of objects, one entry per product line,
 *     keyed by the column headers. Consistent with CSV/Excel output.
 *     Custom fixed-value columns (__custom_N) are also included.
 *
 * When no column selection is active:
 *   → Outputs the full raw order structure (backward-compatible).
 *
 * Supported options:
 *  - columns        string[]  Ordered column keys (from profile)
 *  - custom_headers string[]  Pre-built header labels (from profile)
 *  - custom_columns array     [{label, value}] fixed-value columns
 *  - pretty_print   bool      Pretty-print JSON (default: true)
 */
final class JsonExporter extends AbstractExporter
{
    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            $prettyPrint = !isset($options['pretty_print']) || $options['pretty_print'];
            $hasColumns = isset($options['columns']) && is_array($options['columns']) && !empty($options['columns']);

            if ($hasColumns) {
                $rows = $this->buildRows($ordersData, $options);
            } else {
                $rows = $ordersData;
            }

            $data = [
                'metadata' => [
                    'export_date' => date('Y-m-d H:i:s'),
                    'orders_count' => count($ordersData),
                    'shop_name' => Configuration::get('PS_SHOP_NAME'),
                    'shop_url' => Context::getContext()->shop->getBaseURL(true),
                    'format_version' => '1.0',
                ],
                'orders' => $rows,
            ];

            $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
            if ($prettyPrint) {
                $flags |= JSON_PRETTY_PRINT;
            }

            $json = json_encode($data, $flags);
            if ($json === false) {
                throw new Exception('JSON encoding error: ' . json_last_error_msg());
            }

            return file_put_contents($filepath, $json) !== false;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr JsonExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'JsonExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }

    /**
     * Build a flat array of objects (one per product line) aligned to selected columns.
     * Keys are the header labels so the JSON is immediately readable.
     *
     * @param array $ordersData
     * @param array $options
     * @return array
     */
    private function buildRows(array $ordersData, array $options): array
    {
        $headers = $this->getHeaders($options);
        $rows = [];

        foreach ($ordersData as $orderData) {
            foreach ($orderData['products'] as $product) {
                $values = $this->formatRow($orderData, $product, $options);
                $rows[] = array_combine($headers, $values);
            }
        }

        return $rows;
    }
}
