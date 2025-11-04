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

namespace DrSoftFr\Module\OrderExporter\Install;

use Configuration;
use Db;
use DrSoftFr\Module\OrderExporter\Enum\ConfigurationEnum;
use Exception;
use Module;
use RuntimeException;

final class Installer
{
    const HOOKS = [
        // Hook to display the export panel in the order page (PS 8.x+)
        'displayAdminOrderSide',
        // Hooks for the command grid
        'actionOrderGridDefinitionModifier',
        'actionOrderGridQueryBuilderModifier',
        // Hook to display the bulk export interface
        'displayAdminAfterHeader',
        // Hook for assets
        'actionAdminControllerSetMedia',
    ];

    static function install(Module $module)
    {
        if (version_compare(PHP_VERSION, '8.1', '<')) {
            throw new Exception('This module requires PHP 8.1 or higher.');
        }

        self::installSQL();
        self::registerHooks($module);
        self::installDefaultConfiguration();
    }

    /**
     * @throws RuntimeException
     */
    static function uninstall(): void
    {
        if (Configuration::get('DRSOFT_FR_DELETE_DATA_ON_UNINSTALL')) {
            self::uninstallSQL();
        }

        self::uninstallConfiguration();
    }

    /**
     * @throws RuntimeException
     */
    private static function installSQL(): void
    {
        self::executeSqlFile('install.sql');
    }

    /**
     * @throws RuntimeException
     */
    private static function uninstallSQL(): void
    {
        self::executeSqlFile('uninstall.sql');
    }

    /**
     * Execute SQL file with placeholders replacement
     *
     * @throws RuntimeException
     */
    private static function executeSqlFile(string $filename): void
    {
        $sqlFile = dirname(__FILE__) . '/Resources/sql/' . $filename;

        if (!file_exists($sqlFile)) {
            throw new RuntimeException('drSoft.fr Order Exporter: SQL file not found: ' . $sqlFile);
        }

        $sqlContent = file_get_contents($sqlFile);
        if ($sqlContent === false) {
            throw new RuntimeException('drSoft.fr Order Exporter: Cannot read SQL file: ' . $sqlFile);
        }

        // Replace placeholders
        $sqlContent = str_replace('PREFIX_', _DB_PREFIX_, $sqlContent);
        $sqlContent = str_replace('ENGINE_TYPE', _MYSQL_ENGINE_, $sqlContent);

        // Remove SQL comments (lines starting with --)
        $sqlContent = preg_replace('/^--.*$/m', '', $sqlContent);

        // Split queries by semicolon followed by newline/whitespace
        $queries = preg_split('/;[\s]*[\r\n]+/', $sqlContent);

        foreach ($queries as $query) {
            $query = trim($query);

            // Skip empty queries
            if (empty($query)) {
                continue;
            }

            // Add semicolon back if query doesn't end with it
            if (!str_ends_with($query, ';')) {
                $query .= ';';
            }

            if (!Db::getInstance()->execute($query)) {
                throw new RuntimeException('drSoft.fr Order Exporter: SQL execution error: ' . Db::getInstance()->getMsgError());
            }
        }
    }

    private static function installDefaultConfiguration(): void
    {
        foreach (ConfigurationEnum::cases() as $case) {
            Configuration::updateValue($case->name, $case->default());
        }
    }

    private static function uninstallConfiguration(): void
    {
        foreach (ConfigurationEnum::cases() as $case) {
            Configuration::deleteByName($case->name);
        }
    }

    private static function registerHooks(Module $module): bool
    {
        return (bool)$module->registerHook(self::HOOKS);
    }
}
