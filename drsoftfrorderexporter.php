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

if (!defined('_PS_VERSION_') || !defined('_CAN_LOAD_FILES_')) {
    exit;
}

$autoloadPath = __DIR__ . '/vendor/autoload.php';

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

class drsoftfrorderexporter extends Module
{
    public function __construct()
    {
        $this->name = 'drsoftfrorderexporter';
        $this->tab = 'shipping_logistics';
        $this->version = '1.0.0';
        $this->author = 'drSoft.fr';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('drSoft.fr Order Exporter');
        $this->description = $this->l('Export your orders to your supplier in CSV, Excel, XML, JSON, or custom format.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module? All export data will be lost.');
    }
}
