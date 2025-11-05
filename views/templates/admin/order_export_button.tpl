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

<div class="card mt-2" id="drsoft-fr-export-panel">
    <div class="card-header">
        <h3 class="card-header-title">
            <i class="material-icons">cloud_upload</i>
            Export drSoft.fr Order Exporter
        </h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info">
                    <strong>Statut d'export:</strong>
                    {if $export_status && $export_status.export_status == 'sent'}
                        <span class="badge badge-success">
                            <i class="material-icons">check_circle</i>
                            Exporté le {$export_status.last_export_date|date_format:"%d/%m/%Y %H:%M"}
                        </span>
                        <br>
                        <small>Nombre d'exports: {$export_status.export_count}</small>
                    {elseif $export_status && $export_status.export_status == 'error'}
                        <span class="badge badge-danger">
                            <i class="material-icons">error</i>
                            Erreur d'export
                        </span>
                        <br>
                        <small class="text-danger">{$export_status.last_error}</small>
                    {else}
                        <span class="badge badge-warning">
                            <i class="material-icons">warning</i>
                            Non exporté
                        </span>
                    {/if}
                </div>

                <div class="form-group">
                    <label for="drsoft-fr-export-format">Format d'export:</label>
                    <select class="form-control" id="drsoft-fr-export-format">
                        <option value="csv">CSV</option>
                        <option value="excel">Excel (XLSX)</option>
                        <option value="xml">XML</option>
                        <option value="json">JSON</option>
                        <option value="template">Template personnalisé</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="drsoft-fr-export-method">Méthode de transmission:</label>
                    <select class="form-control" id="drsoft-fr-export-method">
                        <option value="download">Téléchargement manuel</option>
                        <option value="email">Envoi par email</option>
                        <option value="ftp">Dépôt FTP/SFTP</option>
                        <option value="webhook">Webhook/API</option>
                    </select>
                </div>

                <div class="btn-group btn-group-block">
                    <button type="button" class="btn btn-primary" id="drsoft-fr-export-btn">
                        <i class="material-icons">cloud_upload</i>
                        Exporter cette commande
                    </button>
                    {if $export_status && $export_status.export_status == 'sent'}
                        <button type="button" class="btn btn-outline-secondary" id="drsoft-fr-reset-status-btn">
                            <i class="material-icons">refresh</i>
                            Réinitialiser le statut
                        </button>
                    {/if}
                </div>
            </div>
        </div>

        {if $export_history && count($export_history) > 0}
            <hr>
            <h4>Historique des exports</h4>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Format</th>
                            <th>Méthode</th>
                            <th>Statut</th>
                            <th>Exporté par</th>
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
                                        <span class="badge badge-success">Succès</span>
                                    {else}
                                        <span class="badge badge-danger">Erreur</span>
                                        {if $history.error_message}
                                            <br><small class="text-danger">{$history.error_message}</small>
                                        {/if}
                                    {/if}
                                </td>
                                <td>
                                    {if $history.exported_by}
                                        {$history.exported_by}
                                    {else}
                                        Automatique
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

<script type="text/javascript">
    $(document).ready(function() {
        var orderId = {$id_order|intval};
        var moduleUrl = '{$module_dir}';

        // Export de la commande
        $('#drsoft-fr-export-btn').on('click', function() {
            var format = $('#drsoft-fr-export-format').val();
            var method = $('#drsoft-fr-export-method').val();
            var btn = $(this);

            btn.prop('disabled', true).html('<i class="material-icons">hourglass_empty</i> Export en cours...');

            $.ajax({
                url: '{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}',
                type: 'POST',
                dataType: 'json',
                data: {
                    ajax: true,
                    action: 'exportOrder',
                    id_order: orderId,
                    format: format,
                    method: method
                },
                success: function(response) {
                    if (response.success) {
                        showSuccessMessage(response.message);
                        if (response.download_url) {
                            window.location.href = response.download_url;
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else if (response.needs_confirmation) {
                        if (confirm(response.message)) {
                            // Ré-exporter avec confirmation
                            exportWithConfirmation(orderId, format, method);
                        } else {
                            btn.prop('disabled', false).html('<i class="material-icons">cloud_upload</i> Exporter cette commande');
                        }
                    } else {
                        showErrorMessage(response.message);
                        btn.prop('disabled', false).html('<i class="material-icons">cloud_upload</i> Exporter cette commande');
                    }
                },
                error: function() {
                    showErrorMessage('Erreur lors de l\'export de la commande.');
                    btn.prop('disabled', false).html('<i class="material-icons">cloud_upload</i> Exporter cette commande');
                }
            });
        });

        // Réinitialiser le statut d'export
        $('#drsoft-fr-reset-status-btn').on('click', function() {
            if (!confirm('Êtes-vous sûr de vouloir réinitialiser le statut d\'export de cette commande ?')) {
                return;
            }

            var btn = $(this);
            btn.prop('disabled', true);

            $.ajax({
                url: '{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}',
                type: 'POST',
                dataType: 'json',
                data: {
                    ajax: true,
                    action: 'resetExportStatus',
                    id_order: orderId
                },
                success: function(response) {
                    if (response.success) {
                        showSuccessMessage(response.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showErrorMessage(response.message);
                        btn.prop('disabled', false);
                    }
                },
                error: function() {
                    showErrorMessage('Erreur lors de la réinitialisation du statut.');
                    btn.prop('disabled', false);
                }
            });
        });

        function exportWithConfirmation(orderId, format, method) {
            $.ajax({
                url: '{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}',
                type: 'POST',
                dataType: 'json',
                data: {
                    ajax: true,
                    action: 'exportOrder',
                    id_order: orderId,
                    format: format,
                    method: method,
                    confirm_reexport: 1
                },
                success: function(response) {
                    if (response.success) {
                        showSuccessMessage(response.message);
                        if (response.download_url) {
                            window.location.href = response.download_url;
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        showErrorMessage(response.message);
                    }
                    $('#drsoft-fr-export-btn').prop('disabled', false).html('<i class="material-icons">cloud_upload</i> Exporter cette commande');
                },
                error: function() {
                    showErrorMessage('Erreur lors de l\'export de la commande.');
                    $('#drsoft-fr-export-btn').prop('disabled', false).html('<i class="material-icons">cloud_upload</i> Exporter cette commande');
                }
            });
        }

        function showSuccessMessage(message) {
            $.growl.notice({ title: "Succès", message: message });
        }

        function showErrorMessage(message) {
            $.growl.error({ title: "Erreur", message: message });
        }
    });
</script>
