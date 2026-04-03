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

namespace DrSoftFr\Module\OrderExporter\Enum;

enum ConfigurationEnum
{
    case DRSOFT_FR_DEFAULT_EXPORT_FORMAT;
    case DRSOFT_FR_DEFAULT_EXPORT_METHOD;
    case DRSOFT_FR_AUTO_MARK_EXPORTED;
    case DRSOFT_FR_PREVENT_DUPLICATE_EXPORT;
    case DRSOFT_FR_ENABLE_LOGS;
    case DRSOFT_FR_DELETE_DATA_ON_UNINSTALL;
    case DRSOFT_FR_ORDER_STATES_FILTER;
    case DRSOFT_FR_FTP_HOST;
    case DRSOFT_FR_FTP_PORT;
    case DRSOFT_FR_FTP_USER;
    case DRSOFT_FR_FTP_PASS;
    case DRSOFT_FR_FTP_PATH;
    case DRSOFT_FR_FTP_SSL;
    case DRSOFT_FR_EMAIL_RECIPIENT;
    case DRSOFT_FR_WEBHOOK_URL;
    case DRSOFT_FR_WEBHOOK_METHOD;
    case DRSOFT_FR_CRON_ENABLED;
    case DRSOFT_FR_CRON_FREQUENCY;
    case DRSOFT_FR_CRON_LAST_RUN;
    case DRSOFT_FR_WEBHOOK_AUTH_TYPE;
    case DRSOFT_FR_WEBHOOK_AUTH_VALUE;
    case DRSOFT_FR_CRON_MAX_ORDER_AGE_DAYS;
    case DRSOFT_FR_CRON_PROFILE_ID;
    case DRSOFT_FR_EXPORT_RETENTION_DAYS;

    public function default(): string|bool
    {
        return match ($this) {
            self::DRSOFT_FR_DEFAULT_EXPORT_FORMAT => 'csv',
            self::DRSOFT_FR_DEFAULT_EXPORT_METHOD => 'download',
            self::DRSOFT_FR_AUTO_MARK_EXPORTED => true,
            self::DRSOFT_FR_PREVENT_DUPLICATE_EXPORT => true,
            self::DRSOFT_FR_ENABLE_LOGS => true,
            self::DRSOFT_FR_DELETE_DATA_ON_UNINSTALL => false,
            self::DRSOFT_FR_ORDER_STATES_FILTER => json_encode([]),
            self::DRSOFT_FR_FTP_HOST => '',
            self::DRSOFT_FR_FTP_PORT => '21',
            self::DRSOFT_FR_FTP_USER => '',
            self::DRSOFT_FR_FTP_PASS => '',
            self::DRSOFT_FR_FTP_PATH => '/',
            self::DRSOFT_FR_FTP_SSL => false,
            self::DRSOFT_FR_EMAIL_RECIPIENT => '',
            self::DRSOFT_FR_WEBHOOK_URL => '',
            self::DRSOFT_FR_WEBHOOK_METHOD => 'POST',
            self::DRSOFT_FR_CRON_ENABLED => false,
            self::DRSOFT_FR_CRON_FREQUENCY => 'daily',
            self::DRSOFT_FR_CRON_LAST_RUN => '',
            self::DRSOFT_FR_WEBHOOK_AUTH_TYPE => 'None',
            self::DRSOFT_FR_WEBHOOK_AUTH_VALUE => '',
            self::DRSOFT_FR_CRON_MAX_ORDER_AGE_DAYS => '30',
            self::DRSOFT_FR_CRON_PROFILE_ID => '0',
            self::DRSOFT_FR_EXPORT_RETENTION_DAYS => '7',
        };
    }
}
