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

enum ExportFormat: string
{
    case CSV = 'csv';
    case EXCEL = 'excel';
    case XML = 'xml';
    case JSON = 'json';
    case TEMPLATE = 'template';

    /**
     * Get the file extension for the format
     */
    public function extension(): string
    {
        return match ($this) {
            self::CSV => 'csv',
            self::EXCEL => 'xlsx',
            self::XML => 'xml',
            self::JSON => 'json',
            self::TEMPLATE => 'txt',
        };
    }

    /**
     * Get the MIME type for the format
     */
    public function mimeType(): string
    {
        return match ($this) {
            self::CSV => 'text/csv',
            self::EXCEL => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::XML => 'application/xml',
            self::JSON => 'application/json',
            self::TEMPLATE => 'text/plain',
        };
    }

    /**
     * Get the exporter class name for this format
     */
    public function exporterClass(): string
    {
        return 'DrSoftFr\Module\OrderExporter\Exporter\\' . ucfirst($this->value) . 'Exporter';
    }

    /**
     * Convert string to ExportFormat enum with fallback (helper method)
     *
     * @param ExportFormat|string $format Format enum or string value
     * @return ExportFormat
     */
    public static function fromValue(ExportFormat|string $format): ExportFormat
    {
        return $format instanceof ExportFormat ? $format : self::tryFrom($format) ?? self::CSV;
    }
}
