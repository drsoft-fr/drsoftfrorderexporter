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

namespace DrSoftFr\Module\OrderExporter\Exporter;

use Configuration;
use DOMDocument;
use Exception;
use PrestaShopLogger;
use SimpleXMLElement;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class XmlExporter
{
    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><drsoft_fr_order_exporter></drsoft_fr_order_exporter>');

            // Metadata
            $metadata = $xml->addChild('metadata');
            $metadata->addChild('export_date', date('Y-m-d H:i:s'));
            $metadata->addChild('orders_count', count($ordersData));
            $metadata->addChild('shop_name', Configuration::get('PS_SHOP_NAME'));

            // Orders
            $orders = $xml->addChild('orders');

            foreach ($ordersData as $orderData) {
                $order = $orders->addChild('order');

                // Order information
                $orderInfo = $order->addChild('order_info');
                $this->addChildWithCData($orderInfo, 'id', $orderData['order']['id']);
                $this->addChildWithCData($orderInfo, 'reference', $orderData['order']['reference']);
                $this->addChildWithCData($orderInfo, 'date_add', $orderData['order']['date_add']);
                $this->addChildWithCData($orderInfo, 'status', $orderData['order_state']['name']);
                $orderInfo->addChild('total_paid_tax_excl', $orderData['order']['total_paid_tax_excl']);
                $orderInfo->addChild('total_paid_tax_incl', $orderData['order']['total_paid_tax_incl']);
                $orderInfo->addChild('total_shipping_tax_excl', $orderData['order']['total_shipping_tax_excl']);
                $orderInfo->addChild('total_shipping_tax_incl', $orderData['order']['total_shipping_tax_incl']);
                $orderInfo->addChild('total_discounts', $orderData['order']['total_discounts']);
                $this->addChildWithCData($orderInfo, 'payment', $orderData['order']['payment']);
                $this->addChildWithCData($orderInfo, 'note', $orderData['order']['note']);

                // Customer
                $customer = $order->addChild('customer');
                $this->addChildWithCData($customer, 'email', $orderData['customer']['email']);
                $this->addChildWithCData($customer, 'firstname', $orderData['customer']['firstname']);
                $this->addChildWithCData($customer, 'lastname', $orderData['customer']['lastname']);
                $this->addChildWithCData($customer, 'company', $orderData['customer']['company']);

                // Delivery address
                $delivery = $order->addChild('address_delivery');
                $this->addChildWithCData($delivery, 'company', $orderData['address_delivery']['company']);
                $this->addChildWithCData($delivery, 'firstname', $orderData['address_delivery']['firstname']);
                $this->addChildWithCData($delivery, 'lastname', $orderData['address_delivery']['lastname']);
                $this->addChildWithCData($delivery, 'address1', $orderData['address_delivery']['address1']);
                $this->addChildWithCData($delivery, 'address2', $orderData['address_delivery']['address2']);
                $this->addChildWithCData($delivery, 'postcode', $orderData['address_delivery']['postcode']);
                $this->addChildWithCData($delivery, 'city', $orderData['address_delivery']['city']);
                $this->addChildWithCData($delivery, 'country', $orderData['address_delivery']['country']);
                $this->addChildWithCData($delivery, 'country_iso', $orderData['address_delivery']['country_iso']);
                $this->addChildWithCData($delivery, 'phone', $orderData['address_delivery']['phone']);
                $this->addChildWithCData($delivery, 'phone_mobile', $orderData['address_delivery']['phone_mobile']);

                // Billing address
                $invoice = $order->addChild('address_invoice');
                $this->addChildWithCData($invoice, 'company', $orderData['address_invoice']['company']);
                $this->addChildWithCData($invoice, 'firstname', $orderData['address_invoice']['firstname']);
                $this->addChildWithCData($invoice, 'lastname', $orderData['address_invoice']['lastname']);
                $this->addChildWithCData($invoice, 'address1', $orderData['address_invoice']['address1']);
                $this->addChildWithCData($invoice, 'address2', $orderData['address_invoice']['address2']);
                $this->addChildWithCData($invoice, 'postcode', $orderData['address_invoice']['postcode']);
                $this->addChildWithCData($invoice, 'city', $orderData['address_invoice']['city']);
                $this->addChildWithCData($invoice, 'country', $orderData['address_invoice']['country']);
                $this->addChildWithCData($invoice, 'country_iso', $orderData['address_invoice']['country_iso']);
                $this->addChildWithCData($invoice, 'phone', $orderData['address_invoice']['phone']);
                $this->addChildWithCData($invoice, 'phone_mobile', $orderData['address_invoice']['phone_mobile']);

                // Carrier
                $carrier = $order->addChild('carrier');
                $this->addChildWithCData($carrier, 'name', $orderData['carrier']['name']);

                // Products
                $products = $order->addChild('products');
                foreach ($orderData['products'] as $productData) {
                    $product = $products->addChild('product');
                    $this->addChildWithCData($product, 'reference', $productData['reference']);
                    $this->addChildWithCData($product, 'ean13', $productData['ean13']);
                    $this->addChildWithCData($product, 'supplier_reference', $productData['supplier_reference']);
                    $this->addChildWithCData($product, 'name', $productData['name']);
                    $product->addChild('quantity', $productData['quantity']);
                    $product->addChild('price_tax_excl', $productData['price_tax_excl']);
                    $product->addChild('price_tax_incl', $productData['price_tax_incl']);
                    $product->addChild('total_price_tax_excl', $productData['total_price_tax_excl']);
                    $product->addChild('total_price_tax_incl', $productData['total_price_tax_incl']);
                    $product->addChild('tax_rate', $productData['tax_rate']);
                }
            }

            // Format the XML
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());

            // Save
            $result = $dom->save($filepath);

            return $result !== false;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr XmlExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'XmlExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }

    protected function addChildWithCData(SimpleXMLElement $parent, string $name, string $value): void
    {
        $value = (string)$value;

        // Use CDATA if the value contains special characters
        if ($this->needsCData($value)) {
            $child = $parent->addChild($name);
            $node = dom_import_simplexml($child);
            $no = $node->ownerDocument;
            $node->appendChild($no->createCDATASection($value));
        } else {
            $parent->addChild($name, htmlspecialchars($value, ENT_XML1, 'UTF-8'));
        }
    }

    protected function needsCData(string $value): bool
    {
        return preg_match('/[<>&"\']/', $value) || mb_detect_encoding($value, 'UTF-8', true) !== 'UTF-8';
    }
}
