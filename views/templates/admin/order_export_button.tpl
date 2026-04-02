{**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div class="card mt-2" id="drsoft-fr-export-panel"
     x-data="orderExporter({$id_order|intval}, '{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}')">
    <div class="card-header">
        <h3 class="card-header-title">
            <i class="material-icons">cloud_upload</i>
            Export drSoft.fr Order Exporter
        </h3>
    </div>
    <div class="card-body">

        <div class="alert alert-info">
            <strong>Export status:</strong>
            {if $export_status && $export_status.export_status == 'sent'}
                <span class="badge badge-success">
                    <i class="material-icons">check_circle</i>
                    Exported on {$export_status.last_export_date|date_format:"%d/%m/%Y %H:%M"}
                </span>
                <br>
                <small>Export count: {$export_status.export_count}</small>
            {elseif $export_status && $export_status.export_status == 'error'}
                <span class="badge badge-danger">
                    <i class="material-icons">error</i>
                    Export error
                </span>
                <br>
                <small class="text-danger">{$export_status.last_error}</small>
            {else}
                <span class="badge badge-warning">
                    <i class="material-icons">warning</i>
                    Not exported
                </span>
            {/if}
        </div>

        {*
         * HTMX form — hidden inputs are kept in sync by Alpine (:value).
         * HTMX reads all form inputs naturally; no hx-vals needed.
         *}
        <form
            x-ref="exportForm"
            hx-post="{$link->getAdminLink('AdminDrSoftFrExport')|escape:'html':'UTF-8'}"
            hx-trigger="submit"
            hx-swap="none"
            @htmx:before-request="loading = true"
            @htmx:after-request="handleExportResponse($event)"
            @htmx:response-error="handleExportError()">

            <input type="hidden" name="ajax" value="1">
            <input type="hidden" name="action" value="exportOrder">
            <input type="hidden" name="id_order" :value="orderId">
            <input type="hidden" name="confirm_reexport" :value="confirmReexport ? 1 : 0">

            <div class="form-group">
                <label for="drsoft-fr-export-format">Export format:</label>
                <select class="form-control" id="drsoft-fr-export-format" name="format" x-model="format">
                    <option value="csv">CSV</option>
                    <option value="excel">Excel (XLSX)</option>
                    <option value="xml">XML</option>
                    <option value="json">JSON</option>
                    <option value="template">Custom template</option>
                </select>
            </div>

            <div class="form-group">
                <label for="drsoft-fr-export-method">Transmission method:</label>
                <select class="form-control" id="drsoft-fr-export-method" name="method" x-model="method">
                    <option value="download">Manual download</option>
                    <option value="email">Send by email</option>
                    <option value="ftp">FTP/SFTP upload</option>
                    <option value="webhook">Webhook/API</option>
                </select>
            </div>

            <div class="btn-group btn-group-block">
                <button type="submit" class="btn btn-primary" :disabled="loading">
                    <i class="material-icons" x-show="!loading">cloud_upload</i>
                    <i class="material-icons drsoft-fr-loading" x-show="loading">hourglass_empty</i>
                    <span x-show="!loading">Export this order</span>
                    <span x-show="loading">Exporting...</span>
                </button>
                {if $export_status && $export_status.export_status == 'sent'}
                    <button type="button" class="btn btn-outline-secondary" @click="resetStatus()">
                        <i class="material-icons">refresh</i>
                        Reset export status
                    </button>
                {/if}
            </div>
        </form>

        {if $export_history && count($export_history) > 0}
            <hr>
            <h4>Export history</h4>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Format</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Exported by</th>
                    </tr>
                    </thead>
                    <tbody>
                    {foreach from=$export_history item=history}
                        <tr>
                            <td>{$history.date_add|date_format:"%d/%m/%Y %H:%M"}</td>
                            <td><span class="badge badge-info">{$history.export_format|upper}</span></td>
                            <td>{$history.export_method}</td>
                            <td>
                                {if $history.status == 'success'}
                                    <span class="badge badge-success">Success</span>
                                {else}
                                    <span class="badge badge-danger">Error</span>
                                    {if $history.error_message}
                                        <br>
                                        <small class="text-danger">{$history.error_message}</small>
                                    {/if}
                                {/if}
                            </td>
                            <td>
                                {if $history.exported_by}
                                    {$history.exported_by}
                                {else}
                                    Automatic
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
        {/if}

    </div>
</div>
