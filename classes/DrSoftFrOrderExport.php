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

use DrSoftFr\Module\OrderExporter\Enum\ExportFormat;
use DrSoftFr\Module\OrderExporter\Enum\ExportMethod;
use DrSoftFr\Module\OrderExporter\Enum\ExportStatusEnum;
use DrSoftFr\Module\OrderExporter\Service\ExportService;
use DrSoftFr\Module\OrderExporter\Transmitter\EmailTransmitter;
use DrSoftFr\Module\OrderExporter\Transmitter\FtpTransmitter;
use DrSoftFr\Module\OrderExporter\Transmitter\WebhookTransmitter;

if (!defined('_PS_VERSION_')) {
    exit;
}

class DrSoftFrOrderExport
{
    /**
     * Export one or more orders
     *
     * @param array $orderIds Order IDs to export
     * @param ExportFormat|string $format Export format (enum or string)
     * @param ExportMethod|string $method Export method (enum or string)
     * @param array $options Export options
     * @return array Export result
     */
    public static function exportOrders(
        array               $orderIds,
        ExportFormat|string $format = 'csv',
        ExportMethod|string $method = 'download',
        array               $options = []
    ): array
    {
        // Convert string to enum if necessary
        $formatEnum = ExportFormat::fromValue($format);
        $methodEnum = ExportMethod::fromValue($method);

        $result = [
            'success' => false,
            'message' => '',
            'file_path' => null,
            'orders_count' => 0,
        ];

        $logsEnabled = (bool)Configuration::get('DRSOFT_FR_ENABLE_LOGS');

        try {
            // Validate orders
            if (empty($orderIds)) {
                throw new Exception('No orders to export.');
            }

            if ($logsEnabled) {
                PrestaShopLogger::addLog(
                    sprintf('drSoft.fr Order Export: Starting export of %d order(s) - IDs: %s', count($orderIds), implode(',', $orderIds)),
                    1
                );
            }

            // Retrieve order data
            $ordersData = self::getOrdersData($orderIds);

            if (empty($ordersData)) {
                throw new Exception('No order data found.');
            }

            if ($logsEnabled) {
                PrestaShopLogger::addLog(
                    sprintf('drSoft.fr Order Export: %d order(s) loaded, Format: %s', count($ordersData), $formatEnum->value),
                    1
                );
            }

            $exportService = new ExportService();

            // Generate export file
            $filePath = $exportService->export($ordersData, $formatEnum, $options);

            if (!$filePath) {
                throw new Exception('Error generating export file.');
            }

            if ($logsEnabled) {
                PrestaShopLogger::addLog(
                    sprintf('drSoft.fr Order Export: File generated: %s', basename($filePath)),
                    1
                );
            }

            // Transmit file using selected method
            $transmitted = self::transmitFile($filePath, $methodEnum, $options);

            if (!$transmitted) {
                throw new Exception('Error transmitting file.');
            }

            // Update statuses (one UPSERT per order) and batch-insert history
            foreach ($orderIds as $orderId) {
                DrSoftFrOrderStatus::updateOrderExportStatus($orderId, ExportStatusEnum::SENT);
            }
            DrSoftFrExportHistory::addEntries($orderIds, $formatEnum->value, $methodEnum->value, 'success', $filePath);

            $result['success'] = true;
            $result['message'] = sprintf(
                '%d order(s) successfully exported.',
                count($orderIds)
            );
            $result['file_path'] = $filePath;
            $result['orders_count'] = count($orderIds);

        } catch (Exception $e) {
            $result['success'] = false;
            $result['message'] = $e->getMessage();

            if ($logsEnabled) {
                PrestaShopLogger::addLog(
                    'drSoft.fr Order Export Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'DrSoftFrOrderExport',
                    null,
                    true
                );
            }

            // Update error status and batch-insert history
            foreach ($orderIds as $orderId) {
                DrSoftFrOrderStatus::updateOrderExportStatus($orderId, ExportStatusEnum::ERROR, $e->getMessage());
            }
            DrSoftFrExportHistory::addEntries($orderIds, $formatEnum->value, $methodEnum->value, 'error', null, $e->getMessage());
        }

        return $result;
    }

    /**
     * Retrieve complete order data
     *
     * @param array $orderIds Order IDs
     * @return array Complete order data
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public static function getOrdersData(array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $langId = (int)Configuration::get('PS_LANG_DEFAULT');
        $db = Db::getInstance();
        $ids = implode(',', array_map('intval', $orderIds));

        // Single query: orders + customer + addresses + countries + states + carrier + order state + tracking.
        // Replaces ~10 ObjectModel instantiations (and their individual queries) per order.
        $rows = $db->executeS('
            SELECT
                o.id_order, o.reference, o.date_add, o.date_upd,
                o.total_paid_tax_excl, o.total_paid_tax_incl,
                o.total_products, o.total_products_wt,
                o.total_shipping, o.total_shipping_tax_excl, o.total_shipping_tax_incl,
                o.total_discounts, o.total_discounts_tax_excl, o.total_discounts_tax_incl,
                o.payment, o.module, o.invoice_number, o.delivery_number,
                o.gift, o.gift_message, o.recyclable, o.note,
                o.current_state,
                c.id_customer, c.email,
                c.firstname  AS c_firstname,  c.lastname  AS c_lastname,
                c.siret, c.ape,
                ad.alias     AS ad_alias,     ad.company  AS ad_company,
                ad.lastname  AS ad_lastname,  ad.firstname AS ad_firstname,
                ad.address1  AS ad_address1,  ad.address2  AS ad_address2,
                ad.postcode  AS ad_postcode,  ad.city      AS ad_city,
                ad.phone     AS ad_phone,     ad.phone_mobile AS ad_phone_mobile,
                ad.vat_number AS ad_vat_number, ad.dni     AS ad_dni,
                cdl.name     AS cd_name,      cd.iso_code  AS cd_iso_code,
                sd.name      AS sd_name,
                ai.alias     AS ai_alias,     ai.company  AS ai_company,
                ai.lastname  AS ai_lastname,  ai.firstname AS ai_firstname,
                ai.address1  AS ai_address1,  ai.address2  AS ai_address2,
                ai.postcode  AS ai_postcode,  ai.city      AS ai_city,
                ai.phone     AS ai_phone,     ai.phone_mobile AS ai_phone_mobile,
                ai.vat_number AS ai_vat_number, ai.dni     AS ai_dni,
                cil.name     AS ci_name,      ci.iso_code  AS ci_iso_code,
                si.name      AS si_name,
                car.name     AS car_name,
                carl.delay   AS car_delay,
                osl.name     AS os_name,
                (SELECT tracking_number
                 FROM `' . _DB_PREFIX_ . 'order_carrier`
                 WHERE id_order = o.id_order
                 ORDER BY id_order_carrier DESC LIMIT 1) AS tracking_number
            FROM `' . _DB_PREFIX_ . 'orders` o
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c
                ON c.id_customer = o.id_customer
            LEFT JOIN `' . _DB_PREFIX_ . 'address` ad
                ON ad.id_address = o.id_address_delivery
            LEFT JOIN `' . _DB_PREFIX_ . 'country` cd
                ON cd.id_country = ad.id_country
            LEFT JOIN `' . _DB_PREFIX_ . 'country_lang` cdl
                ON cdl.id_country = cd.id_country AND cdl.id_lang = ' . $langId . '
            LEFT JOIN `' . _DB_PREFIX_ . 'state` sd
                ON sd.id_state = ad.id_state
            LEFT JOIN `' . _DB_PREFIX_ . 'address` ai
                ON ai.id_address = o.id_address_invoice
            LEFT JOIN `' . _DB_PREFIX_ . 'country` ci
                ON ci.id_country = ai.id_country
            LEFT JOIN `' . _DB_PREFIX_ . 'country_lang` cil
                ON cil.id_country = ci.id_country AND cil.id_lang = ' . $langId . '
            LEFT JOIN `' . _DB_PREFIX_ . 'state` si
                ON si.id_state = ai.id_state
            LEFT JOIN `' . _DB_PREFIX_ . 'carrier` car
                ON car.id_carrier = o.id_carrier
            LEFT JOIN `' . _DB_PREFIX_ . 'carrier_lang` carl
                ON carl.id_carrier = car.id_carrier AND carl.id_lang = ' . $langId . '
            LEFT JOIN `' . _DB_PREFIX_ . 'order_state_lang` osl
                ON osl.id_order_state = o.current_state AND osl.id_lang = ' . $langId . '
            WHERE o.id_order IN (' . $ids . ')'
        ) ?: [];

        if (empty($rows)) {
            return [];
        }

        // Products — one batch query for all orders.
        // product_weight is stored on order_detail (snapshot at order time).
        // Dimensions (width, height, depth) are joined from ps_product / ps_product_attribute
        // (current values — not historical, but no snapshot exists for these fields).
        $allProducts = $db->executeS('
            SELECT
                od.id_order,
                od.product_reference,
                od.product_ean13,
                od.product_upc,
                od.product_supplier_reference AS supplier_reference,
                od.product_name,
                od.product_quantity,
                od.unit_price_tax_excl,
                od.unit_price_tax_incl,
                od.total_price_tax_excl,
                od.total_price_tax_incl,
                od.reduction_percent,
                od.reduction_amount,
                od.tax_rate,
                od.product_weight,
                COALESCE(p.width, 0)  AS product_width,
                COALESCE(p.height, 0) AS product_height,
                COALESCE(p.depth, 0)  AS product_depth
            FROM `' . _DB_PREFIX_ . 'order_detail` od
            LEFT JOIN `' . _DB_PREFIX_ . 'product` p
                ON p.id_product = od.product_id
            WHERE od.id_order IN (' . $ids . ')
            ORDER BY od.id_order, od.id_order_detail'
        ) ?: [];

        // Index products by order ID for O(1) lookup
        $productsByOrder = [];
        foreach ($allProducts as $product) {
            $productsByOrder[(int)$product['id_order']][] = $product;
        }

        // Build output structure
        $ordersData = [];
        foreach ($rows as $row) {
            $orderId = (int)$row['id_order'];
            $productsData = [];

            foreach ($productsByOrder[$orderId] ?? [] as $product) {
                $productsData[] = [
                    'reference'            => (string)($product['product_reference'] ?? ''),
                    'ean13'                => (string)($product['product_ean13'] ?? ''),
                    'upc'                  => (string)($product['product_upc'] ?? ''),
                    'supplier_reference'   => (string)($product['supplier_reference'] ?? ''),
                    'name'                 => (string)($product['product_name'] ?? ''),
                    'quantity'             => (int)($product['product_quantity'] ?? 0),
                    'price_tax_excl'       => (string)($product['unit_price_tax_excl'] ?? '0'),
                    'price_tax_incl'       => (string)($product['unit_price_tax_incl'] ?? '0'),
                    'total_price_tax_excl' => (string)($product['total_price_tax_excl'] ?? '0'),
                    'total_price_tax_incl' => (string)($product['total_price_tax_incl'] ?? '0'),
                    'reduction_percent'    => (string)($product['reduction_percent'] ?? '0'),
                    'reduction_amount'     => (string)($product['reduction_amount'] ?? '0'),
                    'tax_rate'             => (string)($product['tax_rate'] ?? '0'),
                    'weight'               => (string)($product['product_weight'] ?? '0'),
                    'width'                => (string)($product['product_width'] ?? '0'),
                    'height'               => (string)($product['product_height'] ?? '0'),
                    'depth'                => (string)($product['product_depth'] ?? '0'),
                ];
            }

            // Compute order-level aggregates from product data
            $totalQuantity = 0;
            $totalWeight   = 0.0;
            $maxWeight     = 0.0;
            $maxHeight     = 0.0;
            $maxWidth      = 0.0;
            $maxDepth      = 0.0;
            foreach ($productsData as $pd) {
                $qty    = (int)$pd['quantity'];
                $weight = (float)$pd['weight'];
                $totalQuantity += $qty;
                $totalWeight   += $weight * $qty;
                if ($weight > $maxWeight) $maxWeight = $weight;
                $h = (float)$pd['height'];
                if ($h > $maxHeight) $maxHeight = $h;
                $w = (float)$pd['width'];
                if ($w > $maxWidth) $maxWidth = $w;
                $d = (float)$pd['depth'];
                if ($d > $maxDepth) $maxDepth = $d;
            }

            $ordersData[] = [
                'order' => [
                    'id'                       => (int)$row['id_order'],
                    'reference'                => (string)($row['reference'] ?? ''),
                    'date_add'                 => (string)($row['date_add'] ?? ''),
                    'date_upd'                 => (string)($row['date_upd'] ?? ''),
                    'total_paid_tax_excl'      => (string)($row['total_paid_tax_excl'] ?? '0'),
                    'total_paid_tax_incl'      => (string)($row['total_paid_tax_incl'] ?? '0'),
                    'total_products'           => (string)($row['total_products'] ?? '0'),
                    'total_products_wt'        => (string)($row['total_products_wt'] ?? '0'),
                    'total_shipping'           => (string)($row['total_shipping'] ?? '0'),
                    'total_shipping_tax_excl'  => (string)($row['total_shipping_tax_excl'] ?? '0'),
                    'total_shipping_tax_incl'  => (string)($row['total_shipping_tax_incl'] ?? '0'),
                    'total_discounts'          => (string)($row['total_discounts'] ?? '0'),
                    'total_discounts_tax_excl' => (string)($row['total_discounts_tax_excl'] ?? '0'),
                    'total_discounts_tax_incl' => (string)($row['total_discounts_tax_incl'] ?? '0'),
                    'payment'                  => (string)($row['payment'] ?? ''),
                    'module'                   => (string)($row['module'] ?? ''),
                    'invoice_number'           => (string)($row['invoice_number'] ?? ''),
                    'delivery_number'          => (string)($row['delivery_number'] ?? ''),
                    'gift'                     => (string)($row['gift'] ?? ''),
                    'gift_message'             => (string)($row['gift_message'] ?? ''),
                    'recyclable'               => (string)($row['recyclable'] ?? ''),
                    'note'                     => (string)($row['note'] ?? ''),
                    // Computed from products
                    'total_quantity'            => $totalQuantity,
                    'total_weight'              => round($totalWeight, 3),
                    'max_weight'                => round($maxWeight, 3),
                    'max_height'                => round($maxHeight, 3),
                    'max_width'                 => round($maxWidth, 3),
                    'max_depth'                 => round($maxDepth, 3),
                ],
                'customer' => [
                    'id'        => (int)($row['id_customer'] ?? 0),
                    'email'     => (string)($row['email'] ?? ''),
                    'firstname' => (string)($row['c_firstname'] ?? ''),
                    'lastname'  => (string)($row['c_lastname'] ?? ''),
                    'company'   => (string)(($row['ad_company'] ?: $row['ai_company']) ?? ''),
                    'siret'     => (string)($row['siret'] ?? ''),
                    'ape'       => (string)($row['ape'] ?? ''),
                ],
                'address_delivery' => [
                    'alias'        => (string)($row['ad_alias'] ?? ''),
                    'company'      => (string)($row['ad_company'] ?? ''),
                    'lastname'     => (string)($row['ad_lastname'] ?? ''),
                    'firstname'    => (string)($row['ad_firstname'] ?? ''),
                    'address1'     => (string)($row['ad_address1'] ?? ''),
                    'address2'     => (string)($row['ad_address2'] ?? ''),
                    'postcode'     => (string)($row['ad_postcode'] ?? ''),
                    'city'         => (string)($row['ad_city'] ?? ''),
                    'country'      => (string)($row['cd_name'] ?? ''),
                    'country_iso'  => (string)($row['cd_iso_code'] ?? ''),
                    'state'        => (string)($row['sd_name'] ?? ''),
                    'phone'        => (string)($row['ad_phone'] ?? ''),
                    'phone_mobile' => (string)($row['ad_phone_mobile'] ?? ''),
                    'vat_number'   => (string)($row['ad_vat_number'] ?? ''),
                    'dni'          => (string)($row['ad_dni'] ?? ''),
                ],
                'address_invoice' => [
                    'alias'        => (string)($row['ai_alias'] ?? ''),
                    'company'      => (string)($row['ai_company'] ?? ''),
                    'lastname'     => (string)($row['ai_lastname'] ?? ''),
                    'firstname'    => (string)($row['ai_firstname'] ?? ''),
                    'address1'     => (string)($row['ai_address1'] ?? ''),
                    'address2'     => (string)($row['ai_address2'] ?? ''),
                    'postcode'     => (string)($row['ai_postcode'] ?? ''),
                    'city'         => (string)($row['ai_city'] ?? ''),
                    'country'      => (string)($row['ci_name'] ?? ''),
                    'country_iso'  => (string)($row['ci_iso_code'] ?? ''),
                    'state'        => (string)($row['si_name'] ?? ''),
                    'phone'        => (string)($row['ai_phone'] ?? ''),
                    'phone_mobile' => (string)($row['ai_phone_mobile'] ?? ''),
                    'vat_number'   => (string)($row['ai_vat_number'] ?? ''),
                    'dni'          => (string)($row['ai_dni'] ?? ''),
                ],
                'carrier' => [
                    'name'         => (string)($row['car_name'] ?? ''),
                    'delay'        => (string)($row['car_delay'] ?? ''),
                    'tracking_url' => (string)($row['tracking_number'] ?? ''),
                ],
                'order_state' => [
                    'id'   => (int)($row['current_state'] ?? 0),
                    'name' => (string)($row['os_name'] ?? ''),
                ],
                'products' => $productsData,
            ];
        }

        return $ordersData;
    }

    /**
     * Transmit file using selected method
     *
     * @param string $filePath File path to transmit
     * @param ExportMethod $method Export method enum
     * @param array $options Transmission options
     * @return bool True if successful
     * @throws Exception If method not supported
     */
    protected static function transmitFile(
        string       $filePath,
        ExportMethod $method,
        array        $options = []
    ): bool
    {
        return match ($method) {
            ExportMethod::DOWNLOAD => true, // Download handled by controller
            ExportMethod::EMAIL => (new EmailTransmitter())->send($filePath, $options),
            ExportMethod::FTP => (new FtpTransmitter())->send($filePath, $options),
            ExportMethod::WEBHOOK => (new WebhookTransmitter())->send($filePath, $options),
        };
    }

}
