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

use DrSoftFr\Module\OrderExporter\Enum\ExportFieldEnum;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Shared base for tabular exporters (CSV, Excel).
 *
 * Provides:
 *  - getColumnValue()  — resolves a field key to its scalar value from order data
 *  - getHeaders()      — builds the ordered header row from options
 *  - formatRow()       — builds a data row from order/product data
 *
 * Custom columns (keys prefixed "__custom_N") are resolved against
 * options['custom_columns'][N] = ['label' => '...', 'value' => '...'].
 */
abstract class AbstractExporter
{
    /**
     * Return the available columns map [key => label].
     * Override in subclasses when a subset of fields must be excluded.
     *
     * @return array<string, string>
     */
    protected function getAvailableColumns(): array
    {
        return ExportFieldEnum::toArray();
    }

    /**
     * Resolve a column key to its scalar value from order/product data.
     * Returns '' for unknown or metadata-only fields.
     *
     * @param ExportFieldEnum|string $column
     * @param array $orderData
     * @param array $product
     * @return string|int|float
     */
    protected function getColumnValue(
        ExportFieldEnum|string $column,
        array                  $orderData,
        array                  $product = []
    ): string|int|float
    {
        if (is_string($column)) {
            $column = ExportFieldEnum::tryFrom($column);
            if (!$column) {
                return '';
            }
        }

        return match ($column) {
            // Order
            ExportFieldEnum::ORDER_ID => $orderData['order']['id'],
            ExportFieldEnum::ORDER_REFERENCE => $orderData['order']['reference'],
            ExportFieldEnum::ORDER_DATE => $orderData['order']['date_add'],
            ExportFieldEnum::ORDER_STATE => $orderData['order_state']['name'],
            ExportFieldEnum::ORDER_NOTE => $orderData['order']['note'],

            // Customer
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

            // Product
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

            default => '',
        };
    }

    /**
     * Build the ordered header row.
     *
     * Resolves columns in this order of priority:
     *  1. options['custom_headers'] (pre-built by DrSoftFrExportProfile::toExportOptions())
     *  2. options['columns'] + custom_columns labels
     *  3. All available columns (default, no column selection)
     *
     * @param array $options
     * @return array<string>
     */
    protected function getHeaders(array $options = []): array
    {
        $availableColumns = $this->getAvailableColumns();
        $customColumns = $options['custom_columns'] ?? [];

        if (isset($options['columns']) && is_array($options['columns']) && !empty($options['columns'])) {
            $headers = [];
            foreach ($options['columns'] as $columnKey) {
                if (str_starts_with($columnKey, '__custom_')) {
                    $idx = (int)substr($columnKey, 9);
                    $headers[] = $customColumns[$idx]['label'] ?? '';
                } elseif (isset($availableColumns[$columnKey])) {
                    $headers[] = $availableColumns[$columnKey];
                }
            }

            // Pre-built labels from the profile override the defaults above
            if (isset($options['custom_headers']) && is_array($options['custom_headers'])
                && count($options['custom_headers']) === count($headers)
            ) {
                $headers = $options['custom_headers'];
            }

            return $headers;
        }

        // Backward compat: custom_headers without column selection
        if (isset($options['custom_headers']) && is_array($options['custom_headers'])) {
            return $options['custom_headers'];
        }

        return array_values($availableColumns);
    }

    /**
     * Build a single data row aligned to the selected columns.
     *
     * Custom columns (__custom_N) emit the fixed value from options['custom_columns'][N]['value'].
     *
     * @param array $orderData
     * @param array $product
     * @param array $options
     * @return array<string|int|float>
     */
    protected function formatRow(
        array $orderData,
        array $product,
        array $options = []
    ): array
    {
        $availableColumns = $this->getAvailableColumns();
        $customColumns = $options['custom_columns'] ?? [];

        if (isset($options['columns']) && is_array($options['columns']) && !empty($options['columns'])) {
            $row = [];
            foreach ($options['columns'] as $columnKey) {
                if (str_starts_with($columnKey, '__custom_')) {
                    $idx = (int)substr($columnKey, 9);
                    $row[] = $customColumns[$idx]['value'] ?? '';
                } elseif (isset($availableColumns[$columnKey])) {
                    $row[] = $this->getColumnValue($columnKey, $orderData, $product);
                }
            }
            return $row;
        }

        $row = [];
        foreach (array_keys($availableColumns) as $columnKey) {
            $row[] = $this->getColumnValue($columnKey, $orderData, $product);
        }
        return $row;
    }
}
