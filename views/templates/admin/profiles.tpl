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

<script>
window.drsoftfrAvailableFields = {$available_fields|json_encode nofilter};
</script>

<div class="panel" id="drsoft-fr-profiles-panel"
     x-data="profileManager('{$ajax_url|escape:'javascript':'UTF-8'}', window.drsoftfrAvailableFields)">

    <div class="panel-heading">
        <i class="icon-list-alt"></i>
        {l s='Export profiles' mod='drsoftfrorderexporter'}
    </div>

    <div class="panel-body">

        {* ── Profile list ── *}
        <div x-show="!showForm">

            <p class="text-muted">
                {l s='Create reusable profiles to export only the columns you need, with custom column names.' mod='drsoftfrorderexporter'}
            </p>

            <button type="button" class="btn btn-primary btn-sm mb-3" @click="newProfile()">
                <i class="icon-plus"></i>
                {l s='New profile' mod='drsoftfrorderexporter'}
            </button>

            <template x-if="profiles.length === 0">
                <div class="alert alert-info">
                    {l s='No profile created yet.' mod='drsoftfrorderexporter'}
                </div>
            </template>

            <table class="table table-striped" x-show="profiles.length > 0">
                <thead>
                    <tr>
                        <th>{l s='Name' mod='drsoftfrorderexporter'}</th>
                        <th>{l s='Format' mod='drsoftfrorderexporter'}</th>
                        <th>{l s='Method' mod='drsoftfrorderexporter'}</th>
                        <th>{l s='Columns' mod='drsoftfrorderexporter'}</th>
                        <th>{l s='Default' mod='drsoftfrorderexporter'}</th>
                        <th>{l s='Actions' mod='drsoftfrorderexporter'}</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="profile in profiles" :key="profile.id_export_profile">
                        <tr>
                            <td x-text="profile.name"></td>
                            <td>
                                <span class="badge badge-info" x-text="profile.export_format.toUpperCase()"></span>
                            </td>
                            <td x-text="profile.export_method"></td>
                            <td>
                                <span class="badge badge-secondary"
                                      x-text="parseColumns(profile.columns).length + ' {l s='col.' mod='drsoftfrorderexporter'}'">
                                </span>
                            </td>
                            <td>
                                <span x-show="profile.is_default == 1" class="badge badge-success">
                                    {l s='Yes' mod='drsoftfrorderexporter'}
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-default btn-xs" @click="editProfile(profile)">
                                    <i class="icon-pencil"></i>
                                    {l s='Edit' mod='drsoftfrorderexporter'}
                                </button>
                                <button type="button" class="btn btn-danger btn-xs" @click="deleteProfile(profile.id_export_profile)">
                                    <i class="icon-trash"></i>
                                    {l s='Delete' mod='drsoftfrorderexporter'}
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {* ── Profile form ── *}
        <div x-show="showForm">

            <h4 x-text="editingId ? '{l s='Edit profile' mod='drsoftfrorderexporter'}' : '{l s='New profile' mod='drsoftfrorderexporter'}'"></h4>
            <hr>

            {* Name *}
            <div class="form-group">
                <label>{l s='Profile name' mod='drsoftfrorderexporter'} <span class="text-danger">*</span></label>
                <input type="text" class="form-control" x-model="form.name"
                       placeholder="{l s='e.g. Supplier Dupont (CSV)' mod='drsoftfrorderexporter'}">
            </div>

            {* Format + Method *}
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>{l s='Export format' mod='drsoftfrorderexporter'}</label>
                        <select class="form-control" x-model="form.export_format">
                            <option value="csv">CSV</option>
                            <option value="excel">Excel (XLSX)</option>
                            <option value="xml">XML</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>{l s='Transmission method' mod='drsoftfrorderexporter'}</label>
                        <select class="form-control" x-model="form.export_method">
                            <option value="download">{l s='Manual download' mod='drsoftfrorderexporter'}</option>
                            <option value="email">{l s='Send by email' mod='drsoftfrorderexporter'}</option>
                            <option value="ftp">{l s='FTP/SFTP upload' mod='drsoftfrorderexporter'}</option>
                            <option value="webhook">{l s='Webhook/API' mod='drsoftfrorderexporter'}</option>
                        </select>
                    </div>
                </div>
            </div>

            {* Default toggle *}
            <div class="form-group">
                <div class="checkbox">
                    <label>
                        <input type="checkbox" x-model="form.is_default">
                        {l s='Set as default profile' mod='drsoftfrorderexporter'}
                    </label>
                </div>
            </div>

            {* Column selection *}
            <div class="form-group">
                <label>{l s='Columns to export' mod='drsoftfrorderexporter'} <span class="text-danger">*</span></label>
                <p class="text-muted small">
                    {l s='Check the fields to include. Drag to reorder. Optionally override the column name.' mod='drsoftfrorderexporter'}
                </p>

                <div class="drsoft-fr-columns-selector">

                    {* Group by category *}
                    <template x-for="(fields, category) in fieldsByCategory" :key="category">
                        <div class="drsoft-fr-column-group mb-3">
                            <div class="drsoft-fr-column-group-title text-uppercase text-muted small mb-1"
                                 x-text="category">
                            </div>

                            <template x-for="field in fields" :key="field.key">
                                <div class="drsoft-fr-column-row"
                                     :class="{ 'drsoft-fr-column-row--selected': isSelected(field.key) }">

                                    <div class="drsoft-fr-column-row-check">
                                        <input type="checkbox"
                                               :id="'col_' + field.key"
                                               :checked="isSelected(field.key)"
                                               @change="toggleColumn(field.key)">
                                    </div>

                                    <div class="drsoft-fr-column-row-label">
                                        <label :for="'col_' + field.key" x-text="field.label"></label>
                                        <small class="text-muted" x-text="field.key"></small>
                                    </div>

                                    <div class="drsoft-fr-column-row-custom" x-show="isSelected(field.key)">
                                        <input type="text"
                                               class="form-control input-sm"
                                               :placeholder="field.label"
                                               :value="getCustomLabel(field.key)"
                                               @input="setCustomLabel(field.key, $event.target.value)"
                                               :title="'{l s='Custom column name (leave blank to keep default)' mod='drsoftfrorderexporter'}'">
                                    </div>

                                </div>
                            </template>
                        </div>
                    </template>

                </div>

                <div class="alert alert-warning mt-2" x-show="form.columns.length === 0">
                    {l s='Please select at least one column.' mod='drsoftfrorderexporter'}
                </div>
            </div>

            {* Form actions *}
            <div class="btn-group">
                <button type="button" class="btn btn-primary" @click="saveProfile()" :disabled="saving">
                    <i class="icon-save" x-show="!saving"></i>
                    <i class="icon-spinner icon-spin" x-show="saving"></i>
                    <span x-text="saving ? '{l s='Saving...' mod='drsoftfrorderexporter'}' : '{l s='Save profile' mod='drsoftfrorderexporter'}'"></span>
                </button>
                <button type="button" class="btn btn-default" @click="cancelForm()">
                    <i class="icon-times"></i>
                    {l s='Cancel' mod='drsoftfrorderexporter'}
                </button>
            </div>

        </div>

    </div>
</div>
