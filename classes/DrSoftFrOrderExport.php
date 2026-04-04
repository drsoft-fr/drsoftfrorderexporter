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
        // All needed fields are stored directly on order_detail (snapshot at order time).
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
                od.tax_rate
            FROM `' . _DB_PREFIX_ . 'order_detail` od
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
                    'reference'          => $product['product_reference'],
                    'ean13'              => $product['product_ean13'],
                    'upc'                => $product['product_upc'],
                    'supplier_reference' => $product['supplier_reference'] ?? '',
                    'name'               => $product['product_name'],
                    'quantity'           => $product['product_quantity'],
                    'price_tax_excl'     => $product['unit_price_tax_excl'],
                    'price_tax_incl'     => $product['unit_price_tax_incl'],
                    'total_price_tax_excl' => $product['total_price_tax_excl'],
                    'total_price_tax_incl' => $product['total_price_tax_incl'],
                    'reduction_percent'  => $product['reduction_percent'],
                    'reduction_amount'   => $product['reduction_amount'],
                    'tax_rate'           => $product['tax_rate'],
                ];
            }

            $ordersData[] = [
                'order' => [
                    'id'                       => $row['id_order'],
                    'reference'                => $row['reference'],
                    'date_add'                 => $row['date_add'],
                    'date_upd'                 => $row['date_upd'],
                    'total_paid_tax_excl'      => $row['total_paid_tax_excl'],
                    'total_paid_tax_incl'      => $row['total_paid_tax_incl'],
                    'total_products'           => $row['total_products'],
                    'total_products_wt'        => $row['total_products_wt'],
                    'total_shipping'           => $row['total_shipping'],
                    'total_shipping_tax_excl'  => $row['total_shipping_tax_excl'],
                    'total_shipping_tax_incl'  => $row['total_shipping_tax_incl'],
                    'total_discounts'          => $row['total_discounts'],
                    'total_discounts_tax_excl' => $row['total_discounts_tax_excl'],
                    'total_discounts_tax_incl' => $row['total_discounts_tax_incl'],
                    'payment'                  => $row['payment'],
                    'module'                   => $row['module'],
                    'invoice_number'           => $row['invoice_number'],
                    'delivery_number'          => $row['delivery_number'],
                    'gift'                     => $row['gift'],
                    'gift_message'             => $row['gift_message'],
                    'recyclable'               => $row['recyclable'],
                    'note'                     => $row['note'],
                ],
                'customer' => [
                    'id'        => $row['id_customer'],
                    'email'     => $row['email'],
                    'firstname' => $row['c_firstname'],
                    'lastname'  => $row['c_lastname'],
                    'company'   => $row['ad_company'] ?: $row['ai_company'],
                    'siret'     => $row['siret'] ?? '',
                    'ape'       => $row['ape'] ?? '',
                ],
                'address_delivery' => [
                    'alias'        => $row['ad_alias'],
                    'company'      => $row['ad_company'],
                    'lastname'     => $row['ad_lastname'],
                    'firstname'    => $row['ad_firstname'],
                    'address1'     => $row['ad_address1'],
                    'address2'     => $row['ad_address2'],
                    'postcode'     => $row['ad_postcode'],
                    'city'         => $row['ad_city'],
                    'country'      => $row['cd_name'] ?? '',
                    'country_iso'  => $row['cd_iso_code'] ?? '',
                    'state'        => $row['sd_name'] ?? '',
                    'phone'        => $row['ad_phone'],
                    'phone_mobile' => $row['ad_phone_mobile'],
                    'vat_number'   => $row['ad_vat_number'],
                    'dni'          => $row['ad_dni'],
                ],
                'address_invoice' => [
                    'alias'        => $row['ai_alias'],
                    'company'      => $row['ai_company'],
                    'lastname'     => $row['ai_lastname'],
                    'firstname'    => $row['ai_firstname'],
                    'address1'     => $row['ai_address1'],
                    'address2'     => $row['ai_address2'],
                    'postcode'     => $row['ai_postcode'],
                    'city'         => $row['ai_city'],
                    'country'      => $row['ci_name'] ?? '',
                    'country_iso'  => $row['ci_iso_code'] ?? '',
                    'state'        => $row['si_name'] ?? '',
                    'phone'        => $row['ai_phone'],
                    'phone_mobile' => $row['ai_phone_mobile'],
                    'vat_number'   => $row['ai_vat_number'],
                    'dni'          => $row['ai_dni'],
                ],
                'carrier' => [
                    'name'         => $row['car_name'] ?? '',
                    'delay'        => $row['car_delay'] ?? '',
                    'tracking_url' => $row['tracking_number'] ?? '',
                ],
                'order_state' => [
                    'id'   => $row['current_state'],
                    'name' => $row['os_name'] ?? '',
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

    /**
     * Check if an order can be exported
     *
     * @param int $orderId Order ID to check
     * @return array ['can_export' => bool, 'message' => string]
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public static function canExportOrder(int $orderId): array
    {
        $result = [
            'can_export' => true,
            'message' => '',
        ];

        // Check if duplicate prevention is enabled
        if (Configuration::get('DRSOFT_FR_PREVENT_DUPLICATE_EXPORT')) {
            $exportStatus = DrSoftFrOrderStatus::getOrderExportStatus($orderId);

            if ($exportStatus && $exportStatus['export_status'] === ExportStatusEnum::SENT->value) {
                $result['can_export'] = false;
                $result['message'] = sprintf(
                    'This order was already exported on %s. Do you really want to re-export it?',
                    date('d/m/Y H:i', strtotime($exportStatus['last_export_date']))
                );
            }
        }

        // Check order status filters
        $orderStatesFilter = json_decode(Configuration::get('DRSOFT_FR_ORDER_STATES_FILTER'), true) ?: [];

        if (!empty($orderStatesFilter)) {
            $order = new Order((int)$orderId);
            $currentState = $order->getCurrentState();

            if (!in_array($currentState, $orderStatesFilter)) {
                $result['can_export'] = false;
                $result['message'] = 'The status of this order does not allow export.';
            }
        }

        return $result;
    }
}
