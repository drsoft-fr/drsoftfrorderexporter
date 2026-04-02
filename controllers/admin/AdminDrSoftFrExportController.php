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

use DrSoftFr\Module\OrderExporter\Enum\ExportStatusEnum;
use DrSoftFr\Module\OrderExporter\Service\ExportService;
use DrSoftFr\Module\OrderExporter\Transmitter\EmailTransmitter;
use DrSoftFr\Module\OrderExporter\Transmitter\FtpTransmitter;
use DrSoftFr\Module\OrderExporter\Transmitter\WebhookTransmitter;

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminDrSoftFrExportController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'order';
        $this->className = 'Order';
        $this->lang = false;
        $this->context = Context::getContext();
        $this->module = Module::getInstanceByName('drsoftfrorderexporter');

        parent::__construct();
    }

    /**
     * @throws PrestaShopException
     */
    public function displayAjax(): void
    {
        $action = 'ajax' . ucfirst(Tools::getValue('action', '')) . 'Action';

        if (method_exists($this, $action)) {
            call_user_func([$this, $action]);

            exit;
        }

        $this->ajaxRender(json_encode([
            'success' => false,
            'message' => $this->module->trans('Action not recognized.')
        ]));

        exit;
    }

    private function ajaxExportOrderAction(): void
    {
        try {
            $orderId = (int)Tools::getValue('id_order');
            $format = Tools::getValue('format', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_FORMAT'));
            $method = Tools::getValue('method', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_METHOD'));

            if (!$orderId) {
                throw new Exception($this->module->trans('Order ID missing.'));
            }

            // Verify that the order exists
            $order = new Order($orderId);
            if (!Validate::isLoadedObject($order)) {
                throw new Exception($this->module->trans('Order not found.'));
            }

            // Check if already exported
            if (Configuration::get('DRSOFT_FR_PREVENT_DUPLICATE_EXPORT')) {
                $status = DrSoftFrOrderStatus::getOrderExportStatus($orderId);
                if ($status && $status['export_status'] === ExportStatusEnum::SENT->value) {
                    $confirmReexport = (bool)Tools::getValue('confirm_reexport', false);
                    if (!$confirmReexport) {
                        $this->ajaxRender(json_encode([
                            'success' => false,
                            'needs_confirmation' => true,
                            'message' => sprintf(
                                $this->module->trans('This order has already been exported on %s. Confirm re-export?', [
                                    '%s' => date('d/m/Y H:i', strtotime($status['last_export_date']))
                                ]),
                                date('d/m/Y H:i', strtotime($status['last_export_date']))
                            )
                        ]));
                    }
                }
            }

            // Export order
            $exportService = new ExportService();
            $result = $exportService->exportOrders([$orderId], $format, $method);

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            // Generate download URL for download method
            $downloadUrl = null;
            if ($method === 'download' && !empty($result['file_path'])) {
                $filename = basename($result['file_path']);
                $downloadUrl = $this->context->link->getAdminLink('AdminDrSoftFrExport', true) .
                    '&ajax=1&action=downloadFile&file=' . urlencode($filename) .
                    '&token=' . Tools::getAdminTokenLite('AdminDrSoftFrExport');
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $this->module->trans('Order successfully exported.'),
                'file_path' => $result['file_path'] ?? null,
                'download_url' => $downloadUrl,
            ]));

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    private function ajaxExportMultipleOrdersAction(): void
    {
        try {
            $orderIds = Tools::getValue('order_ids');
            $format = Tools::getValue('format', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_FORMAT'));
            $method = Tools::getValue('method', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_METHOD'));

            if (empty($orderIds)) {
                throw new Exception($this->module->trans('No orders selected.'));
            }

            // Convert to table if necessary
            if (!is_array($orderIds)) {
                $orderIds = explode(',', $orderIds);
            }

            $orderIds = array_map('intval', $orderIds);

            // Filter orders that have already been exported if necessary
            if (Configuration::get('DRSOFT_FR_PREVENT_DUPLICATE_EXPORT')) {
                $alreadyExported = [];
                foreach ($orderIds as $key => $orderId) {
                    $status = DrSoftFrOrderStatus::getOrderExportStatus($orderId);
                    if ($status && $status['export_status'] === ExportStatusEnum::SENT->value) {
                        $alreadyExported[] = $orderId;
                        unset($orderIds[$key]);
                    }
                }

                if (!empty($alreadyExported) && empty($orderIds)) {
                    throw new Exception(
                        $this->module->trans('All selected orders have already been exported.')
                    );
                }
            }

            if (empty($orderIds)) {
                throw new Exception($this->module->trans('No orders to export.'));
            }

            // Export orders
            $exportService = new ExportService();
            $result = $exportService->exportOrders($orderIds, $format, $method);

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            $message = $this->module->trans('%d order(s) successfully exported.', [
                '%d' => count($orderIds)
            ]);

            // Generate download URL for download method
            $downloadUrl = null;
            if ($method === 'download' && !empty($result['file_path'])) {
                $filename = basename($result['file_path']);
                $downloadUrl = $this->context->link->getAdminLink('AdminDrSoftFrExport', true) .
                    '&ajax=1&action=downloadFile&file=' . urlencode($filename) .
                    '&token=' . Tools::getAdminTokenLite('AdminDrSoftFrExport');
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $message,
                'file_path' => $result['file_path'] ?? null,
                'download_url' => $downloadUrl,
                'exported_count' => count($orderIds),
            ]));

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    private function ajaxResetExportStatusAction(): void
    {
        try {
            $orderId = (int)Tools::getValue('id_order');

            if (!$orderId) {
                throw new Exception($this->module->trans('Order ID missing.'));
            }

            $result = DrSoftFrOrderStatus::resetExportStatus($orderId);

            if (!$result) {
                throw new Exception($this->module->trans('Status reset failed.'));
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $this->module->trans('Export status reset.')
            ]));

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    private function ajaxDownloadFileAction(): void
    {
        try {
            $filename = Tools::getValue('file');

            if (empty($filename)) {
                throw new Exception($this->module->trans('Filename missing.'));
            }

            // Security: only allow alphanumeric, underscore, hyphen, and dot
            if (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $filename)) {
                throw new Exception($this->module->trans('Invalid filename.'));
            }

            $exportService = new ExportService();
            $filePath = _PS_MODULE_DIR_ . 'drsoftfrorderexporter/exports/' . $filename;

            if (!file_exists($filePath)) {
                throw new Exception($this->module->trans('File not found.'));
            }

            // Use ExportService to download the file
            $exportService->downloadFile($filePath);
            exit; // downloadFile() already exits, but make it explicit

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    protected function ajaxTestConnectionAction(): void
    {
        try {
            $method = Tools::getValue('method');

            if (!$method) {
                throw new Exception($this->module->trans('Method not specified.'));
            }

            switch ($method) {
                case 'ftp':
                    $transmitter = new FtpTransmitter();
                    $config = [
                        'host' => Tools::getValue('ftp_host'),
                        'port' => Tools::getValue('ftp_port'),
                        'user' => Tools::getValue('ftp_user'),
                        'pass' => Tools::getValue('ftp_pass'),
                        'ssl' => (bool)Tools::getValue('ftp_ssl'),
                    ];
                    $result = $transmitter->testConnection($config);
                    break;

                case 'email':
                    $transmitter = new EmailTransmitter();
                    $email = Tools::getValue('email_recipient');
                    $result = $transmitter->testEmail($email);
                    break;

                case 'webhook':
                    $transmitter = new WebhookTransmitter();
                    $config = [
                        'url' => Tools::getValue('webhook_url'),
                        'method' => Tools::getValue('webhook_method', 'POST'),
                        'auth_type' => Tools::getValue('webhook_auth_type'),
                        'auth_value' => Tools::getValue('webhook_auth_value'),
                    ];
                    $result = $transmitter->testWebhook($config);
                    break;

                default:
                    throw new Exception($this->module->trans('Test method not supported.'));
            }

            $this->ajaxRender(json_encode($result));
        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }
}
