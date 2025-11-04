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

use DrSoftFr\Module\OrderExporter\Install\Installer;

if (!defined('_PS_VERSION_') || !defined('_CAN_LOAD_FILES_')) {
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
        $this->version = '1.0.0';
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
        try {
            Installer::install($this);
        } catch (Throwable $t) {
            $this->_errors[] = $t->getMessage();

            return false;
        }

        return parent::install();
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

        // Form processing
        if (Tools::isSubmit('submitDrSoftFrConfiguration')) {
            $output .= $this->processForm();
        }

        // Form display
        $output .= $this->renderForm();

        return $output;
    }

    protected function processForm(): string
    {
        return '';
    }

    protected function renderForm(): string
    {
        return '';
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }
}
