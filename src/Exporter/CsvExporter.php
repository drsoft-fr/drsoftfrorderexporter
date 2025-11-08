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
use DrSoftFr\Module\OrderExporter\Enum\CsvColumnEnum;
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class CsvExporter
{
    protected $delimiter = ';';
    protected $enclosure = '"';
    protected $encoding = 'UTF-8';

    /**
     * Get available columns mapping [key => label]
     *
     * @return array<string, string>
     */
    protected function getAvailableColumns(): array
    {
        return CsvColumnEnum::toArray();
    }

    /**
     * Get column value from order data using CsvColumnEnum enum
     *
     * @param CsvColumnEnum|string $column Column enum or string key
     * @param array $orderData Order data array
     * @param array $product Product data array
     * @return string|int|float Column value
     */
    protected function getColumnValue(CsvColumnEnum|string $column, array $orderData, array $product): string|int|float
    {
        // Convert string to enum if needed
        if (is_string($column)) {
            $column = CsvColumnEnum::tryFrom($column);
            if (!$column) {
                return '';
            }
        }

        return match ($column) {
            // Order columns
            CsvColumnEnum::ORDER_ID => $orderData['order']['id'],
            CsvColumnEnum::ORDER_REFERENCE => $orderData['order']['reference'],
            CsvColumnEnum::ORDER_DATE => $orderData['order']['date_add'],
            CsvColumnEnum::ORDER_STATE => $orderData['order_state']['name'],
            CsvColumnEnum::ORDER_NOTE => $orderData['order']['note'],

            // Customer columns
            CsvColumnEnum::CUSTOMER_EMAIL => $orderData['customer']['email'],
            CsvColumnEnum::CUSTOMER_FIRSTNAME => $orderData['customer']['firstname'],
            CsvColumnEnum::CUSTOMER_LASTNAME => $orderData['customer']['lastname'],
            CsvColumnEnum::CUSTOMER_COMPANY => $orderData['customer']['company'],

            // Delivery address
            CsvColumnEnum::DELIVERY_COMPANY => $orderData['address_delivery']['company'],
            CsvColumnEnum::DELIVERY_FIRSTNAME => $orderData['address_delivery']['firstname'],
            CsvColumnEnum::DELIVERY_LASTNAME => $orderData['address_delivery']['lastname'],
            CsvColumnEnum::DELIVERY_ADDRESS1 => $orderData['address_delivery']['address1'],
            CsvColumnEnum::DELIVERY_ADDRESS2 => $orderData['address_delivery']['address2'],
            CsvColumnEnum::DELIVERY_POSTCODE => $orderData['address_delivery']['postcode'],
            CsvColumnEnum::DELIVERY_CITY => $orderData['address_delivery']['city'],
            CsvColumnEnum::DELIVERY_COUNTRY => $orderData['address_delivery']['country'],
            CsvColumnEnum::DELIVERY_PHONE => $orderData['address_delivery']['phone'],
            CsvColumnEnum::DELIVERY_PHONE_MOBILE => $orderData['address_delivery']['phone_mobile'],

            // Invoice address
            CsvColumnEnum::INVOICE_COMPANY => $orderData['address_invoice']['company'],
            CsvColumnEnum::INVOICE_FIRSTNAME => $orderData['address_invoice']['firstname'],
            CsvColumnEnum::INVOICE_LASTNAME => $orderData['address_invoice']['lastname'],
            CsvColumnEnum::INVOICE_ADDRESS1 => $orderData['address_invoice']['address1'],
            CsvColumnEnum::INVOICE_ADDRESS2 => $orderData['address_invoice']['address2'],
            CsvColumnEnum::INVOICE_POSTCODE => $orderData['address_invoice']['postcode'],
            CsvColumnEnum::INVOICE_CITY => $orderData['address_invoice']['city'],
            CsvColumnEnum::INVOICE_COUNTRY => $orderData['address_invoice']['country'],
            CsvColumnEnum::INVOICE_PHONE => $orderData['address_invoice']['phone'],
            CsvColumnEnum::INVOICE_PHONE_MOBILE => $orderData['address_invoice']['phone_mobile'],

            // Product columns
            CsvColumnEnum::PRODUCT_REFERENCE => $product['reference'],
            CsvColumnEnum::PRODUCT_EAN13 => $product['ean13'],
            CsvColumnEnum::PRODUCT_SUPPLIER_REFERENCE => $product['supplier_reference'],
            CsvColumnEnum::PRODUCT_NAME => $product['name'],
            CsvColumnEnum::PRODUCT_QUANTITY => $product['quantity'],
            CsvColumnEnum::PRODUCT_PRICE_TAX_EXCL => number_format((int)$product['price_tax_excl'], 2, '.', ''),
            CsvColumnEnum::PRODUCT_PRICE_TAX_INCL => number_format((int)$product['price_tax_incl'], 2, '.', ''),
            CsvColumnEnum::PRODUCT_TOTAL_TAX_EXCL => number_format((int)$product['total_price_tax_excl'], 2, '.', ''),
            CsvColumnEnum::PRODUCT_TOTAL_TAX_INCL => number_format((int)$product['total_price_tax_incl'], 2, '.', ''),
            CsvColumnEnum::PRODUCT_TAX_RATE => number_format((int)$product['tax_rate'], 2, '.', ''),

            // Carrier and payment
            CsvColumnEnum::CARRIER_NAME => $orderData['carrier']['name'],
            CsvColumnEnum::PAYMENT_METHOD => $orderData['order']['payment'],

            // Totals
            CsvColumnEnum::TOTAL_PAID_TAX_EXCL => number_format((int)$orderData['order']['total_paid_tax_excl'], 2, '.', ''),
            CsvColumnEnum::TOTAL_PAID_TAX_INCL => number_format((int)$orderData['order']['total_paid_tax_incl'], 2, '.', ''),
            CsvColumnEnum::TOTAL_SHIPPING_TAX_EXCL => number_format((int)$orderData['order']['total_shipping_tax_excl'], 2, '.', ''),
            CsvColumnEnum::TOTAL_SHIPPING_TAX_INCL => number_format((int)$orderData['order']['total_shipping_tax_incl'], 2, '.', ''),
            CsvColumnEnum::TOTAL_DISCOUNTS => number_format((int)$orderData['order']['total_discounts'], 2, '.', ''),
        };
    }

    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            // Custom options
            if (isset($options['delimiter'])) {
                $this->delimiter = $options['delimiter'];
            }
            if (isset($options['enclosure'])) {
                $this->enclosure = $options['enclosure'];
            }
            if (isset($options['encoding'])) {
                $this->encoding = $options['encoding'];
            }

            $handle = fopen($filepath, 'w');

            if (!$handle) {
                throw new Exception('Unable to create CSV file.');
            }

            // UTF-8 BOM for Excel
            if ($this->encoding === 'UTF-8') {
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            }

            // Headers
            $headers = $this->getHeaders($options);
            fputcsv($handle, $headers, $this->delimiter, $this->enclosure);

            // Data
            foreach ($ordersData as $orderData) {
                // One line per product
                foreach ($orderData['products'] as $product) {
                    $row = $this->formatRow($orderData, $product, $options);
                    fputcsv($handle, $row, $this->delimiter, $this->enclosure);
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

    /**
     * Get selected columns (with labels as headers)
     *
     * Options:
     * - 'columns': array of column keys to export (e.g., ['order_id', 'customer_email', 'product_name'])
     *              If not set, all columns are exported
     * - 'custom_headers': array of custom labels for headers (must match number of selected columns)
     *
     * @param array $options Export options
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
