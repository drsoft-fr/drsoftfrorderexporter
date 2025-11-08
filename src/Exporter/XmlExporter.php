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
use DOMDocument;
use DrSoftFr\Module\OrderExporter\Enum\ExportFieldEnum;
use Exception;
use PrestaShopLogger;
use SimpleXMLElement;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * XML Exporter for order data
 * Exports orders to XML format with customizable nodes
 */
final class XmlExporter
{
    /**
     * Get available nodes mapping [key => label]
     *
     * @return array<string, string>
     */
    protected function getAvailableNodes(): array
    {
        return ExportFieldEnum::toArray(true); // true = include metadata (XML)
    }

    /**
     * Get node value from order data using ExportFieldEnum
     *
     * @param ExportFieldEnum|string $node Node enum or string key
     * @param array $orderData Order data array
     * @param array|null $product Product data array (optional, for product nodes)
     *
     * @return string|int|float Node value
     */
    protected function getNodeValue(
        ExportFieldEnum|string $node,
        array $orderData,
        ?array $product = null
    ): string|int|float {
        // Convert string to enum if needed
        if (is_string($node)) {
            $node = ExportFieldEnum::tryFrom($node);
            if (!$node) {
                return '';
            }
        }

        return match ($node) {
            // Metadata nodes
            ExportFieldEnum::METADATA_EXPORT_DATE => date('Y-m-d H:i:s'),
            ExportFieldEnum::METADATA_ORDERS_COUNT => 0, // This will be set separately
            ExportFieldEnum::METADATA_SHOP_NAME => Configuration::get('PS_SHOP_NAME'),

            // Order nodes
            ExportFieldEnum::ORDER_ID => $orderData['order']['id'],
            ExportFieldEnum::ORDER_REFERENCE => $orderData['order']['reference'],
            ExportFieldEnum::ORDER_DATE => $orderData['order']['date_add'],
            ExportFieldEnum::ORDER_STATE => $orderData['order_state']['name'],
            ExportFieldEnum::ORDER_NOTE => $orderData['order']['note'],
            ExportFieldEnum::TOTAL_PAID_TAX_EXCL => $orderData['order']['total_paid_tax_excl'],
            ExportFieldEnum::TOTAL_PAID_TAX_INCL => $orderData['order']['total_paid_tax_incl'],
            ExportFieldEnum::TOTAL_SHIPPING_TAX_EXCL => $orderData['order']['total_shipping_tax_excl'],
            ExportFieldEnum::TOTAL_SHIPPING_TAX_INCL => $orderData['order']['total_shipping_tax_incl'],
            ExportFieldEnum::TOTAL_DISCOUNTS => $orderData['order']['total_discounts'],
            ExportFieldEnum::PAYMENT_METHOD => $orderData['order']['payment'],

            // Customer nodes
            ExportFieldEnum::CUSTOMER_EMAIL => $orderData['customer']['email'],
            ExportFieldEnum::CUSTOMER_FIRSTNAME => $orderData['customer']['firstname'],
            ExportFieldEnum::CUSTOMER_LASTNAME => $orderData['customer']['lastname'],
            ExportFieldEnum::CUSTOMER_COMPANY => $orderData['customer']['company'],

            // Delivery address nodes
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

            // Invoice address nodes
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

            // Carrier nodes
            ExportFieldEnum::CARRIER_NAME => $orderData['carrier']['name'],

            // Product nodes (require $product to be set)
            ExportFieldEnum::PRODUCT_REFERENCE => $product['reference'] ?? '',
            ExportFieldEnum::PRODUCT_EAN13 => $product['ean13'] ?? '',
            ExportFieldEnum::PRODUCT_SUPPLIER_REFERENCE => $product['supplier_reference'] ?? '',
            ExportFieldEnum::PRODUCT_NAME => $product['name'] ?? '',
            ExportFieldEnum::PRODUCT_QUANTITY => $product['quantity'] ?? 0,
            ExportFieldEnum::PRODUCT_PRICE_TAX_EXCL => $product['price_tax_excl'] ?? 0,
            ExportFieldEnum::PRODUCT_PRICE_TAX_INCL => $product['price_tax_incl'] ?? 0,
            ExportFieldEnum::PRODUCT_TOTAL_TAX_EXCL => $product['total_price_tax_excl'] ?? 0,
            ExportFieldEnum::PRODUCT_TOTAL_TAX_INCL => $product['total_price_tax_incl'] ?? 0,
            ExportFieldEnum::PRODUCT_TAX_RATE => $product['tax_rate'] ?? 0,
        };
    }

    /**
     * Export orders data to XML file
     *
     * Options:
     * - 'nodes': array of node keys to export (e.g., ['order_id', 'customer_email'])
     *            If not set, all nodes are exported
     * - 'include_metadata': bool - Include metadata section (default: true)
     * - 'root_element': string - Root element name (default: 'drsoft_fr_order_exporter')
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
            // Root element
            $rootElement = $options['root_element'] ?? 'drsoft_fr_order_exporter';
            $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><' . $rootElement . '></' . $rootElement . '>');

            // Determine which nodes to export
            $selectedNodes = $this->getSelectedNodes($options);

            // Metadata (if enabled)
            $includeMetadata = $options['include_metadata'] ?? true;
            if ($includeMetadata) {
                $this->addMetadata($xml, $ordersData, $selectedNodes);
            }

            // Orders
            $orders = $xml->addChild('orders');

            foreach ($ordersData as $orderData) {
                $this->addOrder($orders, $orderData, $selectedNodes);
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

    /**
     * Get selected nodes based on options
     *
     * @param array $options Export options
     *
     * @return array<string, string> Selected nodes [category => nodes[]]
     */
    protected function getSelectedNodes(array $options): array
    {
        // If specific nodes are requested
        if (isset($options['nodes']) && is_array($options['nodes']) && !empty($options['nodes'])) {
            return $options['nodes'];
        }

        // Default: all nodes (including metadata for XML)
        return ExportFieldEnum::keys(true);
    }

    /**
     * Check if a node should be exported
     *
     * @param ExportFieldEnum $node Node to check
     * @param array $selectedNodes Selected nodes list
     *
     * @return bool True if node should be exported
     */
    protected function shouldExportNode(ExportFieldEnum $node, array $selectedNodes): bool
    {
        // If no selection, export all
        if (empty($selectedNodes)) {
            return true;
        }

        // Check if node is in selected list
        return in_array($node->value, $selectedNodes, true);
    }

    /**
     * Add metadata section to XML
     *
     * @param SimpleXMLElement $xml Root XML element
     * @param array $ordersData Orders data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addMetadata(SimpleXMLElement $xml, array $ordersData, array $selectedNodes): void
    {
        $metadata = $xml->addChild('metadata');

        // Export date
        if ($this->shouldExportNode(ExportFieldEnum::METADATA_EXPORT_DATE, $selectedNodes)) {
            $metadata->addChild(
                ExportFieldEnum::METADATA_EXPORT_DATE->xmlTag(),
                date('Y-m-d H:i:s')
            );
        }

        // Orders count
        if ($this->shouldExportNode(ExportFieldEnum::METADATA_ORDERS_COUNT, $selectedNodes)) {
            $metadata->addChild(
                ExportFieldEnum::METADATA_ORDERS_COUNT->xmlTag(),
                (string)count($ordersData)
            );
        }

        // Shop name
        if ($this->shouldExportNode(ExportFieldEnum::METADATA_SHOP_NAME, $selectedNodes)) {
            $metadata->addChild(
                ExportFieldEnum::METADATA_SHOP_NAME->xmlTag(),
                Configuration::get('PS_SHOP_NAME')
            );
        }
    }

    /**
     * Add order to XML
     *
     * @param SimpleXMLElement $orders Orders element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addOrder(SimpleXMLElement $orders, array $orderData, array $selectedNodes): void
    {
        $order = $orders->addChild('order');

        // Order information
        $this->addOrderInfo($order, $orderData, $selectedNodes);

        // Customer
        $this->addCustomer($order, $orderData, $selectedNodes);

        // Delivery address
        $this->addDeliveryAddress($order, $orderData, $selectedNodes);

        // Billing address
        $this->addInvoiceAddress($order, $orderData, $selectedNodes);

        // Carrier
        $this->addCarrier($order, $orderData, $selectedNodes);

        // Products
        $this->addProducts($order, $orderData, $selectedNodes);
    }

    /**
     * Add order information section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addOrderInfo(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $orderInfo = $order->addChild('order_info');

        // Add order fields and totals fields
        $orderFields = array_merge(
            ExportFieldEnum::byCategory('order'),
            ExportFieldEnum::byCategory('totals')
        );

        foreach ($orderFields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($orderInfo, $node->xmlTag(), (string)$value);
            }
        }

        // Add payment method
        foreach (ExportFieldEnum::byCategory('payment') as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($orderInfo, $node->xmlTag(), (string)$value);
            }
        }
    }

    /**
     * Add customer section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addCustomer(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $customer = $order->addChild('customer');

        foreach (ExportFieldEnum::byCategory('customer') as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($customer, $node->xmlTag(), (string)$value);
            }
        }
    }

    /**
     * Add delivery address section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addDeliveryAddress(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $delivery = $order->addChild('address_delivery');

        foreach (ExportFieldEnum::byCategory('delivery') as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($delivery, $node->xmlTag(), (string)$value);
            }
        }
    }

    /**
     * Add invoice address section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addInvoiceAddress(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $invoice = $order->addChild('address_invoice');

        foreach (ExportFieldEnum::byCategory('invoice') as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($invoice, $node->xmlTag(), (string)$value);
            }
        }
    }

    /**
     * Add carrier section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addCarrier(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $carrier = $order->addChild('carrier');

        foreach (ExportFieldEnum::byCategory('carrier') as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $value = $this->getNodeValue($node, $orderData);
                $this->addChildWithCData($carrier, $node->xmlTag(), (string)$value);
            }
        }
    }

    /**
     * Add products section
     *
     * @param SimpleXMLElement $order Order element
     * @param array $orderData Order data
     * @param array $selectedNodes Selected nodes list
     *
     * @return void
     */
    protected function addProducts(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $products = $order->addChild('products');

        foreach ($orderData['products'] as $productData) {
            $product = $products->addChild('product');

            foreach (ExportFieldEnum::byCategory('product') as $node) {
                if ($this->shouldExportNode($node, $selectedNodes)) {
                    $value = $this->getNodeValue($node, $orderData, $productData);
                    $this->addChildWithCData($product, $node->xmlTag(), (string)$value);
                }
            }
        }
    }

    /**
     * Add child element with CDATA if needed
     *
     * @param SimpleXMLElement $parent Parent element
     * @param string $name Child element name
     * @param string $value Child element value
     *
     * @return void
     */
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

    /**
     * Check if value needs CDATA wrapping
     *
     * @param string $value Value to check
     *
     * @return bool True if CDATA is needed
     */
    protected function needsCData(string $value): bool
    {
        return preg_match('/[<>&"\']/', $value) || mb_detect_encoding($value, 'UTF-8', true) !== 'UTF-8';
    }
}
