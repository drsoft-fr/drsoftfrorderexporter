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

{* Modal — listens for the 'open-bulk-modal' window event dispatched by the trigger button *}
<div x-data="bulkExporter('{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}')"
     @open-bulk-modal.window="openModal()">

    <div class="modal fade" x-ref="modal" id="drsoftfrExportModal" tabindex="-1" role="dialog"
         aria-labelledby="drsoftfrExportModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">

                <div class="modal-header">
                    <h4 class="modal-title" id="drsoftfrExportModalLabel">
                        <i class="material-icons">cloud_upload</i>
                        Export drSoft.fr Order Exporter — Selected orders
                    </h4>
                    <button type="button" class="close" @click="closeModal()" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {*
                 * HTMX form — hidden inputs kept in sync by Alpine (:value).
                 * order_ids is passed as a comma-separated string; the controller
                 * handles both array and CSV via explode(',', $orderIds).
                 *}
                <form
                    hx-post="{$link->getAdminLink('AdminDrSoftFrExport')|escape:'html':'UTF-8'}"
                    hx-trigger="submit"
                    hx-swap="none"
                    @htmx:before-request="loading = true; progress = 0"
                    @htmx:after-request="handleBulkExportResponse($event)"
                    @htmx:response-error="handleBulkExportError()">

                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="action" value="exportMultipleOrders">
                    <input type="hidden" name="order_ids" :value="selectedOrders.join(',')">
                    <input type="hidden" name="profile_id" :value="profileId">

                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong><span x-text="selectedOrders.length"></span></strong> selected order(s)
                        </div>

                        {* Profile selector *}
                        <div class="form-group">
                            <label for="drsoft-fr-bulk-export-profile">Export profile:</label>
                            <select class="form-control" id="drsoft-fr-bulk-export-profile"
                                    x-model="profileId" @change="onProfileChange()">
                                <option value="0">— No profile (manual settings) —</option>
                                <template x-for="p in profiles" :key="p.id_export_profile">
                                    <option :value="p.id_export_profile"
                                            x-text="p.name + (p.is_default == 1 ? ' ★' : '')">
                                    </option>
                                </template>
                            </select>
                        </div>

                        {* Format & method — hidden when a profile is active *}
                        <div x-show="profileId == 0">
                            <div class="form-group">
                                <label for="drsoft-fr-bulk-export-format">Export format:</label>
                                <select class="form-control" id="drsoft-fr-bulk-export-format"
                                        name="format" x-model="format">
                                    <option value="csv">CSV</option>
                                    <option value="excel">Excel (XLSX)</option>
                                    <option value="xml">XML</option>
                                    <option value="json">JSON</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="drsoft-fr-bulk-export-method">Transmission method:</label>
                                <select class="form-control" id="drsoft-fr-bulk-export-method"
                                        name="method" x-model="method">
                                    <option value="download">Manual download</option>
                                    <option value="email">Send by email</option>
                                    <option value="ftp">FTP/SFTP upload</option>
                                    <option value="webhook">Webhook/API</option>
                                </select>
                            </div>
                        </div>

                        {* Profile summary *}
                        <div x-show="profileId > 0" class="alert alert-info py-1 small">
                            <template x-if="activeProfile">
                                <span>
                                    <strong x-text="activeProfile.name"></strong>
                                    &nbsp;—&nbsp;
                                    <span x-text="activeProfile.export_format.toUpperCase()"></span>
                                    /
                                    <span x-text="activeProfile.export_method"></span>
                                </span>
                            </template>
                        </div>

                        <div class="progress" x-show="loading">
                            <div class="progress-bar progress-bar-striped progress-bar-animated"
                                 role="progressbar"
                                 :style="'width: ' + progress + '%'"
                                 x-text="progress + '%'">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" @click="closeModal()">
                            <i class="material-icons">close</i>
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" :disabled="loading">
                            <i class="material-icons" x-show="!loading">cloud_upload</i>
                            <i class="material-icons drsoft-fr-loading" x-show="loading">hourglass_empty</i>
                            <span x-show="!loading">Start export</span>
                            <span x-show="loading">Exporting...</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

{*
 * Trigger button — standalone x-data so it can be moved to the PrestaShop
 * toolbar without breaking Alpine reactivity.
 * Reads state from $store.bulkExport shared across all components.
 *}
<button
    type="button"
    x-data
    class="btn btn-primary btn-sm drsoft-fr-bulk-export-trigger"
    @click="$store.bulkExport.updateSelection(); $dispatch('open-bulk-modal')"
    :disabled="$store.bulkExport.selectedOrders.length === 0"
    style="margin-left: 5px;">
    <i class="material-icons">cloud_upload</i> Export drSoft.fr Order Exporter
</button>
