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

enum ExportStatusEnum: string
{
    case NOT_SENT = 'not_sent';
    case SENT = 'sent';
    case ERROR = 'error';
    case PENDING = 'pending';

    /**
     * Get the label for the status
     */
    public function label(): string
    {
        return match ($this) {
            self::NOT_SENT => 'Not Sent',
            self::SENT => 'Sent',
            self::ERROR => 'Error',
            self::PENDING => 'Pending',
        };
    }

    /**
     * Get the badge CSS class for the status
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::NOT_SENT => 'badge-secondary',
            self::SENT => 'badge-success',
            self::ERROR => 'badge-danger',
            self::PENDING => 'badge-warning',
        };
    }
}
