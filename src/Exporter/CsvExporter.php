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
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class CsvExporter extends AbstractExporter
{
    protected string $delimiter = ';';
    protected string $enclosure = '"';
    protected string $encoding = 'UTF-8';

    /**
     * Export orders to a CSV file.
     *
     * Supported options (all optional):
     *  - columns             string[]  Ordered list of field keys to export
     *  - custom_headers      string[]  Override header labels (pre-built by profile)
     *  - custom_columns      array     [{label, value}] fixed-value columns (__custom_N)
     *  - delimiter           string    Field separator (default: ';')
     *  - enclosure           string    Field enclosure (default: '"')
     *  - encoding            string    'UTF-8' (with BOM) or 'ISO-8859-1' (default: 'UTF-8')
     *  - line_ending         string    Row terminator: "\n" | "\r\n" | "\r" (default: "\n")
     *  - row_mode            string    'per_product' (default) or 'per_order'
     *  - aggregate_separator string    Separator for aggregated product fields in per_order mode (default: ' | ')
     *
     * @param array $ordersData Structured order data from ExportService
     * @param string $filepath Absolute path to the output file
     * @param array $options Export options (see above)
     * @return bool
     */
    public function export(
        array  $ordersData,
        string $filepath,
        array  $options = []
    ): bool
    {
        try {
            if (isset($options['delimiter'])) {
                $this->delimiter = $options['delimiter'];
            }
            if (isset($options['enclosure'])) {
                $this->enclosure = $options['enclosure'];
            }
            if (isset($options['encoding'])) {
                $this->encoding = $options['encoding'];
            }
            $eol = $options['line_ending'] ?? "\n";

            $handle = fopen($filepath, 'w');
            if (!$handle) {
                throw new Exception('Unable to create CSV file.');
            }

            // UTF-8 BOM so Excel opens the file without encoding issues
            if ($this->encoding === 'UTF-8') {
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            }

            $headers = $this->getHeaders($options);
            fputcsv($handle, $headers, $this->delimiter, $this->enclosure, escape: '\\', eol: $eol);

            $rowMode = $this->getRowMode($options);

            foreach ($ordersData as $orderData) {
                if ($rowMode === 'per_order') {
                    $row = $this->formatOrderRow($orderData, $options);
                    fputcsv($handle, $row, $this->delimiter, $this->enclosure, escape: '\\', eol: $eol);
                } else {
                    // per_product: emit at least 1 row even when the order has no products
                    $products = !empty($orderData['products']) ? $orderData['products'] : [[]];
                    foreach ($products as $product) {
                        $row = $this->formatRow($orderData, $product, $options);
                        fputcsv($handle, $row, $this->delimiter, $this->enclosure, escape: '\\', eol: $eol);
                    }
                }
            }

            fclose($handle);

            return true;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr CsvExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'CsvExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }
}
