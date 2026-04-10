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
 *  - getColumnValue()        — resolves a field key to its scalar value from order data
 *  - getHeaders()            — builds the ordered header row from options
 *  - formatRow()             — builds a data row from order/product data
 *  - getRowMode()            — returns 'per_product' or 'per_order'
 *  - aggregateProductField() — aggregates a product field across all products of an order
 *  - formatOrderRow()        — builds 1 row per order (per_order mode)
 *
 * Custom columns (keys prefixed "__custom_N") are resolved against
 * options['custom_columns'][N] = ['label' => '...', 'value' => '...'].
 *
 * Row modes:
 *  - per_product (default): one row per product line. Orders with 0 products emit
 *    one row with empty product fields (avoids silently losing orders).
 *  - per_order: one row per order; product fields are aggregated using
 *    options['aggregate_separator'] (default ' | ').
 */
abstract class AbstractExporter
{
    /**
     * Product fields whose values are summed (integer) across products in per_order mode.
     * All other product fields join unique values with the aggregate separator.
     */
    private const SUM_INT_FIELDS = [ExportFieldEnum::PRODUCT_QUANTITY];

    /**
     * Product fields whose values are summed (float, 2 decimals) across products in per_order mode.
     */
    private const SUM_FLOAT_FIELDS = [
        ExportFieldEnum::PRODUCT_TOTAL_TAX_EXCL,
        ExportFieldEnum::PRODUCT_TOTAL_TAX_INCL,
        ExportFieldEnum::PRODUCT_WEIGHT,
    ];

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

        // Product fields require product data; return empty string if no product (e.g. order with 0 products)
        if ($column->isProductField() && empty($product)) {
            return '';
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

            // Product — dimensions & weight
            ExportFieldEnum::PRODUCT_WEIGHT => number_format((float)$product['weight'], 3, '.', ''),
            ExportFieldEnum::PRODUCT_WIDTH => number_format((float)$product['width'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_HEIGHT => number_format((float)$product['height'], 2, '.', ''),
            ExportFieldEnum::PRODUCT_DEPTH => number_format((float)$product['depth'], 2, '.', ''),

            // Totals
            ExportFieldEnum::TOTAL_PAID_TAX_EXCL => number_format((float)$orderData['order']['total_paid_tax_excl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_PAID_TAX_INCL => number_format((float)$orderData['order']['total_paid_tax_incl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_SHIPPING_TAX_EXCL => number_format((float)$orderData['order']['total_shipping_tax_excl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_SHIPPING_TAX_INCL => number_format((float)$orderData['order']['total_shipping_tax_incl'], 2, '.', ''),
            ExportFieldEnum::TOTAL_DISCOUNTS => number_format((float)$orderData['order']['total_discounts'], 2, '.', ''),

            // Order-level computed fields
            ExportFieldEnum::ORDER_TOTAL_QUANTITY => (int)($orderData['order']['total_quantity'] ?? 0),
            ExportFieldEnum::ORDER_TOTAL_WEIGHT => number_format((float)($orderData['order']['total_weight'] ?? 0), 3, '.', ''),
            ExportFieldEnum::ORDER_MAX_WEIGHT => number_format((float)($orderData['order']['max_weight'] ?? 0), 3, '.', ''),
            ExportFieldEnum::ORDER_MAX_HEIGHT => number_format((float)($orderData['order']['max_height'] ?? 0), 2, '.', ''),
            ExportFieldEnum::ORDER_MAX_WIDTH => number_format((float)($orderData['order']['max_width'] ?? 0), 2, '.', ''),
            ExportFieldEnum::ORDER_MAX_DEPTH => number_format((float)($orderData['order']['max_depth'] ?? 0), 2, '.', ''),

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
     * Resolve a custom column definition (__custom_N) to its scalar value.
     *
     * Supported types:
     *  - 'fixed'    (default): returns col['value']
     *  - 'field':   maps to an ExportFieldEnum value
     *  - 'concat':  joins col['fields'] with col['separator']
     *  - 'fallback': col['primary'] if non-empty, else col['fallback']
     *  - 'date':    date(col['format'], strtotime('+col[offset_days] days'))
     *
     * @param array $col Custom column definition from options['custom_columns'][N]
     * @param array $orderData Order data array
     * @param array $product Product data array (may be empty for per-order context)
     * @return string
     */
    private function resolveCustomColumn(array $col, array $orderData, array $product): string
    {
        $type = $col['type'] ?? 'fixed';

        return match ($type) {
            'field' => (string)$this->getColumnValue($col['field'] ?? '', $orderData, $product),

            'concat' => implode(
                $col['separator'] ?? ' ',
                array_map(
                    fn(string $f) => (string)$this->getColumnValue($f, $orderData, $product),
                    (array)($col['fields'] ?? [])
                )
            ),

            'fallback' => (function () use ($col, $orderData, $product): string {
                $primary = (string)$this->getColumnValue($col['primary'] ?? '', $orderData, $product);
                if ($primary !== '') {
                    return $primary;
                }
                return (string)$this->getColumnValue($col['fallback'] ?? '', $orderData, $product);
            })(),

            'date' => date(
                $col['format'] ?? 'Y-m-d',
                strtotime('+' . (int)($col['offset_days'] ?? 0) . ' days')
            ),

            default => (string)($col['value'] ?? ''), // 'fixed' and unknown types
        };
    }

    /**
     * Build a single data row aligned to the selected columns.
     *
     * Custom columns (__custom_N) are resolved via resolveCustomColumn().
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
                    $col = $customColumns[$idx] ?? [];
                    $row[] = $this->resolveCustomColumn($col, $orderData, $product);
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

    /**
     * Return the export row mode: 'per_product' (default) or 'per_order'.
     *
     * @param array $options
     * @return string
     */
    protected function getRowMode(array $options): string
    {
        $mode = $options['row_mode'] ?? 'per_product';
        return $mode === 'per_order' ? 'per_order' : 'per_product';
    }

    /**
     * Aggregate a product field across all products of an order.
     *
     * Summed fields (quantity + totals): PRODUCT_QUANTITY, PRODUCT_TOTAL_TAX_EXCL, PRODUCT_TOTAL_TAX_INCL.
     * All other product fields: unique non-empty values joined with $sep.
     *
     * Unit prices (PRODUCT_PRICE_*) and tax rates (PRODUCT_TAX_RATE) are intentionally NOT summed
     * because summing per-unit values is semantically meaningless across different products.
     *
     * @param ExportFieldEnum $enum
     * @param array $products List of product arrays from orderData['products']
     * @param string $sep Separator used for non-summed fields
     * @return string
     */
    protected function aggregateProductField(
        ExportFieldEnum $enum,
        array           $products,
        string          $sep
    ): string
    {
        if (empty($products)) {
            return '';
        }

        if (in_array($enum, self::SUM_INT_FIELDS, true)) {
            $sum = 0;
            foreach ($products as $product) {
                $sum += (int)$this->getColumnValue($enum, [], $product);
            }
            return (string)$sum;
        }

        if (in_array($enum, self::SUM_FLOAT_FIELDS, true)) {
            $sum = 0.0;
            foreach ($products as $product) {
                $sum += (float)$this->getColumnValue($enum, [], $product);
            }
            return number_format($sum, 2, '.', '');
        }

        // All other fields (references, names, unit prices, tax rates…): join unique non-empty values
        $values = [];
        foreach ($products as $product) {
            $value = (string)$this->getColumnValue($enum, [], $product);
            if ($value !== '' && !in_array($value, $values, true)) {
                $values[] = $value;
            }
        }
        return implode($sep, $values);
    }

    /**
     * Build 1 row per order (per_order mode).
     *
     * For order-level fields: uses the order data directly.
     * For product-level fields: aggregates across all products.
     * For custom columns: emits the fixed value.
     *
     * @param array $orderData
     * @param array $options
     * @return array<string|int|float>
     */
    protected function formatOrderRow(array $orderData, array $options = []): array
    {
        $availableColumns = $this->getAvailableColumns();
        $customColumns = $options['custom_columns'] ?? [];
        $sep = $options['aggregate_separator'] ?? ' | ';
        $products = $orderData['products'] ?? [];

        $columns = (isset($options['columns']) && is_array($options['columns']) && !empty($options['columns']))
            ? $options['columns']
            : array_keys($availableColumns);

        $row = [];
        foreach ($columns as $columnKey) {
            if (str_starts_with($columnKey, '__custom_')) {
                $idx = (int)substr($columnKey, 9);
                $col = $customColumns[$idx] ?? [];
                $row[] = $this->resolveCustomColumn($col, $orderData, []);
                continue;
            }

            if (!isset($availableColumns[$columnKey])) {
                continue;
            }

            $enum = ExportFieldEnum::tryFrom($columnKey);
            if ($enum && $enum->isProductField()) {
                $row[] = $this->aggregateProductField($enum, $products, $sep);
            } else {
                $row[] = $this->getColumnValue($enum ?? $columnKey, $orderData);
            }
        }
        return $row;
    }
}
