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

        try {
            // Validate orders
            if (empty($orderIds)) {
                throw new Exception('No orders to export.');
            }

            // Log: Export start
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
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

            // Log: Data retrieved
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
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

            // Log: File generated
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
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

            // Update statuses and history
            foreach ($orderIds as $orderId) {
                DrSoftFrOrderStatus::updateOrderExportStatus($orderId, ExportStatusEnum::SENT);
                DrSoftFrExportHistory::addEntry(
                    $orderId,
                    $formatEnum->value,
                    $methodEnum->value,
                    'success',
                    $filePath
                );
            }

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

            // Log error
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr Order Export Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'DrSoftFrOrderExport',
                    null,
                    true
                );
            }

            // Update error status
            foreach ($orderIds as $orderId) {
                DrSoftFrOrderStatus::updateOrderExportStatus(
                    $orderId,
                    ExportStatusEnum::ERROR,
                    $e->getMessage()
                );
                DrSoftFrExportHistory::addEntry(
                    $orderId,
                    $formatEnum->value,
                    $methodEnum->value,
                    'error',
                    null,
                    $e->getMessage()
                );
            }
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
        $ordersData = [];

        foreach ($orderIds as $orderId) {
            $order = new Order((int)$orderId);

            if (!Validate::isLoadedObject($order)) {
                continue;
            }

            // Customer information
            $customer = new Customer((int)$order->id_customer);
            $addressDelivery = new Address((int)$order->id_address_delivery);
            $addressInvoice = new Address((int)$order->id_address_invoice);
            $countryDelivery = new Country((int)$addressDelivery->id_country);
            $countryInvoice = new Country((int)$addressInvoice->id_country);
            $stateDelivery = $addressDelivery->id_state ? new State((int)$addressDelivery->id_state) : null;
            $stateInvoice = $addressInvoice->id_state ? new State((int)$addressInvoice->id_state) : null;

            // Payment and delivery information
            $carrier = new Carrier((int)$order->id_carrier);
            $orderState = new OrderState((int)$order->getCurrentState(), Configuration::get('PS_LANG_DEFAULT'));

            // Order products
            $products = $order->getProducts();
            $productsData = [];

            foreach ($products as $product) {
                $productObj = new Product((int)$product['product_id']);

                $productsData[] = [
                    'reference' => $product['product_reference'],
                    'ean13' => $product['product_ean13'],
                    'upc' => $product['product_upc'],
                    'supplier_reference' => $product['supplier_reference'] ?? '',
                    'name' => $product['product_name'],
                    'quantity' => $product['product_quantity'],
                    'price_tax_excl' => $product['unit_price_tax_excl'],
                    'price_tax_incl' => $product['unit_price_tax_incl'],
                    'total_price_tax_excl' => $product['total_price_tax_excl'],
                    'total_price_tax_incl' => $product['total_price_tax_incl'],
                    'reduction_percent' => $product['reduction_percent'],
                    'reduction_amount' => $product['reduction_amount'],
                    'tax_rate' => $product['tax_rate'],
                ];
            }

            // Complete order data
            $ordersData[] = [
                'order' => [
                    'id' => $order->id,
                    'reference' => $order->reference,
                    'date_add' => $order->date_add,
                    'date_upd' => $order->date_upd,
                    'total_paid_tax_excl' => $order->total_paid_tax_excl,
                    'total_paid_tax_incl' => $order->total_paid_tax_incl,
                    'total_products' => $order->total_products,
                    'total_products_wt' => $order->total_products_wt,
                    'total_shipping' => $order->total_shipping,
                    'total_shipping_tax_excl' => $order->total_shipping_tax_excl,
                    'total_shipping_tax_incl' => $order->total_shipping_tax_incl,
                    'total_discounts' => $order->total_discounts,
                    'total_discounts_tax_excl' => $order->total_discounts_tax_excl,
                    'total_discounts_tax_incl' => $order->total_discounts_tax_incl,
                    'payment' => $order->payment,
                    'module' => $order->module,
                    'invoice_number' => $order->invoice_number,
                    'delivery_number' => $order->delivery_number,
                    'gift' => $order->gift,
                    'gift_message' => $order->gift_message,
                    'recyclable' => $order->recyclable,
                    'note' => $order->note,
                ],
                'customer' => [
                    'id' => $customer->id,
                    'email' => $customer->email,
                    'firstname' => $customer->firstname,
                    'lastname' => $customer->lastname,
                    'company' => $addressDelivery->company ?: $addressInvoice->company,
                    'siret' => $customer->siret ?? '',
                    'ape' => $customer->ape ?? '',
                ],
                'address_delivery' => [
                    'alias' => $addressDelivery->alias,
                    'company' => $addressDelivery->company,
                    'lastname' => $addressDelivery->lastname,
                    'firstname' => $addressDelivery->firstname,
                    'address1' => $addressDelivery->address1,
                    'address2' => $addressDelivery->address2,
                    'postcode' => $addressDelivery->postcode,
                    'city' => $addressDelivery->city,
                    'country' => is_array($countryDelivery->name) ? ($countryDelivery->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $countryDelivery->name,
                    'country_iso' => $countryDelivery->iso_code,
                    'state' => $stateDelivery ? (is_array($stateDelivery->name) ? ($stateDelivery->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $stateDelivery->name) : '',
                    'phone' => $addressDelivery->phone,
                    'phone_mobile' => $addressDelivery->phone_mobile,
                    'vat_number' => $addressDelivery->vat_number,
                    'dni' => $addressDelivery->dni,
                ],
                'address_invoice' => [
                    'alias' => $addressInvoice->alias,
                    'company' => $addressInvoice->company,
                    'lastname' => $addressInvoice->lastname,
                    'firstname' => $addressInvoice->firstname,
                    'address1' => $addressInvoice->address1,
                    'address2' => $addressInvoice->address2,
                    'postcode' => $addressInvoice->postcode,
                    'city' => $addressInvoice->city,
                    'country' => is_array($countryInvoice->name) ? ($countryInvoice->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $countryInvoice->name,
                    'country_iso' => $countryInvoice->iso_code,
                    'state' => $stateInvoice ? (is_array($stateInvoice->name) ? ($stateInvoice->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $stateInvoice->name) : '',
                    'phone' => $addressInvoice->phone,
                    'phone_mobile' => $addressInvoice->phone_mobile,
                    'vat_number' => $addressInvoice->vat_number,
                    'dni' => $addressInvoice->dni,
                ],
                'carrier' => [
                    'name' => is_array($carrier->name) ? ($carrier->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $carrier->name,
                    'delay' => is_array($carrier->delay) ? ($carrier->delay[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $carrier->delay,
                    'tracking_url' => $order->getWsShippingNumber(),
                ],
                'order_state' => [
                    'id' => $orderState->id,
                    'name' => is_array($orderState->name) ? ($orderState->name[Configuration::get('PS_LANG_DEFAULT')] ?? '') : $orderState->name,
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
