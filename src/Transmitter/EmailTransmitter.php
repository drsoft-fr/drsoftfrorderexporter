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

namespace DrSoftFr\Module\OrderExporter\Transmitter;

use Configuration;
use Exception;
use InvalidArgumentException;
use Mail;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class EmailTransmitter
{
    public function send(string $filepath, array $options = []): bool
    {
        try {
            $recipient = $options['email_recipient'] ?? Configuration::get('DRSOFT_FR_EMAIL_RECIPIENT');

            if (empty($recipient)) {
                throw new Exception('No email recipients configured.');
            }

            if (!file_exists($filepath)) {
                throw new Exception('The file to be sent does not exist.');
            }

            $shopName = Configuration::get('PS_SHOP_NAME');
            $filename = basename($filepath);

            // Préparer le sujet et le message
            $subject = sprintf('[%s] drSoft.fr export - %s', $shopName, date('d/m/Y H:i'));

            $message = "Hello,\n\n";
            $message .= "Please find attached the export of orders from drSoft.fr..\n\n";
            $message .= "Details:\n";
            $message .= "- File: " . $filename . "\n";
            $message .= "- Export date: " . date('d/m/Y H:i:s') . "\n";
            $message .= "- Size: " . $this->formatBytes(filesize($filepath)) . "\n\n";
            $message .= "Best regards,\n";
            $message .= $shopName;

            // Prepare attachments
            $fileAttachment = [
                'content' => base64_encode(file_get_contents($filepath)),
                'name' => $filename,
                'mime' => $this->getMimeType($filepath),
            ];

            // Send the email via the PrestaShop system
            $sent = Mail::Send(
                (int)Configuration::get('PS_LANG_DEFAULT'),
                'drsoft_fr_order_exporter', // Email template (optional)
                $subject,
                [
                    '{message}' => $message,
                    '{shop_name}' => $shopName,
                    '{filename}' => $filename,
                    '{date}' => date('d/m/Y H:i:s'),
                ],
                $recipient,
                null,
                Configuration::get('PS_SHOP_EMAIL'),
                $shopName,
                $fileAttachment,
                null,
                _PS_MODULE_DIR_ . 'drsoftfrorderexporter/mails/',
                false,
                null,
                null
            );

            if (!$sent) {
                throw new Exception('Email delivery failed.');
            }

            return true;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr EmailTransmitter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'EmailTransmitter',
                    null,
                    true
                );
            }
            throw $e;
        }
    }

    /**
     * Format the size of a file
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes < 0) {
            throw new InvalidArgumentException('Bytes value cannot be negative');
        }

        if ($precision < 0) {
            $precision = 0;
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

        if ($bytes === 0) {
            return '0 B';
        }

        $pow = (int)floor(log($bytes) / log(1024));
        $pow = min($pow, count($units) - 1);

        $result = $bytes / pow(1024, $pow);

        return round($result, $precision) . ' ' . $units[$pow];
    }

    protected function getMimeType(string $filepath): string
    {
        $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

        $mimeTypes = [
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'xml' => 'application/xml',
            'json' => 'application/json',
            'txt' => 'text/plain',
            'pdf' => 'application/pdf',
        ];

        if (isset($mimeTypes[$extension])) {
            return $mimeTypes[$extension];
        }

        // Utiliser finfo si disponible
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $filepath);
            finfo_close($finfo);
            return $mimeType;
        }

        return 'application/octet-stream';
    }

    /**
     * Test d'envoi d'email
     *
     * @param string $recipient
     * @return array ['success' => bool, 'message' => string]
     */
    public function testEmail(string $recipient): array
    {
        try {
            $shopName = Configuration::get('PS_SHOP_NAME');
            $subject = sprintf('[%s] Configuration test drSoft.fr', $shopName);
            $message = "This is a test email to validate the configuration of the drSoft.fr export.";

            $sent = Mail::Send(
                (int)Configuration::get('PS_LANG_DEFAULT'),
                null,
                $subject,
                ['message' => $message],
                $recipient,
                null,
                Configuration::get('PS_SHOP_EMAIL'),
                $shopName
            );

            if (!$sent) {
                throw new Exception('Failed to send test email.');
            }

            return ['success' => true, 'message' => 'Test email sent successfully.'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
