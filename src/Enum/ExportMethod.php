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

enum ExportMethod: string
{
    case DOWNLOAD = 'download';
    case EMAIL = 'email';
    case FTP = 'ftp';
    case WEBHOOK = 'webhook';

    /**
     * Get the label for the method
     */
    public function label(): string
    {
        return match ($this) {
            self::DOWNLOAD => 'Manual Download',
            self::EMAIL => 'Email Sending',
            self::FTP => 'FTP/SFTP Upload',
            self::WEBHOOK => 'Webhook/API',
        };
    }

    /**
     * Get the transmitter class name for this method (if applicable)
     */
    public function transmitterClass(): ?string
    {
        return match ($this) {
            self::EMAIL => 'DrSoftFr\Module\OrderExporter\Transmitter\EmailTransmitter',
            self::FTP => 'DrSoftFr\Module\OrderExporter\Transmitter\FtpTransmitter',
            self::WEBHOOK => 'DrSoftFr\Module\OrderExporter\Transmitter\WebhookTransmitter',
            self::DOWNLOAD => null, // No transmitter for manual download
        };
    }

    /**
     * Convert string to ExportMethod enum with fallback (helper method)
     *
     * @param ExportMethod|string $method Method enum or string value
     * @return ExportMethod
     */
    public static function fromValue(ExportMethod|string $method): ExportMethod
    {
        return $method instanceof ExportMethod ? $method : self::tryFrom($method) ?? self::DOWNLOAD;
    }
}
