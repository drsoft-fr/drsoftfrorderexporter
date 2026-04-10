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
 * Unified enum for export fields
 * Used by both CSV and XML exporters
 * Provides type-safe field keys with labels and tags
 */
enum ExportFieldEnum: string
{
    // Metadata fields (XML only)
    case METADATA_EXPORT_DATE = 'metadata_export_date';
    case METADATA_ORDERS_COUNT = 'metadata_orders_count';
    case METADATA_SHOP_NAME = 'metadata_shop_name';

    // Order fields
    case ORDER_ID = 'order_id';
    case ORDER_REFERENCE = 'order_reference';
    case ORDER_DATE = 'order_date';
    case ORDER_STATE = 'order_state';
    case ORDER_NOTE = 'order_note';

    // Customer fields
    case CUSTOMER_EMAIL = 'customer_email';
    case CUSTOMER_FIRSTNAME = 'customer_firstname';
    case CUSTOMER_LASTNAME = 'customer_lastname';
    case CUSTOMER_COMPANY = 'customer_company';

    // Delivery address fields
    case DELIVERY_COMPANY = 'delivery_company';
    case DELIVERY_FIRSTNAME = 'delivery_firstname';
    case DELIVERY_LASTNAME = 'delivery_lastname';
    case DELIVERY_ADDRESS1 = 'delivery_address1';
    case DELIVERY_ADDRESS2 = 'delivery_address2';
    case DELIVERY_POSTCODE = 'delivery_postcode';
    case DELIVERY_CITY = 'delivery_city';
    case DELIVERY_COUNTRY = 'delivery_country';
    case DELIVERY_COUNTRY_ISO = 'delivery_country_iso';
    case DELIVERY_PHONE = 'delivery_phone';
    case DELIVERY_PHONE_MOBILE = 'delivery_phone_mobile';

    // Invoice address fields
    case INVOICE_COMPANY = 'invoice_company';
    case INVOICE_FIRSTNAME = 'invoice_firstname';
    case INVOICE_LASTNAME = 'invoice_lastname';
    case INVOICE_ADDRESS1 = 'invoice_address1';
    case INVOICE_ADDRESS2 = 'invoice_address2';
    case INVOICE_POSTCODE = 'invoice_postcode';
    case INVOICE_CITY = 'invoice_city';
    case INVOICE_COUNTRY = 'invoice_country';
    case INVOICE_COUNTRY_ISO = 'invoice_country_iso';
    case INVOICE_PHONE = 'invoice_phone';
    case INVOICE_PHONE_MOBILE = 'invoice_phone_mobile';

    // Product fields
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
    case PRODUCT_WEIGHT = 'product_weight';
    case PRODUCT_WIDTH = 'product_width';
    case PRODUCT_HEIGHT = 'product_height';
    case PRODUCT_DEPTH = 'product_depth';

    // Carrier and payment fields
    case CARRIER_NAME = 'carrier_name';
    case PAYMENT_METHOD = 'payment_method';

    // Totals fields
    case TOTAL_PAID_TAX_EXCL = 'total_paid_tax_excl';
    case TOTAL_PAID_TAX_INCL = 'total_paid_tax_incl';
    case TOTAL_SHIPPING_TAX_EXCL = 'total_shipping_tax_excl';
    case TOTAL_SHIPPING_TAX_INCL = 'total_shipping_tax_incl';
    case TOTAL_DISCOUNTS = 'total_discounts';

    // Order-level computed fields (aggregated from products at data-fetch time)
    case ORDER_TOTAL_QUANTITY = 'order_total_quantity';
    case ORDER_TOTAL_WEIGHT = 'order_total_weight';
    case ORDER_MAX_WEIGHT = 'order_max_weight';
    case ORDER_MAX_HEIGHT = 'order_max_height';
    case ORDER_MAX_WIDTH = 'order_max_width';
    case ORDER_MAX_DEPTH = 'order_max_depth';

    /**
     * Get the human-readable label for this field
     *
     * @return string Field label
     */
    public function label(): string
    {
        return match ($this) {
            // Metadata
            self::METADATA_EXPORT_DATE => 'Export Date',
            self::METADATA_ORDERS_COUNT => 'Orders Count',
            self::METADATA_SHOP_NAME => 'Shop Name',

            // Order
            self::ORDER_ID => 'Order Number',
            self::ORDER_REFERENCE => 'Order Reference',
            self::ORDER_DATE => 'Order Date',
            self::ORDER_STATE => 'Order Status',
            self::ORDER_NOTE => 'Order Note',

            // Customer
            self::CUSTOMER_EMAIL => 'Customer - Email',
            self::CUSTOMER_FIRSTNAME => 'Customer - First Name',
            self::CUSTOMER_LASTNAME => 'Customer - Last Name',
            self::CUSTOMER_COMPANY => 'Customer - Company',

            // Delivery
            self::DELIVERY_COMPANY => 'Delivery - Company',
            self::DELIVERY_FIRSTNAME => 'Delivery - First Name',
            self::DELIVERY_LASTNAME => 'Delivery - Last Name',
            self::DELIVERY_ADDRESS1 => 'Delivery - Address 1',
            self::DELIVERY_ADDRESS2 => 'Delivery - Address 2',
            self::DELIVERY_POSTCODE => 'Delivery - Postal Code',
            self::DELIVERY_CITY => 'Delivery - City',
            self::DELIVERY_COUNTRY => 'Delivery - Country',
            self::DELIVERY_COUNTRY_ISO => 'Delivery - Country ISO',
            self::DELIVERY_PHONE => 'Delivery - Phone',
            self::DELIVERY_PHONE_MOBILE => 'Delivery - Mobile',

            // Invoice
            self::INVOICE_COMPANY => 'Invoice - Company',
            self::INVOICE_FIRSTNAME => 'Invoice - First Name',
            self::INVOICE_LASTNAME => 'Invoice - Last Name',
            self::INVOICE_ADDRESS1 => 'Invoice - Address 1',
            self::INVOICE_ADDRESS2 => 'Invoice - Address 2',
            self::INVOICE_POSTCODE => 'Invoice - Postal Code',
            self::INVOICE_CITY => 'Invoice - City',
            self::INVOICE_COUNTRY => 'Invoice - Country',
            self::INVOICE_COUNTRY_ISO => 'Invoice - Country ISO',
            self::INVOICE_PHONE => 'Invoice - Phone',
            self::INVOICE_PHONE_MOBILE => 'Invoice - Mobile',

            // Product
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

            // Product — dimensions & weight
            self::PRODUCT_WEIGHT => 'Product - Weight (kg)',
            self::PRODUCT_WIDTH  => 'Product - Width (cm)',
            self::PRODUCT_HEIGHT => 'Product - Height (cm)',
            self::PRODUCT_DEPTH  => 'Product - Depth (cm)',

            // Carrier and payment
            self::CARRIER_NAME => 'Carrier',
            self::PAYMENT_METHOD => 'Payment Method',

            // Totals
            self::TOTAL_PAID_TAX_EXCL => 'Total Amount (excl. tax)',
            self::TOTAL_PAID_TAX_INCL => 'Total Amount (incl. tax)',
            self::TOTAL_SHIPPING_TAX_EXCL => 'Shipping Cost (excl. tax)',
            self::TOTAL_SHIPPING_TAX_INCL => 'Shipping Cost (incl. tax)',
            self::TOTAL_DISCOUNTS => 'Total Discounts',

            // Order computed
            self::ORDER_TOTAL_QUANTITY => 'Total Packages (qty)',
            self::ORDER_TOTAL_WEIGHT   => 'Total Weight (kg)',
            self::ORDER_MAX_WEIGHT     => 'Max Product Weight (kg)',
            self::ORDER_MAX_HEIGHT     => 'Max Product Height (cm)',
            self::ORDER_MAX_WIDTH      => 'Max Product Width (cm)',
            self::ORDER_MAX_DEPTH      => 'Max Product Depth (cm)',
        };
    }

    /**
     * Get the XML tag name for this field
     *
     * @return string XML tag name
     */
    public function xmlTag(): string
    {
        return match ($this) {
            // Metadata
            self::METADATA_EXPORT_DATE => 'export_date',
            self::METADATA_ORDERS_COUNT => 'orders_count',
            self::METADATA_SHOP_NAME => 'shop_name',

            // Order
            self::ORDER_ID => 'id',
            self::ORDER_REFERENCE => 'reference',
            self::ORDER_DATE => 'date_add',
            self::ORDER_STATE => 'status',
            self::ORDER_NOTE => 'note',

            // Customer
            self::CUSTOMER_EMAIL => 'email',
            self::CUSTOMER_FIRSTNAME => 'firstname',
            self::CUSTOMER_LASTNAME => 'lastname',
            self::CUSTOMER_COMPANY => 'company',

            // Delivery
            self::DELIVERY_COMPANY => 'company',
            self::DELIVERY_FIRSTNAME => 'firstname',
            self::DELIVERY_LASTNAME => 'lastname',
            self::DELIVERY_ADDRESS1 => 'address1',
            self::DELIVERY_ADDRESS2 => 'address2',
            self::DELIVERY_POSTCODE => 'postcode',
            self::DELIVERY_CITY => 'city',
            self::DELIVERY_COUNTRY => 'country',
            self::DELIVERY_COUNTRY_ISO => 'country_iso',
            self::DELIVERY_PHONE => 'phone',
            self::DELIVERY_PHONE_MOBILE => 'phone_mobile',

            // Invoice
            self::INVOICE_COMPANY => 'company',
            self::INVOICE_FIRSTNAME => 'firstname',
            self::INVOICE_LASTNAME => 'lastname',
            self::INVOICE_ADDRESS1 => 'address1',
            self::INVOICE_ADDRESS2 => 'address2',
            self::INVOICE_POSTCODE => 'postcode',
            self::INVOICE_CITY => 'city',
            self::INVOICE_COUNTRY => 'country',
            self::INVOICE_COUNTRY_ISO => 'country_iso',
            self::INVOICE_PHONE => 'phone',
            self::INVOICE_PHONE_MOBILE => 'phone_mobile',

            // Product
            self::PRODUCT_REFERENCE => 'reference',
            self::PRODUCT_EAN13 => 'ean13',
            self::PRODUCT_SUPPLIER_REFERENCE => 'supplier_reference',
            self::PRODUCT_NAME => 'name',
            self::PRODUCT_QUANTITY => 'quantity',
            self::PRODUCT_PRICE_TAX_EXCL => 'price_tax_excl',
            self::PRODUCT_PRICE_TAX_INCL => 'price_tax_incl',
            self::PRODUCT_TOTAL_TAX_EXCL => 'total_price_tax_excl',
            self::PRODUCT_TOTAL_TAX_INCL => 'total_price_tax_incl',
            self::PRODUCT_TAX_RATE => 'tax_rate',

            // Product — dimensions & weight
            self::PRODUCT_WEIGHT => 'weight',
            self::PRODUCT_WIDTH  => 'width',
            self::PRODUCT_HEIGHT => 'height',
            self::PRODUCT_DEPTH  => 'depth',

            // Carrier and payment
            self::CARRIER_NAME => 'name',
            self::PAYMENT_METHOD => 'payment',

            // Totals
            self::TOTAL_PAID_TAX_EXCL => 'total_paid_tax_excl',
            self::TOTAL_PAID_TAX_INCL => 'total_paid_tax_incl',
            self::TOTAL_SHIPPING_TAX_EXCL => 'total_shipping_tax_excl',
            self::TOTAL_SHIPPING_TAX_INCL => 'total_shipping_tax_incl',
            self::TOTAL_DISCOUNTS => 'total_discounts',

            // Order computed
            self::ORDER_TOTAL_QUANTITY => 'total_quantity',
            self::ORDER_TOTAL_WEIGHT   => 'total_weight',
            self::ORDER_MAX_WEIGHT     => 'max_weight',
            self::ORDER_MAX_HEIGHT     => 'max_height',
            self::ORDER_MAX_WIDTH      => 'max_width',
            self::ORDER_MAX_DEPTH      => 'max_depth',
        };
    }

    /**
     * Get the category of this field
     *
     * @return string Field category
     */
    public function category(): string
    {
        return match ($this) {
            self::METADATA_EXPORT_DATE,
            self::METADATA_ORDERS_COUNT,
            self::METADATA_SHOP_NAME => 'metadata',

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
            self::DELIVERY_COUNTRY_ISO,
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
            self::INVOICE_COUNTRY_ISO,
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
            self::PRODUCT_TAX_RATE,
            self::PRODUCT_WEIGHT,
            self::PRODUCT_WIDTH,
            self::PRODUCT_HEIGHT,
            self::PRODUCT_DEPTH => 'product',

            self::CARRIER_NAME => 'carrier',
            self::PAYMENT_METHOD => 'payment',

            self::TOTAL_PAID_TAX_EXCL,
            self::TOTAL_PAID_TAX_INCL,
            self::TOTAL_SHIPPING_TAX_EXCL,
            self::TOTAL_SHIPPING_TAX_INCL,
            self::TOTAL_DISCOUNTS => 'totals',

            self::ORDER_TOTAL_QUANTITY,
            self::ORDER_TOTAL_WEIGHT,
            self::ORDER_MAX_WEIGHT,
            self::ORDER_MAX_HEIGHT,
            self::ORDER_MAX_WIDTH,
            self::ORDER_MAX_DEPTH => 'order',
        };
    }

    /**
     * Check if this field is metadata (XML only)
     *
     * @return bool True if metadata field
     */
    public function isMetadata(): bool
    {
        return $this->category() === 'metadata';
    }

    /**
     * Check if this field requires product data
     *
     * @return bool True if product field
     */
    public function isProductField(): bool
    {
        return $this->category() === 'product';
    }

    /**
     * Get all fields as associative array [key => label]
     *
     * @param bool $includeMetadata Include metadata fields (default: false for CSV compatibility)
     *
     * @return array<string, string>
     */
    public static function toArray(bool $includeMetadata = false): array
    {
        static $cache = [];
        $key = $includeMetadata ? 'with_meta' : 'no_meta';
        if (!isset($cache[$key])) {
            $result = [];
            foreach (self::cases() as $field) {
                if (!$includeMetadata && $field->isMetadata()) {
                    continue;
                }
                $result[$field->value] = $field->label();
            }
            $cache[$key] = $result;
        }
        return $cache[$key];
    }

    /**
     * Get all field keys
     *
     * @param bool $includeMetadata Include metadata fields (default: false for CSV compatibility)
     *
     * @return string[]
     */
    public static function keys(bool $includeMetadata = false): array
    {
        return array_keys(self::toArray($includeMetadata));
    }

    /**
     * Get all field labels
     *
     * @param bool $includeMetadata Include metadata fields (default: false for CSV compatibility)
     *
     * @return string[]
     */
    public static function labels(bool $includeMetadata = false): array
    {
        return array_values(self::toArray($includeMetadata));
    }

    /**
     * Get fields by category
     *
     * @param string $category Category name
     *
     * @return self[]
     */
    public static function byCategory(string $category): array
    {
        return array_filter(
            self::cases(),
            fn(self $field) => $field->category() === $category
        );
    }

    /**
     * Create from string key with fallback
     *
     * @param string $key Field key
     * @param self|null $default Default value if key not found
     *
     * @return self|null
     */
    public static function fromString(string $key, ?self $default = null): ?self
    {
        return self::tryFrom($key) ?? $default;
    }
}
