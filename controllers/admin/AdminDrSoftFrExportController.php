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

    // -------------------------------------------------------------------------
    // Export actions
    // -------------------------------------------------------------------------

    private function ajaxExportOrderAction(): void
    {
        try {
            $orderId = (int)Tools::getValue('id_order');
            $format = Tools::getValue('format', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_FORMAT'));
            $method = Tools::getValue('method', Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_METHOD'));
            $profileId = (int)Tools::getValue('profile_id', 0);

            if (!$orderId) {
                throw new Exception($this->module->trans('Order ID missing.'));
            }

            $order = new Order($orderId);
            if (!Validate::isLoadedObject($order)) {
                throw new Exception($this->module->trans('Order not found.'));
            }

            // Duplicate export check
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

                        return;
                    }
                }
            }

            $options = $this->resolveProfileOptions($profileId, $format, $method);

            $exportService = new ExportService();
            $result = $exportService->exportOrders([$orderId], $options['format'], $options['method'], $options['export_options']);

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            $downloadUrl = null;
            if ($options['method'] === 'download' && !empty($result['file_path'])) {
                $filename = basename($result['file_path']);
                $downloadUrl = $this->context->link->getAdminLink('AdminDrSoftFrExport', true)
                    . '&ajax=1&action=downloadFile&file=' . urlencode($filename)
                    . '&token=' . Tools::getAdminTokenLite('AdminDrSoftFrExport');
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
            $profileId = (int)Tools::getValue('profile_id', 0);

            if (empty($orderIds)) {
                throw new Exception($this->module->trans('No orders selected.'));
            }

            if (!is_array($orderIds)) {
                $orderIds = explode(',', $orderIds);
            }
            $orderIds = array_map('intval', $orderIds);

            // Filter already-exported orders if needed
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
                    throw new Exception($this->module->trans('All selected orders have already been exported.'));
                }
            }

            if (empty($orderIds)) {
                throw new Exception($this->module->trans('No orders to export.'));
            }

            $options = $this->resolveProfileOptions($profileId, $format, $method);

            $exportService = new ExportService();
            $result = $exportService->exportOrders($orderIds, $options['format'], $options['method'], $options['export_options']);

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            $downloadUrl = null;
            if ($options['method'] === 'download' && !empty($result['file_path'])) {
                $filename = basename($result['file_path']);
                $downloadUrl = $this->context->link->getAdminLink('AdminDrSoftFrExport', true)
                    . '&ajax=1&action=downloadFile&file=' . urlencode($filename)
                    . '&token=' . Tools::getAdminTokenLite('AdminDrSoftFrExport');
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $this->module->trans('%d order(s) successfully exported.', ['%d' => count($orderIds)]),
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

            if (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $filename)) {
                throw new Exception($this->module->trans('Invalid filename.'));
            }

            $exportService = new ExportService();
            $filePath = _PS_MODULE_DIR_ . 'drsoftfrorderexporter/exports/' . $filename;

            if (!file_exists($filePath)) {
                throw new Exception($this->module->trans('File not found.'));
            }

            $exportService->downloadFile($filePath);
            exit;

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    protected function ajaxCleanExportsAction(): void
    {
        try {
            $days = (int)Configuration::get('DRSOFT_FR_EXPORT_RETENTION_DAYS') ?: 7;
            $exportService = new ExportService();
            $count = $exportService->cleanOldExports($days);

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => sprintf('%d file(s) deleted (files older than %d days).', $count, $days),
                'count' => $count,
            ]));
        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage(),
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
                        // Password field is never pre-filled by the browser — fall back to stored value
                        'pass' => Tools::getValue('ftp_pass') ?: Configuration::get('DRSOFT_FR_FTP_PASS'),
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

    // -------------------------------------------------------------------------
    // Profile CRUD actions
    // -------------------------------------------------------------------------

    protected function ajaxGetProfilesAction(): void
    {
        $profiles = DrSoftFrExportProfile::getAll();

        $this->ajaxRender(json_encode([
            'success' => true,
            'profiles' => $profiles,
        ]));
    }

    protected function ajaxSaveProfileAction(): void
    {
        try {
            $id = (int)Tools::getValue('id_export_profile', 0);
            $name = Tools::getValue('name', '');
            $format = Tools::getValue('export_format', 'csv');
            $method = Tools::getValue('export_method', 'download');
            $columns = Tools::getValue('columns', '[]');
            $columnLabels = Tools::getValue('column_labels', null);
            $options = Tools::getValue('options', null);
            $isDefault = (bool)Tools::getValue('is_default', false);

            if (empty(trim($name))) {
                throw new Exception($this->module->trans('Profile name is required.'));
            }

            // Validate columns JSON
            $columnsArray = json_decode($columns, true);
            if (!is_array($columnsArray) || empty($columnsArray)) {
                throw new Exception($this->module->trans('At least one column must be selected.'));
            }

            // Load existing or create new
            $profile = $id ? new DrSoftFrExportProfile($id) : new DrSoftFrExportProfile();

            $profile->name = $name;
            $profile->export_format = $format;
            $profile->export_method = $method;
            $profile->columns = $columns;
            $profile->column_labels = $columnLabels ?: null;
            $profile->options = $options ?: null;
            $profile->is_default = $isDefault;

            if ($isDefault) {
                DrSoftFrExportProfile::clearDefault();
            }

            $profile->date_upd = date('Y-m-d H:i:s');

            if ($id && Validate::isLoadedObject($profile)) {
                $saved = $profile->update();
            } else {
                $profile->date_add = date('Y-m-d H:i:s');
                $saved = $profile->add();
            }

            if (!$saved) {
                throw new Exception($this->module->trans('Failed to save profile.'));
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $this->module->trans('Profile saved successfully.'),
                'id' => (int)$profile->id,
            ]));

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    protected function ajaxDeleteProfileAction(): void
    {
        try {
            $id = (int)Tools::getValue('id_export_profile', 0);

            if (!$id) {
                throw new Exception($this->module->trans('Profile ID missing.'));
            }

            $profile = new DrSoftFrExportProfile($id);

            if (!Validate::isLoadedObject($profile)) {
                throw new Exception($this->module->trans('Profile not found.'));
            }

            if (!$profile->delete()) {
                throw new Exception($this->module->trans('Failed to delete profile.'));
            }

            $this->ajaxRender(json_encode([
                'success' => true,
                'message' => $this->module->trans('Profile deleted.'),
            ]));

        } catch (Exception $e) {
            $this->ajaxRender(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve the effective format, method and export options.
     *
     * When a profile_id is provided the profile overrides the format, method
     * and column options passed from the form.  Otherwise the raw form values
     * are used (no column filtering = all columns exported).
     *
     * @param int $profileId
     * @param string $format
     * @param string $method
     * @return array{format: string, method: string, export_options: array}
     */
    private function resolveProfileOptions(int $profileId, string $format, string $method): array
    {
        if ($profileId > 0) {
            $profile = new DrSoftFrExportProfile($profileId);

            if (Validate::isLoadedObject($profile)) {
                return [
                    'format' => $profile->export_format,
                    'method' => $profile->export_method,
                    'export_options' => $profile->toExportOptions(),
                ];
            }
        }

        return [
            'format' => $format,
            'method' => $method,
            'export_options' => [],
        ];
    }
}
