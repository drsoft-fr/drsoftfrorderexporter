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
use DrSoftFr\Module\OrderExporter\Enum\ExportFieldEnum;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Excel (XLSX) exporter using PhpSpreadsheet.
 * Falls back to CsvExporter if PhpSpreadsheet is not installed.
 *
 * Supported options (all optional):
 *  - columns             string[]  Ordered list of field keys to export
 *  - custom_headers      string[]  Override header labels (pre-built by profile)
 *  - custom_columns      array     [{label, value}] fixed-value columns (__custom_N)
 *  - sheet_title         string    Worksheet name (default: 'Orders Export')
 *  - freeze_header       bool      Freeze row 1 (default: true)
 *  - auto_filter         bool      Auto-filter on headers (default: true)
 *  - bold_header         bool      Bold header row (default: true)
 *  - auto_size           bool      Auto-size columns (default: true)
 *  - row_mode            string    'per_product' (default) or 'per_order'
 *  - aggregate_separator string    Separator for aggregated product fields in per_order mode (default: ' | ')
 */
final class ExcelExporter extends AbstractExporter
{
    /**
     * Excel export excludes metadata-only fields (no tabular equivalent).
     */
    protected function getAvailableColumns(): array
    {
        return ExportFieldEnum::toArray(false);
    }

    public function export(
        array  $ordersData,
        string $filepath,
        array  $options = []
    ): bool
    {
        try {
            if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                return $this->exportAsCsv($ordersData, $filepath, $options);
            }

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($options['sheet_title'] ?? 'Orders Export');

            $headers = $this->getHeaders($options);
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);

                if ($options['bold_header'] ?? true) {
                    $sheet->getStyle($col . '1')->getFont()->setBold(true);
                }
                if ($options['auto_size'] ?? true) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
                $col++;
            }

            $row = 2;
            $rowMode = $this->getRowMode($options);

            foreach ($ordersData as $orderData) {
                if ($rowMode === 'per_order') {
                    $rowData = $this->formatOrderRow($orderData, $options);
                    $col = 'A';
                    foreach ($rowData as $value) {
                        $sheet->setCellValue($col . $row, $value);
                        $col++;
                    }
                    $row++;
                } else {
                    // per_product: emit at least 1 row even when the order has no products
                    $products = !empty($orderData['products']) ? $orderData['products'] : [[]];
                    foreach ($products as $product) {
                        $rowData = $this->formatRow($orderData, $product, $options);
                        $col = 'A';
                        foreach ($rowData as $value) {
                            $sheet->setCellValue($col . $row, $value);
                            $col++;
                        }
                        $row++;
                    }
                }
            }

            if ($options['freeze_header'] ?? true) {
                $sheet->freezePane('A2');
            }
            if ($options['auto_filter'] ?? true) {
                $sheet->setAutoFilter('A1:' . $sheet->getHighestColumn() . '1');
            }

            (new Xlsx($spreadsheet))->save($filepath);

            return true;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr ExcelExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'ExcelExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }

    protected function exportAsCsv(
        array  $ordersData,
        string $filepath,
        array  $options = []
    ): bool
    {
        $csvFilepath = preg_replace('/\.xlsx$/', '.csv', $filepath);

        return (new CsvExporter())->export($ordersData, $csvFilepath, $options);
    }
}
