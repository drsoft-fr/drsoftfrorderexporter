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
use Context;
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class JsonExporter
{
    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            // Formatting options
            $prettyPrint = !isset($options['pretty_print']) || $options['pretty_print'];

            // Prepare the JSON structure
            $data = [
                'metadata' => [
                    'export_date' => date('Y-m-d H:i:s'),
                    'orders_count' => count($ordersData),
                    'shop_name' => Configuration::get('PS_SHOP_NAME'),
                    'shop_url' => Context::getContext()->shop->getBaseURL(true),
                    'format_version' => '1.0',
                ],
                'orders' => $ordersData,
            ];

            // Encode to JSON
            $jsonOptions = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
            if ($prettyPrint) {
                $jsonOptions |= JSON_PRETTY_PRINT;
            }

            $json = json_encode($data, $jsonOptions);

            if ($json === false) {
                throw new Exception('Error during JSON encoding: ' . json_last_error_msg());
            }

            // Save
            $result = file_put_contents($filepath, $json);

            return $result !== false;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr JsonExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'JsonExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }
}
