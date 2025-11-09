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

namespace DrSoftFr\Module\OrderExporter\Service;

use Configuration;
use DrSoftFrOrderExport;
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ExportService
{
    protected $exportDir;

    public function __construct()
    {
        $this->exportDir = _PS_MODULE_DIR_ . 'drsoftfrorderexporter/exports/';

        // Create the export folder if it does not exist
        if (!\file_exists($this->exportDir)) {
            mkdir($this->exportDir, 0755, true);
        }

        // Create the .htaccess file to secure the folder
        $htaccessFile = $this->exportDir . '.htaccess';
        if (!\file_exists($htaccessFile)) {
            file_put_contents($htaccessFile, "deny from all\n");
        }
    }

    /**
     * Exports data in the specified format
     *
     * @param array $ordersData
     * @param string $format
     * @param array $options
     *
     * @return string|false Path of the generated file
     */
    public function export(array $ordersData, string $format = 'csv', array $options = []): bool|string
    {
        try {
            $exporter = $this->getExporter($format);

            if (!$exporter) {
                throw new Exception('Unsupported export format: ' . $format);
            }

            // File name generation
            $filename = $this->generateFilename($format, count($ordersData));
            $filepath = $this->exportDir . $filename;

            // Data export
            $result = $exporter->export($ordersData, $filepath, $options);

            if (!$result) {
                throw new Exception('Error during data export.');
            }

            return $filepath;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr Order ExportService Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'ExportService',
                    null,
                    true
                );
            }
            return false;
        }
    }

    protected function getExporter(string $format): mixed
    {
        $exporterClass = ucfirst($format) . 'Exporter';

        $exporterClass = 'DrSoftFr\Module\OrderExporter\Exporter\\' . $exporterClass;

        if (!\class_exists($exporterClass)) {
            return false;
        }

        return new $exporterClass();
    }

    protected function generateFilename(string $format, int $ordersCount = 0): string
    {
        $extensions = [
            'csv' => 'csv',
            'excel' => 'xlsx',
            'xml' => 'xml',
            'json' => 'json',
            'template' => 'txt',
        ];

        $extension = isset($extensions[$format]) ? $extensions[$format] : 'txt';

        $filename = sprintf(
            'drsoft_fr_export_%s_%s_%d_orders.%s',
            date('Y-m-d'),
            date('His'),
            $ordersCount,
            $extension
        );

        return $filename;
    }

    public function cleanOldExports(int $days = 7): int
    {
        $count = 0;
        $expiryTime = time() - ($days * 24 * 60 * 60);

        if ($handle = opendir($this->exportDir)) {
            while (false !== ($file = readdir($handle))) {
                if ($file === '.' || $file === '..' || $file === '.htaccess') {
                    continue;
                }

                $filepath = $this->exportDir . $file;

                if (\is_file($filepath) && filemtime($filepath) < $expiryTime) {
                    if (\unlink($filepath)) {
                        $count++;
                    }
                }
            }
            closedir($handle);
        }

        return $count;
    }

    public function downloadFile(string $filepath): void
    {
        if (!\file_exists($filepath)) {
            throw new Exception('The file does not exist..');
        }

        $filename = basename($filepath);
        $mimeTypes = [
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xml' => 'application/xml',
            'json' => 'application/json',
        ];

        $extension = pathinfo($filepath, PATHINFO_EXTENSION);
        $mimeType = isset($mimeTypes[$extension]) ? $mimeTypes[$extension] : 'application/octet-stream';

        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Pragma: public');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Expires: 0');

        readfile($filepath);
        exit;
    }

    /**
     * Exports one or more orders (wrapper to DrSoftFrOrderExport)
     *
     * @param array $orderIds
     * @param string $format
     * @param string $method
     * @param array $options
     *
     * @return array
     */
    public function exportOrders(array $orderIds, string $format = 'csv', string $method = 'download', array $options = []): array
    {
        return DrSoftFrOrderExport::exportOrders($orderIds, $format, $method, $options);
    }
}
