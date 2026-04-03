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
 * XML exporter — hierarchical structure grouped by section.
 *
 * When a profile defines a column selection (options['columns']):
 *   → Only the selected standard fields appear in their respective sections.
 *   → Sections with no selected fields are omitted entirely (no empty tags).
 *   → Fixed-value custom columns (__custom_N) are grouped in <custom_fields>.
 *
 * When no column selection is active:
 *   → All fields are exported (backward-compatible behaviour).
 *   → options['nodes'] is also supported as a legacy alternative to options['columns'].
 *
 * Supported options:
 *  - columns          string[]  Ordered field keys (from profile)
 *  - custom_columns   array     [{label, value}] fixed-value columns
 *  - nodes            string[]  Legacy field filter (overridden by 'columns')
 *  - include_metadata bool      Include <metadata> section (default: true)
 *  - root_element     string    Root tag name (default: 'drsoft_fr_order_exporter')
 */
final class XmlExporter extends AbstractExporter
{
    /**
     * Resolve the ordered list of field keys to export.
     * Priority: options['columns'] (profiles) → options['nodes'] (legacy) → all fields.
     */
    protected function getSelectedNodes(array $options): array
    {
        foreach (['columns', 'nodes'] as $key) {
            if (isset($options[$key]) && is_array($options[$key]) && !empty($options[$key])) {
                return $options[$key];
            }
        }
        return ExportFieldEnum::keys(true);
    }

    protected function shouldExportNode(ExportFieldEnum $node, array $selectedNodes): bool
    {
        if (empty($selectedNodes)) {
            return true;
        }
        return in_array($node->value, $selectedNodes, true);
    }

    /**
     * Return true if at least one field in $fields is in $selectedNodes.
     * Used to decide whether to emit a section element at all.
     *
     * @param ExportFieldEnum[] $fields
     */
    protected function hasSectionFields(array $fields, array $selectedNodes): bool
    {
        if (empty($selectedNodes)) {
            return true;
        }
        foreach ($fields as $node) {
            if (in_array($node->value, $selectedNodes, true)) {
                return true;
            }
        }
        return false;
    }

    // ─────────────────────────────────────────────────────────────────────────

    public function export(
        array  $ordersData,
        string $filepath,
        array  $options = []
    ): bool
    {
        try {
            $rootElement = $options['root_element'] ?? 'drsoft_fr_order_exporter';
            $xml = new SimpleXMLElement(
                '<?xml version="1.0" encoding="UTF-8"?><' . $rootElement . '></' . $rootElement . '>'
            );

            $selectedNodes = $this->getSelectedNodes($options);

            if ($options['include_metadata'] ?? true) {
                $this->addMetadata($xml, $ordersData, $selectedNodes);
            }

            $orders = $xml->addChild('orders');
            foreach ($ordersData as $orderData) {
                $this->addOrder($orders, $orderData, $selectedNodes, $options);
            }

            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());

            return $dom->save($filepath) !== false;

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

    // ─────────────────────────────────────────────────────────────────────────
    // Sections
    // ─────────────────────────────────────────────────────────────────────────

    protected function addMetadata(SimpleXMLElement $xml, array $ordersData, array $selectedNodes): void
    {
        $metadata = $xml->addChild('metadata');

        if ($this->shouldExportNode(ExportFieldEnum::METADATA_EXPORT_DATE, $selectedNodes)) {
            $metadata->addChild(ExportFieldEnum::METADATA_EXPORT_DATE->xmlTag(), date('Y-m-d H:i:s'));
        }
        if ($this->shouldExportNode(ExportFieldEnum::METADATA_ORDERS_COUNT, $selectedNodes)) {
            $metadata->addChild(ExportFieldEnum::METADATA_ORDERS_COUNT->xmlTag(), (string)count($ordersData));
        }
        if ($this->shouldExportNode(ExportFieldEnum::METADATA_SHOP_NAME, $selectedNodes)) {
            $metadata->addChild(ExportFieldEnum::METADATA_SHOP_NAME->xmlTag(), Configuration::get('PS_SHOP_NAME'));
        }
    }

    protected function addOrder(
        SimpleXMLElement $orders,
        array            $orderData,
        array            $selectedNodes,
        array            $options
    ): void
    {
        $order = $orders->addChild('order');

        $this->addOrderInfo($order, $orderData, $selectedNodes);
        $this->addCustomer($order, $orderData, $selectedNodes);
        $this->addDeliveryAddress($order, $orderData, $selectedNodes);
        $this->addInvoiceAddress($order, $orderData, $selectedNodes);
        $this->addCarrier($order, $orderData, $selectedNodes);
        $this->addProducts($order, $orderData, $selectedNodes);
        $this->addCustomFields($order, $options);
    }

    protected function addOrderInfo(SimpleXMLElement $order, array $orderData, array $selectedNodes): void
    {
        $fields = array_merge(
            ExportFieldEnum::byCategory('order'),
            ExportFieldEnum::byCategory('totals'),
            ExportFieldEnum::byCategory('payment')
        );

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $orderInfo = $order->addChild('order_info');
        foreach ($fields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $this->addChildWithCData($orderInfo, $node->xmlTag(), (string)$this->getColumnValue($node, $orderData));
            }
        }
    }

    protected function addCustomer(
        SimpleXMLElement $order,
        array            $orderData,
        array            $selectedNodes
    ): void
    {
        $fields = ExportFieldEnum::byCategory('customer');

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $customer = $order->addChild('customer');
        foreach ($fields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $this->addChildWithCData($customer, $node->xmlTag(), (string)$this->getColumnValue($node, $orderData));
            }
        }
    }

    protected function addDeliveryAddress(
        SimpleXMLElement $order,
        array            $orderData,
        array            $selectedNodes
    ): void
    {
        $fields = ExportFieldEnum::byCategory('delivery');

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $delivery = $order->addChild('address_delivery');
        foreach ($fields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $this->addChildWithCData($delivery, $node->xmlTag(), (string)$this->getColumnValue($node, $orderData));
            }
        }
    }

    protected function addInvoiceAddress(
        SimpleXMLElement $order,
        array            $orderData,
        array            $selectedNodes
    ): void
    {
        $fields = ExportFieldEnum::byCategory('invoice');

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $invoice = $order->addChild('address_invoice');
        foreach ($fields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $this->addChildWithCData($invoice, $node->xmlTag(), (string)$this->getColumnValue($node, $orderData));
            }
        }
    }

    protected function addCarrier(
        SimpleXMLElement $order,
        array            $orderData,
        array            $selectedNodes
    ): void
    {
        $fields = ExportFieldEnum::byCategory('carrier');

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $carrier = $order->addChild('carrier');
        foreach ($fields as $node) {
            if ($this->shouldExportNode($node, $selectedNodes)) {
                $this->addChildWithCData($carrier, $node->xmlTag(), (string)$this->getColumnValue($node, $orderData));
            }
        }
    }

    protected function addProducts(
        SimpleXMLElement $order,
        array            $orderData,
        array            $selectedNodes
    ): void
    {
        $fields = ExportFieldEnum::byCategory('product');

        if (!$this->hasSectionFields($fields, $selectedNodes)) {
            return;
        }

        $products = $order->addChild('products');
        foreach ($orderData['products'] as $productData) {
            $product = $products->addChild('product');
            foreach ($fields as $node) {
                if ($this->shouldExportNode($node, $selectedNodes)) {
                    $this->addChildWithCData(
                        $product,
                        $node->xmlTag(),
                        (string)$this->getColumnValue($node, $orderData, $productData)
                    );
                }
            }
        }
    }

    /**
     * Add fixed-value custom columns from the profile as <custom_fields> children.
     * Custom column labels are sanitised into valid XML tag names.
     */
    protected function addCustomFields(
        SimpleXMLElement $order,
        array            $options
    ): void
    {
        $customColumns = $options['custom_columns'] ?? [];
        $selectedColumns = $options['columns'] ?? [];

        $toEmit = [];
        foreach ($selectedColumns as $key) {
            if (str_starts_with($key, '__custom_')) {
                $idx = (int)substr($key, 9);
                if (isset($customColumns[$idx])) {
                    $toEmit[] = $customColumns[$idx];
                }
            }
        }

        if (empty($toEmit)) {
            return;
        }

        $customNode = $order->addChild('custom_fields');
        foreach ($toEmit as $col) {
            // Convert label to a safe XML tag: spaces/special chars → underscore, lowercase
            $tag = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($col['label']));
            $tag = ltrim($tag, '0123456789-') ?: 'custom_field';
            $this->addChildWithCData($customNode, strtolower($tag), $col['value']);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // XML helpers
    // ─────────────────────────────────────────────────────────────────────────

    protected function addChildWithCData(
        SimpleXMLElement $parent,
        string           $name,
        string           $value
    ): void
    {
        $value = (string)$value;

        if ($this->needsCData($value)) {
            $child = $parent->addChild($name);
            $node = dom_import_simplexml($child);
            $node->appendChild($node->ownerDocument->createCDATASection($value));
        } else {
            $parent->addChild($name, htmlspecialchars($value, ENT_XML1, 'UTF-8'));
        }
    }

    protected function needsCData(string $value): bool
    {
        return preg_match('/[<>&"\']/', $value) || mb_detect_encoding($value, 'UTF-8', true) !== 'UTF-8';
    }
}
