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
 * Excel (XLSX) exporter using the PhpSpreadsheet library
 * Exports orders to Excel format with customizable columns
 *
 * Note: Requires PhpSpreadsheet library (composer require phpoffice/phpspreadsheet)
 * Falls back to CSV export if PhpSpreadsheet is not available
 */
final class ExcelExporter
{
    /**
     * Get available columns mapping [key => label]
     *
     * @return array<string, string>
     */
    protected function getAvailableColumns(): array
    {
        return ExportFieldEnum::toArray(false); // false = exclude metadata (Excel)
    }

    /**
     * Get column value from order data using ExportFieldEnum
     *
     * @param ExportFieldEnum|string $column Column enum or string key
     * @param array $orderData Order data array
     * @param array $product Product data array
     *
     * @return string|int|float Column value
     */
    protected function getColumnValue(
        ExportFieldEnum|string $column,
        array $orderData,
        array $product
    ): string|int|float {
        // Convert string to enum if needed
        if (is_string($column)) {
            $column = ExportFieldEnum::tryFrom($column);
            if (!$column) {
                return '';
            }
        }

        return match ($column) {
            // Order columns
            ExportFieldEnum::ORDER_ID => $orderData['order']['id'],
            ExportFieldEnum::ORDER_REFERENCE => $orderData['order']['reference'],
            ExportFieldEnum::ORDER_DATE => $orderData['order']['date_add'],
            ExportFieldEnum::ORDER_STATE => $orderData['order_state']['name'],
            ExportFieldEnum::ORDER_NOTE => $orderData['order']['note'],

            // Customer columns
            ExportFieldEnum::CUSTOMER_EMAIL => $orderData['customer']['email'],
            ExportFieldEnum::CUSTOMER_FIRSTNAME => $orderData['customer']['firstname'],
            ExportFieldEnum::CUSTOMER_LASTNAME => $orderData['customer']['lastname'],
            ExportFieldEnum::CUSTOMER_COMPANY => $orderData['customer']['company'],

            // Delivery address
            ExportFieldEnum::DELIVERY_COMPANY => $orderData['address_delivery']['company'],
            ExportFieldEnum::DELIVERY_FIRSTNAME => $orderData['address_delivery']['firstname'],
            ExportFieldEnum::DELIVERY_LASTNAME => $orderData['address_delivery']['lastname'],
            ExportFieldEnum::DELIVERY_ADDRESS1 => $orderData['address_delivery']['address1'],
            ExportFieldEnum::DELIVERY_ADDRESS2 => $orderData['address_delivery']['address2'],
            ExportFieldEnum::DELIVERY_POSTCODE => $orderData['address_delivery']['postcode'],
            ExportFieldEnum::DELIVERY_CITY => $orderData['address_delivery']['city'],
            ExportFieldEnum::DELIVERY_COUNTRY => $orderData['address_delivery']['country'],
            ExportFieldEnum::DELIVERY_COUNTRY_ISO => $orderData['address_delivery']['country_iso'],
            ExportFieldEnum::DELIVERY_PHONE => $orderData['address_delivery']['phone'],
            ExportFieldEnum::DELIVERY_PHONE_MOBILE => $orderData['address_delivery']['phone_mobile'],

            // Invoice address
            ExportFieldEnum::INVOICE_COMPANY => $orderData['address_invoice']['company'],
            ExportFieldEnum::INVOICE_FIRSTNAME => $orderData['address_invoice']['firstname'],
            ExportFieldEnum::INVOICE_LASTNAME => $orderData['address_invoice']['lastname'],
            ExportFieldEnum::INVOICE_ADDRESS1 => $orderData['address_invoice']['address1'],
            ExportFieldEnum::INVOICE_ADDRESS2 => $orderData['address_invoice']['address2'],
            ExportFieldEnum::INVOICE_POSTCODE => $orderData['address_invoice']['postcode'],
            ExportFieldEnum::INVOICE_CITY => $orderData['address_invoice']['city'],
            ExportFieldEnum::INVOICE_COUNTRY => $orderData['address_invoice']['country'],
            ExportFieldEnum::INVOICE_COUNTRY_ISO => $orderData['address_invoice']['country_iso'],
            ExportFieldEnum::INVOICE_PHONE => $orderData['address_invoice']['phone'],
            ExportFieldEnum::INVOICE_PHONE_MOBILE => $orderData['address_invoice']['phone_mobile'],

            // Product columns
            ExportFieldEnum::PRODUCT_REFERENCE => $product['reference'],
            ExportFieldEnum::PRODUCT_EAN13 => $product['ean13'],
            ExportFieldEnum::PRODUCT_SUPPLIER_REFERENCE => $product['supplier_reference'],
            ExportFieldEnum::PRODUCT_NAME => $product['name'],
            ExportFieldEnum::PRODUCT_QUANTITY => $product['quantity'],
            ExportFieldEnum::PRODUCT_PRICE_TAX_EXCL => number_format((float)$product['price_tax_excl'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_PRICE_TAX_INCL => number_format((float)$product['price_tax_incl'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_TOTAL_TAX_EXCL => number_format((float)$product['total_price_tax_excl'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_TOTAL_TAX_INCL => number_format((float)$product['total_price_tax_incl'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_TAX_RATE => number_format((float)$product['tax_rate'], 2, '.', ''),

            // Carrier and payment
            ExportFieldEnum::CARRIER_NAME => $orderData['carrier']['name'],
            ExportFieldEnum::PAYMENT_METHOD => $orderData['order']['payment'],

            // Totals
            ExportFieldEnum::TOTAL_PAID_TAX_EXCL => number_format((float)$orderData['order']['total_paid_tax_excl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_PAID_TAX_INCL => number_format((float)$orderData['order']['total_paid_tax_incl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_SHIPPING_TAX_EXCL => number_format((float)$orderData['order']['total_shipping_tax_excl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_SHIPPING_TAX_INCL => number_format((float)$orderData['order']['total_shipping_tax_incl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_DISCOUNTS => number_format((float)$orderData['order']['total_discounts'], 2, '.', ''),

            // Metadata fields (not used in Excel but included for completeness)
            default => '',
        };
    }

    /**
     * Export orders data to Excel (XLSX) file
     *
     * Options:
     * - 'columns': array of column keys to export (e.g., ['order_id', 'customer_email', 'product_name'])
     *              If not set, all columns are exported
     * - 'custom_headers': array of custom labels for headers (must match number of selected columns)
     * - 'sheet_title': string - Sheet title (default: 'Orders Export')
     * - 'freeze_header': bool - Freeze the first row (default: true)
     * - 'auto_filter': bool - Enable auto-filter on headers (default: true)
     * - 'bold_header': bool - Make headers bold (default: true)
     * - 'auto_size': bool - Auto-size columns (default: true)
     *
     * @param array $ordersData Orders data array
     * @param string $filepath Output file path
     * @param array $options Export options
     *
     * @return bool True on success, false on failure
     */
    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            // Check if PhpSpreadsheet is available
            if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                // Fallback: create a CSV file
                return $this->exportAsCsv($ordersData, $filepath, $options);
            }

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Sheet title
            $sheetTitle = $options['sheet_title'] ?? 'Orders Export';
            $sheet->setTitle($sheetTitle);

            // Headers
            $headers = $this->getHeaders($options);
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);

                // Bold header
                if ($options['bold_header'] ?? true) {
                    $sheet->getStyle($col . '1')->getFont()->setBold(true);
                }

                // Auto-size columns
                if ($options['auto_size'] ?? true) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                $col++;
            }

            // Data rows
            $row = 2;
            foreach ($ordersData as $orderData) {
                // One row per product
                foreach ($orderData['products'] as $product) {
                    $rowData = $this->formatRow($orderData, $product, $options);
                    $col = 'A';
                    foreach ($rowData as $value) {
                        $sheet->setCellValue($col . $row, $value);
                        $col++;
                    }
                    $row++;
                }
            }

            // Freeze header row
            if ($options['freeze_header'] ?? true) {
                $sheet->freezePane('A2');
            }

            // Auto-filter
            if ($options['auto_filter'] ?? true) {
                $sheet->setAutoFilter('A1:' . $sheet->getHighestColumn() . '1');
            }

            // Save
            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);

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

    /**
     * Fallback: Export to CSV if PhpSpreadsheet is not available
     *
     * @param array $ordersData Orders data
     * @param string $filepath Output file path
     * @param array $options Export options
     *
     * @return bool True on success, false on failure
     */
    protected function exportAsCsv(array $ordersData, string $filepath, array $options = []): bool
    {
        $csvExporter = new CsvExporter();

        // Change the extension to .csv
        $csvFilepath = preg_replace('/\.xlsx$/', '.csv', $filepath);

        return $csvExporter->export($ordersData, $csvFilepath, $options);
    }

    /**
     * Get selected columns (with labels as headers)
     *
     * Options:
     * - 'columns': array of column keys to export (e.g., ['order_id', 'customer_email', 'product_name'])
     *              If not set, all columns are exported
     * - 'custom_headers': array of custom labels for headers (must match number of selected columns)
     *
     * @param array $options Export options
     *
     * @return array Headers array
     */
    protected function getHeaders(array $options = []): array
    {
        $availableColumns = $this->getAvailableColumns();

        // If specific columns are requested
        if (isset($options['columns']) && is_array($options['columns']) && !empty($options['columns'])) {
            $selectedColumns = $options['columns'];

            // Build headers from selected columns
            $headers = [];
            foreach ($selectedColumns as $columnKey) {
                if (isset($availableColumns[$columnKey])) {
                    $headers[] = $availableColumns[$columnKey];
                }
            }

            // Allow custom labels override
            if (isset($options['custom_headers']) && is_array($options['custom_headers'])) {
                // Custom headers must match the number of selected columns
                if (count($options['custom_headers']) === count($headers)) {
                    $headers = $options['custom_headers'];
                }
            }

            return $headers;
        }

        // If custom headers provided without columns selection (backward compatibility)
        if (isset($options['custom_headers']) && is_array($options['custom_headers'])) {
            return $options['custom_headers'];
        }

        // Default: all columns
        return array_values($availableColumns);
    }

    /**
     * Format a data row based on selected columns
     *
     * @param array $orderData Order data
     * @param array $product Product data
     * @param array $options Export options
     *
     * @return array Row data matching selected columns
     */
    protected function formatRow(array $orderData, array $product, array $options = []): array
    {
        $availableColumns = $this->getAvailableColumns();

        // If specific columns are requested
        if (isset($options['columns']) && is_array($options['columns']) && !empty($options['columns'])) {
            $selectedColumns = $options['columns'];

            // Build row from selected columns only
            $row = [];
            foreach ($selectedColumns as $columnKey) {
                if (isset($availableColumns[$columnKey])) {
                    $row[] = $this->getColumnValue($columnKey, $orderData, $product);
                }
            }

            return $row;
        }

        // Default: all columns
        $row = [];
        foreach (array_keys($availableColumns) as $columnKey) {
            $row[] = $this->getColumnValue($columnKey, $orderData, $product);
        }

        return $row;
    }
}
