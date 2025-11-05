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

<!-- Modal for bulk export -->
<div class="modal fade" id="drsoftfrExportModal" tabindex="-1" role="dialog" aria-labelledby="drsoftfrExportModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="drsoftfrExportModalLabel">
                    <i class="material-icons">cloud_upload</i>
                    Export drSoft.fr Order Exporter - Selected orders
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <strong><span id="drsoft-fr-selected-count">0</span></strong> selected order(s)
                </div>

                <div class="form-group">
                    <label for="drsoft-fr-bulk-export-format">Format d'export:</label>
                    <select class="form-control" id="drsoft-fr-bulk-export-format">
                        <option value="csv">CSV</option>
                        <option value="excel">Excel (XLSX)</option>
                        <option value="xml">XML</option>
                        <option value="json">JSON</option>
                        <option value="template">Custom template</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="drsoft-fr-bulk-export-method">Transmission method:</label>
                    <select class="form-control" id="drsoft-fr-bulk-export-method">
                        <option value="download">Manual download</option>
                        <option value="email">Send by email</option>
                        <option value="ftp">FTP/SFTP upload</option>
                        <option value="webhook">Webhook/API</option>
                    </select>
                </div>

                <div id="drsoft-fr-export-progress" class="progress" style="display: none;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                         style="width: 0%;" id="drsoft-fr-progress-bar">0%
                    </div>
                </div>

                <div id="drsoft-fr-export-result" class="alert" style="display: none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="material-icons">close</i>
                    Cancel
                </button>
                <button type="button" class="btn btn-primary" id="drsoft-fr-confirm-bulk-export">
                    <i class="material-icons">cloud_upload</i>
                    Start export
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .drsoft-fr-export-status-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 11px;
        font-weight: bold;
    }

    .drsoft-fr-status-sent {
        background-color: #28a745;
        color: white;
    }

    .drsoft-fr-status-not-sent {
        background-color: #ffc107;
        color: #212529;
    }

    .drsoft-fr-status-error {
        background-color: #dc3545;
        color: white;
    }
</style>

<!-- Button visible directly in the HTML -->
<div id="drsoft-fr-bulk-actions-container" style="position: fixed; top: 100px; right: 20px; z-index: 9999;">
    <button type="button" class="btn btn-primary" id="drsoft-fr-bulk-export-trigger" disabled>
        <i class="material-icons">cloud_upload</i> Export drSoft.fr Order Exporter
    </button>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        // Try to find and move the button in the toolbar
        function moveButton() {
            var selectors = [
                '#order_grid > .btn-group',  // Position of bulk action buttons PS 8.x
                '.page-head-actions',
                '.header-toolbar',
                '#content .page-header-toolbar',
                '.btn-toolbar'
            ];

            for (var i = 0; i < selectors.length; i++) {
                var $target = $(selectors[i]);
                if ($target.length > 0) {
                    // Extract only the button without the container
                    var $btn = $('#drsoft-fr-bulk-export-trigger').detach();
                    $btn.css({
                        'margin-left': '5px'
                    }).addClass('btn-sm');

                    $target.append($btn);
                    $('#drsoft-fr-bulk-actions-container').remove();

                    return true;
                }
            }

            return false;
        }

        // Attempt the move immediately and after 1 second
        setTimeout(function () {
            moveButton();
        }, 500);
        setTimeout(moveButton, 1500);

        // Enable/disable the button according to the selection
        function updateExportButton() {
            var selectors = [
                'input[name="order_orders_bulk[]"]:checked',
                'input[name="orderBox[]"]:checked',
                'input.js-bulk-action-checkbox:checked'
            ];

            var hasSelection = false;
            for (var i = 0; i < selectors.length; i++) {
                if ($(selectors[i]).length > 0) {
                    hasSelection = true;
                    break;
                }
            }

            $('#drsoft-fr-bulk-export-trigger').prop('disabled', !hasSelection);
        }

        // Listen to selection changes
        $(document).on('change', 'input[type="checkbox"]', function () {
            updateExportButton();
        });

        // Initial update
        updateExportButton();

        // Event to open the bulk export modal
        $(document).on('click', '#drsoft-fr-bulk-export-trigger', function () {
            var selectedOrders = [];

            // Retrieve selected orders (compatible with PS 8.x and 1.7.x)
            var selectors = [
                'input[name="order_orders_bulk[]"]:checked',  // PS 8.x
                'input[name="orderBox[]"]:checked',            // PS 1.7.x
                'input.js-bulk-action-checkbox:checked'        // PS 8.x alternatif
            ];

            for (var i = 0; i < selectors.length; i++) {
                $(selectors[i]).each(function () {
                    var value = $(this).val();
                    if (value && selectedOrders.indexOf(value) === -1) {
                        selectedOrders.push(value);
                    }
                });
            }

            if (selectedOrders.length === 0) {
                alert('Please select at least one command.');
                return;
            }

            // Update the counter
            $('#drsoft-fr-selected-count').text(selectedOrders.length);

            // Store selected IDs
            $('#drsoftfrExportModal').data('selected-orders', selectedOrders);

            // Open the modal
            $('#drsoftfrExportModal').modal('show');
        });

        // Event to confirm bulk export
        $('#drsoft-fr-confirm-bulk-export').on('click', function () {
            var selectedOrders = $('#drsoftfrExportModal').data('selected-orders');
            var format = $('#drsoft-fr-bulk-export-format').val();
            var method = $('#drsoft-fr-bulk-export-method').val();
            var btn = $(this);

            // Disable the button and display the progress bar
            btn.prop('disabled', true);
            $('#drsoft-fr-export-progress').show();
            $('#drsoft-fr-export-result').hide();

            $.ajax({
                url: '{$link->getAdminLink("AdminDrSoftFrExport")|escape:"javascript":"UTF-8"}',
                type: 'POST',
                dataType: 'json',
                data: {
                    ajax: true,
                    action: 'exportMultipleOrders',
                    order_ids: selectedOrders,
                    format: format,
                    method: method
                },
                xhr: function () {
                    var xhr = new window.XMLHttpRequest();
                    // Upload progress
                    xhr.upload.addEventListener("progress", function (evt) {
                        if (evt.lengthComputable) {
                            var percentComplete = evt.loaded / evt.total * 100;
                            updateProgress(percentComplete);
                        }
                    }, false);
                    return xhr;
                },
                success: function (response) {
                    updateProgress(100);

                    if (response.success) {
                        $('#drsoft-fr-export-result')
                            .removeClass('alert-danger')
                            .addClass('alert-success')
                            .html('<strong>Success!</strong> ' + response.message)
                            .show();

                        if (response.download_url) {
                            window.location.href = response.download_url;
                        }

                        // Close the modal after 2 seconds and reload the page
                        setTimeout(function () {
                            $('#drsoftfrExportModal').modal('hide');
                            location.reload();
                        }, 2000);
                    } else {
                        $('#drsoft-fr-export-result')
                            .removeClass('alert-success')
                            .addClass('alert-danger')
                            .html('<strong>Error!</strong> ' + response.message)
                            .show();
                        btn.prop('disabled', false);
                    }
                },
                error: function () {
                    $('#drsoft-fr-export-result')
                        .removeClass('alert-success')
                        .addClass('alert-danger')
                        .html('<strong>Error!</strong> An error occurred during export.')
                        .show();
                    btn.prop('disabled', false);
                }
            });
        });

        function updateProgress(percent) {
            $('#drsoft-fr-progress-bar')
                .css('width', percent + '%')
                .text(Math.round(percent) + '%');
        }

        // Reset the modal when closing
        $('#drsoftfrExportModal').on('hidden.bs.modal', function () {
            $('#drsoft-fr-confirm-bulk-export').prop('disabled', false);
            $('#drsoft-fr-export-progress').hide();
            $('#drsoft-fr-export-result').hide();
            $('#drsoft-fr-progress-bar').css('width', '0%').text('0%');
        });
    });
</script>
