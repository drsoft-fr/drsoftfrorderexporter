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
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class WebhookTransmitter
{
    public function send(
        string $filepath,
        array  $options = []
    ): bool
    {
        try {
            $url = $options['webhook_url'] ?? Configuration::get('DRSOFT_FR_WEBHOOK_URL');
            $method = $options['webhook_method'] ?? Configuration::get('DRSOFT_FR_WEBHOOK_METHOD') ?? 'POST';
            $headers = $options['webhook_headers'] ?? $this->parseHeaders(Configuration::get('DRSOFT_FR_WEBHOOK_HEADERS'));
            $auth_type = $options['webhook_auth_type'] ?? Configuration::get('DRSOFT_FR_WEBHOOK_AUTH_TYPE');
            $auth_value = $options['webhook_auth_value'] ?? Configuration::get('DRSOFT_FR_WEBHOOK_AUTH_VALUE');
            $send_as = $options['webhook_send_as'] ?? Configuration::get('DRSOFT_FR_WEBHOOK_SEND_AS') ?? 'file';

            if (empty($url)) {
                throw new Exception('Webhook URL not configured.');
            }

            if (!file_exists($filepath)) {
                throw new Exception('The file to be sent does not exist.');
            }

            // Prepare the headers
            $requestHeaders = $this->prepareHeaders($headers, $auth_type, $auth_value, $filepath);

            // Prepare the body
            $body = $this->prepareBody($filepath, $send_as);

            // Submit the request
            $response = $this->sendRequest($url, $method, $requestHeaders, $body);

            // Check the answer
            if ($response['http_code'] < 200 || $response['http_code'] >= 300) {
                throw new Exception(
                    sprintf(
                        'The webhook returned an error (Code: %d). Response: %s',
                        $response['http_code'],
                        substr($response['body'], 0, 200)
                    )
                );
            }

            return true;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr WebhookTransmitter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'WebhookTransmitter',
                    null,
                    true
                );
            }
            throw $e;
        }
    }

    /**
     * Parse headers from a string configuration
     */
    protected function parseHeaders(string|bool $headersString): array
    {
        if (empty($headersString)) {
            return [];
        }

        // Expected format: "Header1: Value1\nHeader2: Value2"
        $headers = [];
        $lines = explode("\n", $headersString);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[trim($parts[0])] = trim($parts[1]);
            }
        }

        return $headers;
    }

    protected function prepareHeaders(
        array            $customHeaders,
        string|bool|null $authType,
        string|bool|null $authValue,
        string           $filepath
    ): array
    {
        $headers = [
            'User-Agent' => 'PrestaShop drSoft.fr Connector',
        ];

        // Add custom headers
        if (!empty($customHeaders) && is_array($customHeaders)) {
            $headers = array_merge($headers, $customHeaders);
        }

        // Add authentication
        if (!empty($authType) && !empty($authValue)) {
            switch ($authType) {
                case 'bearer':
                    $headers['Authorization'] = 'Bearer ' . $authValue;
                    break;
                case 'basic':
                    $headers['Authorization'] = 'Basic ' . base64_encode($authValue);
                    break;
                case 'api_key':
                    $headers['X-API-Key'] = $authValue;
                    break;
                case 'custom':
                    // The custom header must be in the format "Header-Name: value."
                    $parts = explode(':', $authValue, 2);
                    if (count($parts) === 2) {
                        $headers[trim($parts[0])] = trim($parts[1]);
                    }
                    break;
            }
        }

        return $headers;
    }

    protected function prepareBody(
        string $filepath,
        string $sendAs
    ): string|array|bool
    {
        $fileContent = file_get_contents($filepath);
        $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

        switch ($sendAs) {
            case 'raw':
                // Send the raw content of the file
                return $fileContent;

            case 'json':
                // Send data in a JSON wrapper
                return json_encode([
                    'filename' => basename($filepath),
                    'content' => base64_encode($fileContent),
                    'mimetype' => $this->getMimeType($filepath),
                    'size' => filesize($filepath),
                    'timestamp' => time(),
                ]);

            case 'base64':
                // Send only content encoded in base64
                return base64_encode($fileContent);

            case 'multipart':
                // Prepare for multipart/form-data
                return [
                    'file' => new \CURLFile($filepath, $this->getMimeType($filepath), basename($filepath))
                ];

            case 'file':
            default:
                // Send the file as is
                return $fileContent;
        }
    }

    protected function sendRequest(
        string $url,
        string $method,
        array  $headers,
        mixed  $body
    ): array
    {
        if (!\function_exists('curl_init')) {
            throw new Exception('cURL extension is not available on this server. Webhook transmission requires cURL.');
        }

        $ch = \curl_init($url);

        if ($ch === false) {
            throw new Exception('Failed to initialize cURL session.');
        }

        // Basic configuration
        \curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        \curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        \curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        \curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        \curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        \curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        \curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        // HTTP method
        \curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));

        // Headers
        $curlHeaders = [];
        foreach ($headers as $key => $value) {
            $curlHeaders[] = "$key: $value";
        }
        \curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);

        // Body
        if (!empty($body)) {
            \curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        // Execution
        $response = \curl_exec($ch);
        $httpCode = (int)\curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = \curl_error($ch);

        \curl_close($ch);

        if ($error) {
            throw new Exception('cURL error: ' . $error);
        }

        return [
            'http_code' => $httpCode,
            'body' => $response !== false ? $response : '',
        ];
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

        // Use finfo if available
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $filepath);
            finfo_close($finfo);
            return $mimeType;
        }

        return 'application/octet-stream';
    }

    public function testWebhook(array $config): array
    {
        try {
            $url = $config['url'];
            $method = $config['method'] ?? 'POST';
            $headers = $config['headers'] ?? [];
            $authType = $config['auth_type'] ?? null;
            $authValue = $config['auth_value'] ?? null;

            if (empty($url)) {
                throw new Exception('Required webhook URL.');
            }

            // Prepare the headers
            $requestHeaders = $this->prepareHeaders($headers, $authType, $authValue, '');

            // Send a test payload
            $testPayload = json_encode([
                'test' => true,
                'message' => 'drSoft.fr Connector connection test',
                'timestamp' => time(),
                'shop' => Configuration::get('PS_SHOP_NAME'),
            ]);

            $response = $this->sendRequest($url, $method, $requestHeaders, $testPayload);

            if ($response['http_code'] < 200 || $response['http_code'] >= 300) {
                throw new Exception(
                    sprintf(
                        'The webhook returned an error (Code: %d)',
                        $response['http_code']
                    )
                );
            }

            return [
                'success' => true,
                'message' => sprintf(
                    'Webhook successfully tested (HTTP code: %d)',
                    $response['http_code']
                )
            ];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
