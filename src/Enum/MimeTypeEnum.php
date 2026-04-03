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

enum MimeTypeEnum: string
{
    case CSV = 'text/csv';
    case XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    case XLS = 'application/vnd.ms-excel';
    case XML = 'application/xml';
    case JSON = 'application/json';
    case TXT = 'text/plain';
    case PDF = 'application/pdf';
    case OCTET_STREAM = 'application/octet-stream';

    /** Map of file extension → enum case. */
    private const EXTENSION_MAP = [
        'csv' => self::CSV,
        'xlsx' => self::XLSX,
        'xls' => self::XLS,
        'xml' => self::XML,
        'json' => self::JSON,
        'txt' => self::TXT,
        'pdf' => self::PDF,
    ];

    /**
     * Resolve a MIME type string from a file extension (e.g. "csv", "xlsx").
     * Returns application/octet-stream for unknown extensions.
     */
    public static function fromExtension(string $extension): string
    {
        return (self::EXTENSION_MAP[strtolower($extension)] ?? self::OCTET_STREAM)->value;
    }

    /**
     * Resolve a MIME type string from a full file path.
     * Tries the extension map first, then finfo detection, then falls back to application/octet-stream.
     */
    public static function fromFilepath(string $filepath): string
    {
        $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

        if (isset(self::EXTENSION_MAP[$extension])) {
            return self::EXTENSION_MAP[$extension]->value;
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $filepath);
            finfo_close($finfo);

            return $mimeType;
        }

        return self::OCTET_STREAM->value;
    }
}
