<?php
/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

use DrSoftFr\Module\OrderExporter\Enum\ConfigurationEnum;
use DrSoftFr\Module\OrderExporter\Enum\ExportFieldEnum;
use DrSoftFr\Module\OrderExporter\Install\Installer;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\DataColumn;

if (!defined('_PS_VERSION_')) {
    exit;
}

$autoloadPath = __DIR__ . '/vendor/autoload.php';

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

class drsoftfrorderexporter extends Module
{
    public $authorEmail;
    public $moduleGithubRepositoryUrl;
    public $moduleGithubIssuesUrl;

    public function __construct()
    {
        $this->name = 'drsoftfrorderexporter';
        $this->tab = 'shipping_logistics';
        $this->version = '1.1.0';
        $this->author = 'drSoft.fr';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '8.0.0',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;
        $this->authorEmail = 'contact@drsoft.fr';
        $this->moduleGithubRepositoryUrl = 'https://github.com/drsoft-fr/drsoftfrorderexporter';
        $this->moduleGithubIssuesUrl = 'https://github.com/drsoft-fr/drsoftfrorderexporter/issues';

        parent::__construct();

        $this->displayName = $this->trans('drSoft.fr Order Exporter');
        $this->description = $this->trans('Export your orders to your supplier in CSV, Excel, XML, JSON, or custom format.');
        $this->confirmUninstall = $this->trans('Are you sure you want to uninstall this module? All export data will be lost.');
    }

    /**
     * Translate a string using PrestaShop translator
     *
     * @param string $id Translation key
     * @param array $parameters Replacement parameters
     * @param string|null $domain Translation domain
     * @param string|null $locale Locale (null = current locale)
     *
     * @return string Translated string
     */
    public function trans($id, array $parameters = [], $domain = null, $locale = null): string
    {
        $domain ??= 'Modules.Drsoftfrorderexporter.Admin';

        return parent::trans($id, $parameters, $domain, $locale);
    }

    public function install(): bool
    {
        if (false === parent::install()) {
            $this->_errors[] = $this->trans('An error occurred during installation.');

            return false;
        }

        try {
            Installer::install($this);
        } catch (Throwable $t) {
            $this->_errors[] = $t->getMessage();

            return false;
        }

        return true;
    }

    public function uninstall(): bool
    {
        try {
            Installer::uninstall();
        } catch (Throwable $t) {
            $this->_errors[] = $t->getMessage();

            return false;
        }

        return parent::uninstall();
    }

    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submitDrSoftFrConfiguration')) {
            $output .= $this->processForm();
        }

        $this->smarty->assign([
            'logo' => _MODULE_DIR_ . 'drsoftfrorderexporter/views/img/logo-dark-master.png',
            'module' => $this,
        ]);

        $output .= $this->renderForm();
        $output .= $this->renderProfilesPanel();
        $output .= $this->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/_footer.tpl');

        return $output;
    }

    protected function processForm(): string
    {
        foreach (ConfigurationEnum::cases() as $case) {
            // Bool management
            if (in_array(
                $case->name,
                [
                    'DRSOFT_FR_AUTO_MARK_EXPORTED',
                    'DRSOFT_FR_PREVENT_DUPLICATE_EXPORT',
                    'DRSOFT_FR_ENABLE_LOGS',
                    'DRSOFT_FR_DELETE_DATA_ON_UNINSTALL',
                    'DRSOFT_FR_FTP_SSL',
                    'DRSOFT_FR_CRON_ENABLED',
                ],
                true
            )) {
                Configuration::updateValue($case->name, (bool)Tools::getValue($case->name));

                continue;
            }

            // Order status management
            if ($case->name === 'DRSOFT_FR_ORDER_STATES_FILTER') {
                // Status filters - Checkbox retrieval
                $orderStates = [];
                $allOrderStates = OrderState::getOrderStates($this->context->language->id);

                foreach ($allOrderStates as $state) {
                    // For each status, check whether the checkbox is checked.
                    if (Tools::getValue('DRSOFT_FR_ORDER_STATES_' . $state['id_order_state'])) {
                        $orderStates[] = (int)$state['id_order_state'];
                    }
                }

                Configuration::updateValue($case->name, json_encode($orderStates));

                continue;
            }

            // FTP/SFTP Password Configuration
            if ($case->name === 'DRSOFT_FR_FTP_PASS') {
                if (!Tools::getValue($case->name)) {
                    continue;
                }
            }

            Configuration::updateValue($case->name, Tools::getValue($case->name));
        }

        return $this->displayConfirmation($this->trans('Configuration successfully saved.'));
    }

    protected function renderForm(): string
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitDrSoftFrConfiguration';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'uri' => $this->getPathUri(),
            'fields_value' => $this->getFieldsValue(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$this->getForm()]);
    }

    protected function getForm(): array
    {
        $orderStates = OrderState::getOrderStates($this->context->language->id);
        $orderStatesOptions = [];
        foreach ($orderStates as $state) {
            $orderStatesOptions[] = [
                'id' => $state['id_order_state'],
                'name' => $state['name'],
            ];
        }

        $cronProfileOptions = [['id' => '0', 'name' => $this->trans('Global settings (no profile)')]];
        foreach (DrSoftFrExportProfile::getAll() as $p) {
            $cronProfileOptions[] = [
                'id' => (string)$p['id_export_profile'],
                'name' => $p['name'] . ' (' . strtoupper($p['export_format']) . ')',
            ];
        }

        return [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Configuration drSoft.fr Order Exporter'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    // Section: General settings
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('General settings') . '</h3><hr>',
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Default export format'),
                        'name' => 'DRSOFT_FR_DEFAULT_EXPORT_FORMAT',
                        'options' => [
                            'query' => [
                                ['id' => 'csv', 'name' => 'CSV'],
                                ['id' => 'excel', 'name' => 'Excel (XLSX)'],
                                ['id' => 'xml', 'name' => 'XML'],
                                ['id' => 'json', 'name' => 'JSON'],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Default transmission method'),
                        'name' => 'DRSOFT_FR_DEFAULT_EXPORT_METHOD',
                        'options' => [
                            'query' => [
                                ['id' => 'download', 'name' => $this->trans('Manual download')],
                                ['id' => 'email', 'name' => $this->trans('Send by email')],
                                ['id' => 'ftp', 'name' => $this->trans('FTP/SFTP upload')],
                                ['id' => 'webhook', 'name' => $this->trans('Webhook/API')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Automatically mark exported orders'),
                        'name' => 'DRSOFT_FR_AUTO_MARK_EXPORTED',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Prevent duplicate exports'),
                        'name' => 'DRSOFT_FR_PREVENT_DUPLICATE_EXPORT',
                        'desc' => $this->trans('Display a warning before re-exporting an order that has already been exported.'),
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enable detailed logs'),
                        'name' => 'DRSOFT_FR_ENABLE_LOGS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                    [
                        'type' => 'checkbox',
                        'label' => $this->trans('Filter by order status'),
                        'name' => 'DRSOFT_FR_ORDER_STATES',
                        'desc' => $this->trans('Select the order statuses that can be exported (leave blank for all).'),
                        'values' => [
                            'query' => $orderStatesOptions,
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],

                    // Section: FTP/SFTP Configuration
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('FTP/SFTP Configuration') . '</h3><hr>',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('FTP host'),
                        'name' => 'DRSOFT_FR_FTP_HOST',
                        'placeholder' => 'ftp.example.com',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('FTP port'),
                        'name' => 'DRSOFT_FR_FTP_PORT',
                        'placeholder' => '21',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('FTP user'),
                        'name' => 'DRSOFT_FR_FTP_USER',
                    ],
                    [
                        'type' => 'password',
                        'label' => $this->trans('FTP password'),
                        'name' => 'DRSOFT_FR_FTP_PASS',
                        'desc' => $this->trans('Leave blank to keep unchanged.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('FTP upload path'),
                        'name' => 'DRSOFT_FR_FTP_PATH',
                        'placeholder' => '/exports/',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Use SFTP (SSL/TLS)'),
                        'name' => 'DRSOFT_FR_FTP_SSL',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<div x-data="connectionTester()">
                            <button type="button" id="test-ftp-connection" class="btn btn-default" @click="testFtp()" x-bind:disabled="testing">
                                <i class="material-icons" x-bind:class="{\'drsoft-fr-loading\': testing}">play_arrow</i>
                                <span x-show="!testing">' . $this->trans('Test connection') . '</span>
                                <span x-show="testing">' . $this->trans('Testing...') . '</span>
                            </button>
                            <div id="ftp-connection-result" x-show="result" x-bind:class="resultType === \'success\' ? \'test-connection-result success\' : \'test-connection-result error\'">
                                <i class="material-icons" x-text="resultType === \'success\' ? \'check_circle\' : \'error\'"></i>
                                <span x-text="result"></span>
                            </div>
                        </div>',
                    ],

                    // Section: Email Configuration
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('Email Configuration') . '</h3><hr>',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans("Recipient's email address"),
                        'name' => 'DRSOFT_FR_EMAIL_RECIPIENT',
                        'placeholder' => 'export@yoursupplier.com',
                    ],
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<div x-data="connectionTester()">
                            <button type="button" id="test-email-connection" class="btn btn-default" @click="testEmail()" x-bind:disabled="testing">
                                <i class="material-icons" x-bind:class="{\'drsoft-fr-loading\': testing}">play_arrow</i>
                                <span x-show="!testing">' . $this->trans('Test email') . '</span>
                                <span x-show="testing">' . $this->trans('Testing...') . '</span>
                            </button>
                            <div id="email-connection-result" x-show="result" x-bind:class="resultType === \'success\' ? \'test-connection-result success\' : \'test-connection-result error\'">
                                <i class="material-icons" x-text="resultType === \'success\' ? \'check_circle\' : \'error\'"></i>
                                <span x-text="result"></span>
                            </div>
                        </div>',
                    ],

                    // Section: Webhook Configuration
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('Webhook/API Configuration') . '</h3><hr>',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Webhook URL'),
                        'name' => 'DRSOFT_FR_WEBHOOK_URL',
                        'placeholder' => 'https://api.yoursupplier.com/orders',
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('HTTP method'),
                        'name' => 'DRSOFT_FR_WEBHOOK_METHOD',
                        'options' => [
                            'query' => [
                                ['id' => 'POST', 'name' => 'POST'],
                                ['id' => 'PUT', 'name' => 'PUT'],
                                ['id' => 'PATCH', 'name' => 'PATCH'],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Authentication type'),
                        'name' => 'DRSOFT_FR_WEBHOOK_AUTH_TYPE',
                        'options' => [
                            'query' => [
                                ['id' => '', 'name' => $this->trans('None')],
                                ['id' => 'bearer', 'name' => 'Bearer Token'],
                                ['id' => 'basic', 'name' => 'Basic Auth'],
                                ['id' => 'api_key', 'name' => 'API Key'],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Authentication value'),
                        'name' => 'DRSOFT_FR_WEBHOOK_AUTH_VALUE',
                        'desc' => $this->trans('Bearer token, API key, or credentials in format user:password for Basic Auth'),
                    ],
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<div x-data="connectionTester()">
                            <button type="button" id="test-webhook-connection" class="btn btn-default" @click="testWebhook()" x-bind:disabled="testing">
                                <i class="material-icons" x-bind:class="{\'drsoft-fr-loading\': testing}">play_arrow</i>
                                <span x-show="!testing">' . $this->trans('Test webhook') . '</span>
                                <span x-show="testing">' . $this->trans('Testing...') . '</span>
                            </button>
                            <div id="webhook-connection-result" x-show="result" x-bind:class="resultType === \'success\' ? \'test-connection-result success\' : \'test-connection-result error\'">
                                <i class="material-icons" x-text="resultType === \'success\' ? \'check_circle\' : \'error\'"></i>
                                <span x-text="result"></span>
                            </div>
                        </div>',
                    ],

                    // Section: CRON
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('Automatic export (CRON)') . '</h3><hr>',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enable automatic export'),
                        'name' => 'DRSOFT_FR_CRON_ENABLED',
                        'desc' => $this->trans('CRON URL: ') . $this->context->link->getModuleLink($this->name, 'cron', ['token' => Tools::encrypt($this->name)]),
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Frequency'),
                        'name' => 'DRSOFT_FR_CRON_FREQUENCY',
                        'options' => [
                            'query' => [
                                ['id' => 'hourly', 'name' => $this->trans('Every hour')],
                                ['id' => 'daily', 'name' => $this->trans('Daily')],
                                ['id' => 'weekly', 'name' => $this->trans('Weekly')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Maximum order age (days)'),
                        'name' => 'DRSOFT_FR_CRON_MAX_ORDER_AGE_DAYS',
                        'desc' => $this->trans('Only export orders newer than this number of days. Set to 0 for no limit (not recommended on large catalogs).'),
                        'class' => 'fixed-width-sm',
                        'suffix' => $this->trans('days'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Export profile (CRON)'),
                        'name' => 'DRSOFT_FR_CRON_PROFILE_ID',
                        'desc' => $this->trans('Profile to use for automatic CRON export. "Global settings" uses the default format and method above.'),
                        'options' => [
                            'query' => $cronProfileOptions,
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],

                    // Section: Data
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<h3>' . $this->trans('Data management') . '</h3><hr>',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Export file retention (days)'),
                        'name' => 'DRSOFT_FR_EXPORT_RETENTION_DAYS',
                        'desc' => $this->trans('Export files older than this number of days will be automatically deleted by the CRON. Set to 0 to disable automatic cleanup.'),
                        'class' => 'fixed-width-sm',
                        'suffix' => $this->trans('days'),
                    ],
                    [
                        'type' => 'html',
                        'name' => '',
                        'html_content' => '<div x-data="exportCleaner()">
                            <button type="button" class="btn btn-default" @click="clean()" x-bind:disabled="cleaning">
                                <i class="material-icons" x-bind:class="{ \'drsoft-fr-loading\': cleaning }">delete_sweep</i>
                                <span x-show="!cleaning">' . $this->trans('Clean export files now') . '</span>
                                <span x-show="cleaning">' . $this->trans('Cleaning...') . '</span>
                            </button>
                            <div x-show="result" x-bind:class="resultType === \'success\' ? \'test-connection-result success\' : \'test-connection-result error\'" style="margin-top:8px">
                                <i class="material-icons" x-text="resultType === \'success\' ? \'check_circle\' : \'error\'"></i>
                                <span x-text="result"></span>
                            </div>
                        </div>',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Delete data upon uninstallation'),
                        'name' => 'DRSOFT_FR_DELETE_DATA_ON_UNINSTALL',
                        'desc' => $this->trans('WARNING: This will delete all export data and history.'),
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No')],
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];
    }

    protected function getFieldsValue(): array
    {
        $values = [];

        foreach (ConfigurationEnum::cases() as $case) {
            // Order status management
            if ($case->name === 'DRSOFT_FR_ORDER_STATES_FILTER') {
                $orderStatesFilter = json_decode(Configuration::get($case->name), true) ?: [];
                foreach ($orderStatesFilter as $stateId) {
                    $values['DRSOFT_FR_ORDER_STATES_' . $stateId] = true;
                }

                continue;
            }

            $values[$case->name] = Configuration::get($case->name);
        }

        return $values;
    }

    /**
     * Hook to modify the command grid (PS 1.7.7+)
     */
    public function hookActionOrderGridDefinitionModifier(array $params): void
    {
        $definition = $params['definition'];

        // Addition of the column “drSoft.fr export status”
        $column = new DataColumn('drsoft_fr_export_status');
        $column->setName($this->trans('Export Status'));
        $column->setOptions([
            'field' => 'drsoft_fr_export_status',
        ]);

        $definition->getColumns()->addAfter('payment', $column);
    }

    /**
     * Hook for adding data to the command grid (PS 1.7.7+)
     */
    public function hookActionOrderGridQueryBuilderModifier(array $params): void
    {
        $searchQueryBuilder = $params['search_query_builder'];

        $searchQueryBuilder->addSelect(
            'IF(dfes.export_status IS NULL, "not_sent", dfes.export_status) AS drsoft_fr_export_status'
        );

        $searchQueryBuilder->leftJoin(
            'o',
            _DB_PREFIX_ . 'drsoft_fr_order_exporter_order_export',
            'dfes',
            'dfes.id_order = o.id_order'
        );
    }

    /**
     * Hook for loading CSS and JS assets
     */
    public function hookActionAdminControllerSetMedia(array $params): void
    {
        $isOrderPage = $this->context->controller->php_self === 'AdminOrders' ||
            get_class($this->context->controller) === 'AdminOrdersController';

        $isModuleConfigPage = Tools::getValue('configure') === $this->name;

        // Load assets on order pages and module configuration page
        if (!$isOrderPage && !$isModuleConfigPage) {
            return;
        }

        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        $this->context->controller->addJS($this->_path . 'views/js/admin.js');

        // Inject AJAX URL for admin controller
        Media::addJsDef([
            'adminDrSoftFrAjaxUrl' => $this->context->link->getAdminLink('AdminDrSoftFrExport', true),
        ]);
    }

    /**
     * Hook to display the bulk export modal in the order list
     */
    public function hookDisplayAdminAfterHeader(array $params): string
    {
        if (
            $this->context->controller->php_self !== 'AdminOrders' &&
            get_class($this->context->controller) !== 'AdminOrdersController'
        ) {

            return '';
        }

        // Display only on the order list page
        if (Tools::getValue('id_order') || Tools::getValue('orderId')) {
            return '';
        }

        $this->context->smarty->assign([
            'link' => $this->context->link,
            'module_dir' => $this->_path,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/bulk_actions.tpl');
    }

    /**
     * Hook to display the export panel in the sidebar of the order page (PS 8.x+)
     */
    public function hookDisplayAdminOrderSide(array $params): string
    {
        $orderId = null;

        if (isset($params['id_order'])) {
            $orderId = (int)$params['id_order'];
        } elseif (isset($params['orderId'])) {
            $orderId = (int)$params['orderId'];
        } elseif (Tools::getValue('orderId')) {
            $orderId = (int)Tools::getValue('orderId');
        } elseif (Tools::getValue('id_order')) {
            $orderId = (int)Tools::getValue('id_order');
        }

        if (!$orderId) {
            return '';
        }

        $exportStatus = DrSoftFrOrderStatus::getOrderExportStatus($orderId);
        $exportHistory = DrSoftFrExportHistory::getOrderHistory($orderId);

        $this->context->smarty->assign([
            'export_status' => $exportStatus,
            'export_history' => $exportHistory,
            'module_dir' => $this->_path,
            'id_order' => $orderId,
            'link' => $this->context->link,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/order_export_button.tpl');
    }

    /**
     * Render the export profiles management panel.
     */
    protected function renderProfilesPanel(): string
    {
        $availableFields = [];
        foreach (ExportFieldEnum::cases() as $field) {
            if ($field->isMetadata()) {
                continue;
            }

            $availableFields[] = [
                'key' => $field->value,
                'label' => $field->label(),
                'category' => $field->category(),
            ];
        }

        $this->smarty->assign([
            'ajax_url' => $this->context->link->getAdminLink('AdminDrSoftFrExport', true),
            'available_fields' => $availableFields,
        ]);

        return $this->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/profiles.tpl');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }
}
