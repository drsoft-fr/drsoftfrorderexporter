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

namespace DrSoftFr\Module\OrderExporter\Enum;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Enum for CSV export columns
 * Provides type-safe column keys with labels
 */
enum CsvColumnEnum: string
{
    // Order columns
    case ORDER_ID = 'order_id';
    case ORDER_REFERENCE = 'order_reference';
    case ORDER_DATE = 'order_date';
    case ORDER_STATE = 'order_state';
    case ORDER_NOTE = 'order_note';

    // Customer columns
    case CUSTOMER_EMAIL = 'customer_email';
    case CUSTOMER_FIRSTNAME = 'customer_firstname';
    case CUSTOMER_LASTNAME = 'customer_lastname';
    case CUSTOMER_COMPANY = 'customer_company';

    // Delivery address columns
    case DELIVERY_COMPANY = 'delivery_company';
    case DELIVERY_FIRSTNAME = 'delivery_firstname';
    case DELIVERY_LASTNAME = 'delivery_lastname';
    case DELIVERY_ADDRESS1 = 'delivery_address1';
    case DELIVERY_ADDRESS2 = 'delivery_address2';
    case DELIVERY_POSTCODE = 'delivery_postcode';
    case DELIVERY_CITY = 'delivery_city';
    case DELIVERY_COUNTRY = 'delivery_country';
    case DELIVERY_PHONE = 'delivery_phone';
    case DELIVERY_PHONE_MOBILE = 'delivery_phone_mobile';

    // Invoice address columns
    case INVOICE_COMPANY = 'invoice_company';
    case INVOICE_FIRSTNAME = 'invoice_firstname';
    case INVOICE_LASTNAME = 'invoice_lastname';
    case INVOICE_ADDRESS1 = 'invoice_address1';
    case INVOICE_ADDRESS2 = 'invoice_address2';
    case INVOICE_POSTCODE = 'invoice_postcode';
    case INVOICE_CITY = 'invoice_city';
    case INVOICE_COUNTRY = 'invoice_country';
    case INVOICE_PHONE = 'invoice_phone';
    case INVOICE_PHONE_MOBILE = 'invoice_phone_mobile';

    // Product columns
    case PRODUCT_REFERENCE = 'product_reference';
    case PRODUCT_EAN13 = 'product_ean13';
    case PRODUCT_SUPPLIER_REFERENCE = 'product_supplier_reference';
    case PRODUCT_NAME = 'product_name';
    case PRODUCT_QUANTITY = 'product_quantity';
    case PRODUCT_PRICE_TAX_EXCL = 'product_price_tax_excl';
    case PRODUCT_PRICE_TAX_INCL = 'product_price_tax_incl';
    case PRODUCT_TOTAL_TAX_EXCL = 'product_total_tax_excl';
    case PRODUCT_TOTAL_TAX_INCL = 'product_total_tax_incl';
    case PRODUCT_TAX_RATE = 'product_tax_rate';

    // Carrier and payment columns
    case CARRIER_NAME = 'carrier_name';
    case PAYMENT_METHOD = 'payment_method';

    // Totals columns
    case TOTAL_PAID_TAX_EXCL = 'total_paid_tax_excl';
    case TOTAL_PAID_TAX_INCL = 'total_paid_tax_incl';
    case TOTAL_SHIPPING_TAX_EXCL = 'total_shipping_tax_excl';
    case TOTAL_SHIPPING_TAX_INCL = 'total_shipping_tax_incl';
    case TOTAL_DISCOUNTS = 'total_discounts';

    public function label(): string
    {
        return match ($this) {
            self::ORDER_ID => 'Order Number',
            self::ORDER_REFERENCE => 'Order Reference',
            self::ORDER_DATE => 'Order Date',
            self::ORDER_STATE => 'Order Status',
            self::ORDER_NOTE => 'Order Note',

            self::CUSTOMER_EMAIL => 'Customer - Email',
            self::CUSTOMER_FIRSTNAME => 'Customer - First Name',
            self::CUSTOMER_LASTNAME => 'Customer - Last Name',
            self::CUSTOMER_COMPANY => 'Customer - Company',

            self::DELIVERY_COMPANY => 'Delivery - Company',
            self::DELIVERY_FIRSTNAME => 'Delivery - First Name',
            self::DELIVERY_LASTNAME => 'Delivery - Last Name',
            self::DELIVERY_ADDRESS1 => 'Delivery - Address 1',
            self::DELIVERY_ADDRESS2 => 'Delivery - Address 2',
            self::DELIVERY_POSTCODE => 'Delivery - Postal Code',
            self::DELIVERY_CITY => 'Delivery - City',
            self::DELIVERY_COUNTRY => 'Delivery - Country',
            self::DELIVERY_PHONE => 'Delivery - Phone',
            self::DELIVERY_PHONE_MOBILE => 'Delivery - Mobile',

            self::INVOICE_COMPANY => 'Invoice - Company',
            self::INVOICE_FIRSTNAME => 'Invoice - First Name',
            self::INVOICE_LASTNAME => 'Invoice - Last Name',
            self::INVOICE_ADDRESS1 => 'Invoice - Address 1',
            self::INVOICE_ADDRESS2 => 'Invoice - Address 2',
            self::INVOICE_POSTCODE => 'Invoice - Postal Code',
            self::INVOICE_CITY => 'Invoice - City',
            self::INVOICE_COUNTRY => 'Invoice - Country',
            self::INVOICE_PHONE => 'Invoice - Phone',
            self::INVOICE_PHONE_MOBILE => 'Invoice - Mobile',

            self::PRODUCT_REFERENCE => 'Product - Reference',
            self::PRODUCT_EAN13 => 'Product - EAN13',
            self::PRODUCT_SUPPLIER_REFERENCE => 'Product - Supplier Reference',
            self::PRODUCT_NAME => 'Product - Name',
            self::PRODUCT_QUANTITY => 'Product - Quantity',
            self::PRODUCT_PRICE_TAX_EXCL => 'Product - Unit Price (excl. tax)',
            self::PRODUCT_PRICE_TAX_INCL => 'Product - Unit Price (incl. tax)',
            self::PRODUCT_TOTAL_TAX_EXCL => 'Product - Total (excl. tax)',
            self::PRODUCT_TOTAL_TAX_INCL => 'Product - Total (incl. tax)',
            self::PRODUCT_TAX_RATE => 'Product - Tax Rate',

            self::CARRIER_NAME => 'Carrier',
            self::PAYMENT_METHOD => 'Payment Method',

            self::TOTAL_PAID_TAX_EXCL => 'Total Amount (excl. tax)',
            self::TOTAL_PAID_TAX_INCL => 'Total Amount (incl. tax)',
            self::TOTAL_SHIPPING_TAX_EXCL => 'Shipping Cost (excl. tax)',
            self::TOTAL_SHIPPING_TAX_INCL => 'Shipping Cost (incl. tax)',
            self::TOTAL_DISCOUNTS => 'Total Discounts',
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::ORDER_ID,
            self::ORDER_REFERENCE,
            self::ORDER_DATE,
            self::ORDER_STATE,
            self::ORDER_NOTE => 'order',

            self::CUSTOMER_EMAIL,
            self::CUSTOMER_FIRSTNAME,
            self::CUSTOMER_LASTNAME,
            self::CUSTOMER_COMPANY => 'customer',

            self::DELIVERY_COMPANY,
            self::DELIVERY_FIRSTNAME,
            self::DELIVERY_LASTNAME,
            self::DELIVERY_ADDRESS1,
            self::DELIVERY_ADDRESS2,
            self::DELIVERY_POSTCODE,
            self::DELIVERY_CITY,
            self::DELIVERY_COUNTRY,
            self::DELIVERY_PHONE,
            self::DELIVERY_PHONE_MOBILE => 'delivery',

            self::INVOICE_COMPANY,
            self::INVOICE_FIRSTNAME,
            self::INVOICE_LASTNAME,
            self::INVOICE_ADDRESS1,
            self::INVOICE_ADDRESS2,
            self::INVOICE_POSTCODE,
            self::INVOICE_CITY,
            self::INVOICE_COUNTRY,
            self::INVOICE_PHONE,
            self::INVOICE_PHONE_MOBILE => 'invoice',

            self::PRODUCT_REFERENCE,
            self::PRODUCT_EAN13,
            self::PRODUCT_SUPPLIER_REFERENCE,
            self::PRODUCT_NAME,
            self::PRODUCT_QUANTITY,
            self::PRODUCT_PRICE_TAX_EXCL,
            self::PRODUCT_PRICE_TAX_INCL,
            self::PRODUCT_TOTAL_TAX_EXCL,
            self::PRODUCT_TOTAL_TAX_INCL,
            self::PRODUCT_TAX_RATE => 'product',

            self::CARRIER_NAME,
            self::PAYMENT_METHOD => 'shipping_payment',

            self::TOTAL_PAID_TAX_EXCL,
            self::TOTAL_PAID_TAX_INCL,
            self::TOTAL_SHIPPING_TAX_EXCL,
            self::TOTAL_SHIPPING_TAX_INCL,
            self::TOTAL_DISCOUNTS => 'totals',
        };
    }

    /**
     * Get all columns as associative array [key => label]
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        $result = [];
        foreach (self::cases() as $column) {
            $result[$column->value] = $column->label();
        }

        return $result;
    }

    /**
     * Get all column keys
     *
     * @return string[]
     */
    public static function keys(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all column labels
     *
     * @return string[]
     */
    public static function labels(): array
    {
        return array_map(fn(self $column) => $column->label(), self::cases());
    }

    /**
     * Get columns by category
     *
     * @param string $category Category name
     *
     * @return self[]
     */
    public static function byCategory(string $category): array
    {
        return array_filter(
            self::cases(),
            fn(self $column) => $column->category() === $category
        );
    }

    /**
     * Create from string key with fallback
     *
     * @param string $key Column key
     * @param self|null $default Default value if key not found
     *
     * @return self|null
     */
    public static function fromString(string $key, ?self $default = null): ?self
    {
        return self::tryFrom($key) ?? $default;
    }
}
