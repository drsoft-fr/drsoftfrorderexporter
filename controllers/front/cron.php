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

use DrSoftFr\Module\OrderExporter\Service\ExportService;

if (!defined('_PS_VERSION_')) {
    exit;
}

class DrsoftfrorderexporterCronModuleFrontController extends ModuleFrontController
{
    /**
     * @var bool If false, does not build left nor right columns content and hides layout
     */
    public $display_column_left = false;
    public $display_column_right = false;

    /**
     * @var bool If true, page header will be displayed
     */
    public $display_header = false;

    /**
     * @var bool If true, page footer will be displayed
     */
    public $display_footer = false;

    /**
     * Initialization
     */
    public function init()
    {
        parent::init();

        // Disable SSL redirect for CRON calls
        $this->ssl = false;
    }

    /**
     * Post process
     */
    public function postProcess()
    {
        // Check that CRON is enabled
        if (!Configuration::get('DRSOFT_FR_CRON_ENABLED')) {
            $this->ajaxDie(json_encode([
                'success' => false,
                'message' => 'CRON is disabled in the configuration.'
            ]));
        }

        // Verify the security token
        $token = Tools::getValue('token');
        $expectedToken = Tools::encrypt('drsoftfrorderexporter');

        if ($token !== $expectedToken) {
            $this->ajaxDie(json_encode([
                'success' => false,
                'message' => 'Invalid security token.'
            ]));
        }

        // Check the frequency
        $lastRun = Configuration::get('DRSOFT_FR_CRON_LAST_RUN');
        $frequency = Configuration::get('DRSOFT_FR_CRON_FREQUENCY');
        $now = time();

        if ($lastRun) {
            $timeDiff = $now - strtotime($lastRun);
            $minInterval = $this->getMinInterval($frequency);

            if ($timeDiff < $minInterval) {
                $this->ajaxDie(json_encode([
                    'success' => false,
                    'message' => 'CRON was already executed recently.'
                ]));
            }
        }

        try {
            // Retrieve orders to export
            $orders = $this->getOrdersToExport();

            if (empty($orders)) {
                $this->ajaxDie(json_encode([
                    'success' => true,
                    'message' => 'No orders to export.',
                    'exported_count' => 0,
                ]));
            }

            // Resolve format/method/options from the configured CRON profile
            $profileId = (int)Configuration::get('DRSOFT_FR_CRON_PROFILE_ID');
            $format = Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_FORMAT');
            $method = Configuration::get('DRSOFT_FR_DEFAULT_EXPORT_METHOD');
            $exportOptions = [];

            if ($profileId > 0) {
                $profile = new DrSoftFrExportProfile($profileId);
                if (Validate::isLoadedObject($profile)) {
                    $format = $profile->export_format;
                    $method = $profile->export_method;
                    $exportOptions = $profile->toExportOptions();
                }
            }

            $exportService = new ExportService();
            $result = $exportService->exportOrders($orders, $format, $method, $exportOptions);

            // Update last execution date
            Configuration::updateValue('DRSOFT_FR_CRON_LAST_RUN', date('Y-m-d H:i:s'));

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            // Clean up old export files
            $retentionDays = (int)Configuration::get('DRSOFT_FR_EXPORT_RETENTION_DAYS') ?: 7;
            $exportService->cleanOldExports($retentionDays);

            // Log the execution
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    sprintf('drSoft.fr Order Exporter CRON: %d order(s) successfully exported.', count($orders)),
                    1,
                    null,
                    'DrSoftFrCron',
                    null,
                    true
                );
            }

            $this->ajaxDie(json_encode([
                'success' => true,
                'message' => sprintf('%d order(s) successfully exported.', count($orders)),
                'exported_count' => count($orders),
                'file_path' => $result['file_path'] ?? null,
            ]));

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr Order Exporter CRON error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'DrSoftFrCron',
                    null,
                    true
                );
            }

            $this->ajaxDie(json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]));
        }
    }

    /**
     * Retrieve orders to export automatically
     *
     * @return array
     */
    protected function getOrdersToExport()
    {
        $sql = new DbQuery();
        $sql->select('o.id_order');
        $sql->from('orders', 'o');
        $sql->leftJoin('drsoft_fr_order_exporter_order_export', 'goe', 'goe.id_order = o.id_order');
        $sql->where('(goe.export_status IS NULL OR goe.export_status = "not_sent")');

        // Filter by maximum order age if configured
        $maxAgeDays = (int)Configuration::get('DRSOFT_FR_CRON_MAX_ORDER_AGE_DAYS');
        if ($maxAgeDays > 0) {
            $sql->where('o.date_add >= DATE_SUB(NOW(), INTERVAL ' . $maxAgeDays . ' DAY)');
        }

        // Filter by order status if configured
        $orderStatesFilter = json_decode(Configuration::get('DRSOFT_FR_ORDER_STATES_FILTER'), true);
        if (!empty($orderStatesFilter)) {
            $sql->where('o.current_state IN (' . implode(',', array_map('intval', $orderStatesFilter)) . ')');
        }

        // Limit the number of orders per execution
        $sql->limit(100);

        $results = Db::getInstance()->executeS($sql);

        if (!$results) {
            return [];
        }

        return array_column($results, 'id_order');
    }

    /**
     * Calculate the minimum interval in seconds for the given frequency
     *
     * @param string $frequency
     * @return int
     */
    protected function getMinInterval($frequency)
    {
        switch ($frequency) {
            case 'hourly':
                return 3600; // 1 hour
            case 'daily':
                return 86400; // 24 hours
            case 'weekly':
                return 604800; // 7 days
            default:
                return 86400; // Default: 24 hours
        }
    }

    /**
     * Display method
     */
    public function display()
    {
        // No template — returns JSON
        exit;
    }
}
