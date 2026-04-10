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
                            <span x-show="parseInt(profile.is_default) === 1" class="badge badge-success">
                                {l s='Yes' mod='drsoftfrorderexporter'}
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-default btn-xs" @click="editProfile(profile)">
                                <i class="icon-pencil"></i>
                                {l s='Edit' mod='drsoftfrorderexporter'}
                            </button>
                            <button type="button" class="btn btn-danger btn-xs"
                                    @click="deleteProfile(profile.id_export_profile)">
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

            {* ── CSV configuration (shown only when format = csv) ── *}
            <div x-show="form.export_format === 'csv'"
                 class="drsoft:border drsoft:border-blue-200 drsoft:rounded-lg drsoft:p-4 drsoft:mb-4 drsoft:bg-blue-50">

                <p class="drsoft:text-sm drsoft:font-semibold drsoft:text-blue-800 drsoft:mb-3">
                    <i class="icon-cog"></i>
                    {l s='CSV configuration' mod='drsoftfrorderexporter'}
                </p>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group drsoft:mb-0">
                            <label class="drsoft:text-sm">{l s='Field separator' mod='drsoftfrorderexporter'}</label>
                            <select class="form-control input-sm" x-model="form.csvDelimiter">
                                <option value=";">{l s='Semicolon (;) — recommended for Excel FR/DE' mod='drsoftfrorderexporter'}</option>
                                <option value=",">{l s='Comma (,) — standard CSV' mod='drsoftfrorderexporter'}</option>
                                <option value="&#9;">{l s='Tab — TSV format' mod='drsoftfrorderexporter'}</option>
                                <option value="|">{l s='Pipe (|)' mod='drsoftfrorderexporter'}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group drsoft:mb-0">
                            <label class="drsoft:text-sm">{l s='Line ending' mod='drsoftfrorderexporter'}</label>
                            <select class="form-control input-sm" x-model="form.csvLineEnding">
                                <option value="\n">{l s='LF (\n) — Linux / Mac' mod='drsoftfrorderexporter'}</option>
                                <option value="\r\n">{l s='CRLF (\r\n) — Windows' mod='drsoftfrorderexporter'}</option>
                                <option value="\r">{l s='CR (\r) — old Mac' mod='drsoftfrorderexporter'}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {* ── Row mode (CSV + Excel only) ── *}
            <div x-show="['csv', 'excel'].includes(form.export_format)"
                 class="drsoft:border drsoft:border-indigo-200 drsoft:rounded-lg drsoft:p-4 drsoft:mb-4 drsoft:bg-indigo-50">

                <p class="drsoft:text-sm drsoft:font-semibold drsoft:text-indigo-800 drsoft:mb-3">
                    <i class="icon-table"></i>
                    {l s='Row mode' mod='drsoftfrorderexporter'}
                </p>

                <div class="drsoft:flex drsoft:flex-col drsoft:gap-2 drsoft:mb-3">

                    <label class="drsoft:flex drsoft:items-start drsoft:gap-2 drsoft:cursor-pointer">
                        <input type="radio" x-model="form.rowMode" value="per_product"
                               class="drsoft:mt-1 drsoft:shrink-0">
                        <span>
                            <span class="drsoft:text-sm drsoft:font-medium">
                                {l s='One row per product (default)' mod='drsoftfrorderexporter'}
                            </span>
                            <br>
                            <span class="drsoft:text-xs drsoft:text-gray-500">
                                {l s='Each product line of an order becomes a separate row. Ideal for stock or supplier reorders.' mod='drsoftfrorderexporter'}
                            </span>
                        </span>
                    </label>

                    <label class="drsoft:flex drsoft:items-start drsoft:gap-2 drsoft:cursor-pointer">
                        <input type="radio" x-model="form.rowMode" value="per_order"
                               class="drsoft:mt-1 drsoft:shrink-0">
                        <span>
                            <span class="drsoft:text-sm drsoft:font-medium">
                                {l s='One row per order' mod='drsoftfrorderexporter'}
                            </span>
                            <br>
                            <span class="drsoft:text-xs drsoft:text-gray-500">
                                {l s='One row per order; product fields are aggregated. Ideal for shipping software (Sendcloud, ShipStation…).' mod='drsoftfrorderexporter'}
                            </span>
                        </span>
                    </label>

                </div>

                {* Aggregate separator — visible only in per_order mode *}
                <div x-show="form.rowMode === 'per_order'" class="drsoft:mt-2">
                    <label class="drsoft:text-sm drsoft:mb-1 drsoft:block">
                        {l s='Product field separator' mod='drsoftfrorderexporter'}
                    </label>
                    <input type="text"
                           class="form-control input-sm drsoft:max-w-xs"
                           x-model="form.aggregateSeparator"
                           placeholder=" | ">
                    <p class="text-muted small drsoft:mt-1">
                        {l s='Used to join multiple product values in a single cell (e.g. "Product A | Product B").' mod='drsoftfrorderexporter'}
                    </p>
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

            {* ── Column selection ── *}
            <div class="form-group">

                {* Header: title + counter + global buttons *}
                <div class="drsoft:flex drsoft:items-center drsoft:justify-between drsoft:flex-wrap drsoft:gap-2 drsoft:mb-3">
                    <div class="drsoft:flex drsoft:items-center drsoft:gap-3">
                        <label class="drsoft:mb-0 drsoft:font-semibold">
                            {l s='Columns to export' mod='drsoftfrorderexporter'}
                            <span class="text-danger">*</span>
                        </label>
                        <span class="drsoft:inline-flex drsoft:items-center drsoft:px-2 drsoft:py-0.5 drsoft:rounded-full drsoft:text-xs drsoft:font-bold drsoft:transition-colors"
                              :class="form.columns.length === 0
                                ? 'drsoft:bg-red-100 drsoft:text-red-700'
                                : 'drsoft:bg-green-100 drsoft:text-green-800'"
                              x-text="form.columns.length + ' / ' + (availableFields.length + form.customColumns.length) + ' {l s='selected' mod='drsoftfrorderexporter'}'">
                        </span>
                    </div>
                    <div class="drsoft:flex drsoft:gap-1">
                        <button type="button" class="btn btn-xs btn-default" @click="selectAllColumns()">
                            <i class="icon-check-square-o"></i>
                            {l s='Select all' mod='drsoftfrorderexporter'}
                        </button>
                        <button type="button" class="btn btn-xs btn-default" @click="deselectAllColumns()">
                            <i class="icon-square-o"></i>
                            {l s='Deselect all' mod='drsoftfrorderexporter'}
                        </button>
                    </div>
                </div>

                <p class="text-muted small drsoft:mb-3">
                    {l s='Check the fields to include. Use the order panel below to reorder. Optionally override the column header name.' mod='drsoftfrorderexporter'}
                </p>

                {* Category groups *}
                <div class="drsoft:flex drsoft:flex-col drsoft:gap-3">

                    <template x-for="(fields, category) in fieldsByCategory" :key="category">
                        <div class="drsoft:border drsoft:border-gray-200 drsoft:rounded-lg drsoft:overflow-hidden">

                            {* Category header *}
                            <div class="drsoft:flex drsoft:items-center drsoft:gap-2 drsoft:px-3 drsoft:py-2 drsoft:bg-gray-50 drsoft:border-b drsoft:border-gray-200">
                                <span class="drsoft:flex-1 drsoft:text-xs drsoft:font-bold drsoft:uppercase drsoft:tracking-wider drsoft:text-gray-500"
                                      x-text="category">
                                </span>
                                <span class="drsoft:text-xs drsoft:text-gray-400 drsoft:tabular-nums"
                                      x-text="countSelectedInCategory(fields) + ' / ' + fields.length">
                                </span>
                                <div class="drsoft:flex drsoft:gap-2 drsoft:border-l drsoft:border-gray-300 drsoft:pl-2">
                                    <button type="button"
                                            class="drsoft:text-xs drsoft:text-blue-600 drsoft:hover:underline drsoft:bg-transparent drsoft:border-0 drsoft:p-0 drsoft:cursor-pointer"
                                            @click="selectCategory(fields)">
                                        {l s='All' mod='drsoftfrorderexporter'}
                                    </button>
                                    <button type="button"
                                            class="drsoft:text-xs drsoft:text-blue-600 drsoft:hover:underline drsoft:bg-transparent drsoft:border-0 drsoft:p-0 drsoft:cursor-pointer"
                                            @click="deselectCategory(fields)">
                                        {l s='None' mod='drsoftfrorderexporter'}
                                    </button>
                                </div>
                            </div>

                            {* 2-col grid of field cards *}
                            <div class="drsoft:grid drsoft:grid-cols-1 md:drsoft:grid-cols-2 drsoft:divide-y drsoft:divide-gray-100">
                                <template x-for="field in fields" :key="field.key">
                                    <div class="drsoft:p-3 drsoft:cursor-pointer drsoft:transition-colors drsoft:border-l-4"
                                         :class="isSelected(field.key)
                                             ? 'drsoft:bg-green-50 drsoft:border-l-green-500'
                                             : 'drsoft:bg-white drsoft:border-l-transparent drsoft:hover:bg-slate-50'"
                                         @click.self="toggleColumn(field.key)">

                                        {* Checkbox + label + order badge *}
                                        <div class="drsoft:flex drsoft:items-start drsoft:gap-2">
                                            <input type="checkbox"
                                                   class="drsoft:mt-1 drsoft:shrink-0 drsoft:cursor-pointer"
                                                   :id="'col_' + field.key"
                                                   :checked="isSelected(field.key)"
                                                   @change="toggleColumn(field.key)">

                                            <label class="drsoft:flex-1 drsoft:cursor-pointer drsoft:mb-0 drsoft:flex drsoft:flex-col drsoft:gap-0.5"
                                                   :for="'col_' + field.key">
                                                <span class="drsoft:text-sm drsoft:font-medium drsoft:leading-tight"
                                                      x-text="field.label">
                                                </span>
                                                <span class="drsoft:text-xs drsoft:font-mono drsoft:text-gray-400"
                                                      x-text="field.key">
                                                </span>
                                            </label>

                                            <span x-show="isSelected(field.key)"
                                                  class="drsoft:shrink-0 drsoft:inline-flex drsoft:items-center drsoft:justify-center drsoft:w-5 drsoft:h-5 drsoft:rounded-full drsoft:bg-green-500 drsoft:text-white drsoft:text-xs drsoft:font-bold"
                                                  x-text="form.columns.indexOf(field.key) + 1">
                                            </span>
                                        </div>

                                        {* Custom header input *}
                                        <div x-show="isSelected(field.key)"
                                             class="drsoft:mt-2 drsoft:pl-6">
                                            <input type="text"
                                                   class="form-control input-sm"
                                                   :placeholder="'{l s='Custom header (default: ' mod='drsoftfrorderexporter'}' + field.label + ')'"
                                                   :value="getCustomLabel(field.key)"
                                                   @input="setCustomLabel(field.key, $event.target.value)"
                                                   @click.stop>
                                        </div>

                                    </div>
                                </template>
                            </div>

                        </div>
                    </template>

                </div>

                <div class="alert alert-warning drsoft:mt-3"
                     x-show="form.columns.filter(k => !k.startsWith('__custom_')).length === 0 && form.customColumns.length === 0">
                    <i class="icon-warning-sign"></i>
                    {l s='Please select at least one column.' mod='drsoftfrorderexporter'}
                </div>
            </div>

            {* ── Advanced custom columns ── *}
            <div class="form-group">

                {* Header: title + buttons *}
                <div class="drsoft:flex drsoft:items-center drsoft:justify-between drsoft:flex-wrap drsoft:gap-2 drsoft:mb-2">
                    <label class="drsoft:mb-0 drsoft:font-semibold">
                        {l s='Advanced custom columns' mod='drsoftfrorderexporter'}
                    </label>
                    <div class="drsoft:flex drsoft:gap-1">
                        {* CSV template import *}
                        <button type="button" class="btn btn-xs btn-default"
                                @click="$refs.csvTemplateInput.click()"
                                title="{l s='Import column names from a CSV file (first row = headers)' mod='drsoftfrorderexporter'}">
                            <i class="icon-upload"></i>
                            {l s='Import CSV template' mod='drsoftfrorderexporter'}
                        </button>
                        <input type="file" x-ref="csvTemplateInput" accept=".csv" class="drsoft:hidden"
                               @change="importCsvTemplate($event.target.files[0]); $event.target.value=''">
                        <button type="button" class="btn btn-xs btn-default" @click="addCustomColumn()">
                            <i class="icon-plus"></i>
                            {l s='Add column' mod='drsoftfrorderexporter'}
                        </button>
                    </div>
                </div>

                <p class="text-muted small drsoft:mb-3">
                    {l s='Add columns with fixed values, mapped PS fields, concatenations, fallbacks, or date expressions. Import a CSV template to pre-fill column headers.' mod='drsoftfrorderexporter'}
                </p>

                <template x-if="form.customColumns.length > 0">
                    <div class="drsoft:flex drsoft:flex-col drsoft:gap-3">
                        <template x-for="(col, idx) in form.customColumns" :key="idx">
                            <div class="drsoft:border drsoft:border-amber-200 drsoft:rounded-lg drsoft:p-3 drsoft:bg-amber-50">

                                {* Row 1: label + type + delete *}
                                <div class="drsoft:flex drsoft:items-end drsoft:gap-2 drsoft:mb-2 drsoft:flex-wrap">

                                    <div class="drsoft:flex-1 drsoft:min-w-[140px]">
                                        <label class="drsoft:text-xs drsoft:font-medium drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                            {l s='Column header' mod='drsoftfrorderexporter'} <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control input-sm"
                                               x-model="form.customColumns[idx].label"
                                               placeholder="{l s='e.g. Supplier Code' mod='drsoftfrorderexporter'}">
                                    </div>

                                    <div class="drsoft:flex-1 drsoft:min-w-[140px]">
                                        <label class="drsoft:text-xs drsoft:font-medium drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                            {l s='Type' mod='drsoftfrorderexporter'}
                                        </label>
                                        <select class="form-control input-sm"
                                                :value="form.customColumns[idx].type || 'fixed'"
                                                @change="setCustomColumnType(idx, $event.target.value)">
                                            <option value="fixed">{l s='Fixed value' mod='drsoftfrorderexporter'}</option>
                                            <option value="field">{l s='PS field' mod='drsoftfrorderexporter'}</option>
                                            <option value="concat">{l s='Concatenation' mod='drsoftfrorderexporter'}</option>
                                            <option value="fallback">{l s='Fallback' mod='drsoftfrorderexporter'}</option>
                                            <option value="date">{l s='Date expression' mod='drsoftfrorderexporter'}</option>
                                        </select>
                                    </div>

                                    <div class="drsoft:shrink-0">
                                        <button type="button" class="btn btn-danger btn-xs"
                                                @click="removeCustomColumn(idx)">
                                            <i class="icon-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                {* Row 2: type-specific configuration *}

                                {* fixed *}
                                <div x-show="(form.customColumns[idx].type || 'fixed') === 'fixed'">
                                    <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                        {l s='Fixed value' mod='drsoftfrorderexporter'}
                                    </label>
                                    <input type="text"
                                           class="form-control input-sm"
                                           x-model="form.customColumns[idx].value"
                                           placeholder="{l s='e.g. SUPPLIER_001' mod='drsoftfrorderexporter'}">
                                </div>

                                {* field *}
                                <div x-show="form.customColumns[idx].type === 'field'">
                                    <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                        {l s='PrestaShop field' mod='drsoftfrorderexporter'} <span
                                                class="text-danger">*</span>
                                    </label>
                                    <select class="form-control input-sm" x-model="form.customColumns[idx].field">
                                        <option value="">{l s='— Select a field —' mod='drsoftfrorderexporter'}</option>
                                        <template x-for="(fields, category) in fieldsByCategory" :key="category">
                                            <optgroup :label="category">
                                                <template x-for="f in fields" :key="f.key">
                                                    <option :value="f.key" x-text="f.label"></option>
                                                </template>
                                            </optgroup>
                                        </template>
                                    </select>
                                </div>

                                {* concat *}
                                <div x-show="form.customColumns[idx].type === 'concat'">
                                    <div class="drsoft:flex drsoft:gap-2 drsoft:flex-wrap drsoft:mb-2">
                                        <div class="drsoft:flex-1 drsoft:min-w-[200px]">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Fields to concatenate (in order)' mod='drsoftfrorderexporter'}
                                                <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control input-sm" multiple size="4"
                                                    @change="form.customColumns[idx].fields = Array.from($event.target.selectedOptions).map(o => o.value)">
                                                <template x-for="(fields, category) in fieldsByCategory"
                                                          :key="category">
                                                    <optgroup :label="category">
                                                        <template x-for="f in fields" :key="f.key">
                                                            <option :value="f.key" x-text="f.label"
                                                                    :selected="(form.customColumns[idx].fields || []).includes(f.key)">
                                                            </option>
                                                        </template>
                                                    </optgroup>
                                                </template>
                                            </select>
                                            <p class="text-muted" style="font-size:11px;margin-top:3px">
                                                {l s='Ctrl+click or Cmd+click to select multiple fields.' mod='drsoftfrorderexporter'}
                                            </p>
                                        </div>
                                        <div class="drsoft:shrink-0" style="min-width:120px">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Separator' mod='drsoftfrorderexporter'}
                                            </label>
                                            <input type="text"
                                                   class="form-control input-sm"
                                                   x-model="form.customColumns[idx].separator"
                                                   placeholder=" ">
                                        </div>
                                    </div>
                                </div>

                                {* fallback *}
                                <div x-show="form.customColumns[idx].type === 'fallback'">
                                    <div class="drsoft:flex drsoft:gap-2 drsoft:flex-wrap">
                                        <div class="drsoft:flex-1 drsoft:min-w-[140px]">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Primary field' mod='drsoftfrorderexporter'} <span
                                                        class="text-danger">*</span>
                                            </label>
                                            <select class="form-control input-sm"
                                                    x-model="form.customColumns[idx].primary">
                                                <option value="">{l s='— Select —' mod='drsoftfrorderexporter'}</option>
                                                <template x-for="(fields, category) in fieldsByCategory"
                                                          :key="category">
                                                    <optgroup :label="category">
                                                        <template x-for="f in fields" :key="f.key">
                                                            <option :value="f.key" x-text="f.label"></option>
                                                        </template>
                                                    </optgroup>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="drsoft:flex-1 drsoft:min-w-[140px]">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Fallback field (if primary is empty)' mod='drsoftfrorderexporter'}
                                                <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control input-sm"
                                                    x-model="form.customColumns[idx].fallback">
                                                <option value="">{l s='— Select —' mod='drsoftfrorderexporter'}</option>
                                                <template x-for="(fields, category) in fieldsByCategory"
                                                          :key="category">
                                                    <optgroup :label="category">
                                                        <template x-for="f in fields" :key="f.key">
                                                            <option :value="f.key" x-text="f.label"></option>
                                                        </template>
                                                    </optgroup>
                                                </template>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                {* date *}
                                <div x-show="form.customColumns[idx].type === 'date'">
                                    <div class="drsoft:flex drsoft:gap-2 drsoft:flex-wrap">
                                        <div class="drsoft:flex-1 drsoft:min-w-[140px]">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Date format (PHP)' mod='drsoftfrorderexporter'} <span
                                                        class="text-danger">*</span>
                                            </label>
                                            <input type="text"
                                                   class="form-control input-sm"
                                                   x-model="form.customColumns[idx].format"
                                                   placeholder="Y-m-d">
                                            <p class="text-muted" style="font-size:11px;margin-top:3px">
                                                {l s='e.g. Y-m-d, d/m/Y, d/m/Y H:i' mod='drsoftfrorderexporter'}
                                            </p>
                                        </div>
                                        <div class="drsoft:shrink-0" style="min-width:120px">
                                            <label class="drsoft:text-xs drsoft:text-gray-600 drsoft:mb-0.5 drsoft:block">
                                                {l s='Offset (days)' mod='drsoftfrorderexporter'}
                                            </label>
                                            <input type="number"
                                                   class="form-control input-sm"
                                                   x-model.number="form.customColumns[idx].offset_days"
                                                   min="0" step="1" placeholder="0">
                                            <p class="text-muted" style="font-size:11px;margin-top:3px">
                                                {l s='0 = today, 3 = today + 3 days' mod='drsoftfrorderexporter'}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </template>
                    </div>
                </template>

            </div>

            {* ── Column order ── *}
            <div class="form-group" x-show="form.columns.length > 0">

                <div class="drsoft:flex drsoft:items-center drsoft:gap-2 drsoft:mb-2">
                    <label class="drsoft:mb-0 drsoft:font-semibold">
                        {l s='Column order' mod='drsoftfrorderexporter'}
                    </label>
                    <span class="text-muted small">
                        {l s='Use the arrows to reorder the columns in the exported file.' mod='drsoftfrorderexporter'}
                    </span>
                </div>

                <div class="drsoft:border drsoft:border-gray-200 drsoft:rounded-lg drsoft:overflow-hidden">
                    <template x-for="(key, idx) in form.columns" :key="key">
                        <div class="drsoft:flex drsoft:items-center drsoft:gap-2 drsoft:px-3 drsoft:py-2 drsoft:border-b drsoft:border-gray-100 drsoft:last:border-0"
                             :class="key.startsWith('__custom_')
                                 ? 'drsoft:bg-amber-50'
                                 : 'drsoft:bg-white'">

                            {* Position badge *}
                            <span class="drsoft:shrink-0 drsoft:inline-flex drsoft:items-center drsoft:justify-center drsoft:w-6 drsoft:h-6 drsoft:rounded-full drsoft:bg-gray-200 drsoft:text-gray-600 drsoft:text-xs drsoft:font-bold"
                                  x-text="idx + 1">
                            </span>

                            {* Column name *}
                            <span class="drsoft:flex-1 drsoft:text-sm" x-text="getColumnDisplayName(key)"></span>

                            {* Custom column type badge *}
                            <span x-show="key.startsWith('__custom_')"
                                  class="drsoft:text-xs drsoft:px-1.5 drsoft:py-0.5 drsoft:rounded drsoft:bg-amber-200 drsoft:text-amber-800 drsoft:font-medium"
                                  x-text="(function(k){
                                      const idx = parseInt(k.slice(9), 10);
                                      const col = form.customColumns[idx];
                                      return col ? (col.type || 'fixed') : 'custom';
                                  })(key)">
                            </span>

                            {* Reorder buttons *}
                            <div class="drsoft:flex drsoft:gap-1 drsoft:shrink-0">
                                <button type="button"
                                        class="btn btn-xs btn-default"
                                        :disabled="idx === 0"
                                        @click="moveColumnUp(idx)"
                                        title="{l s='Move up' mod='drsoftfrorderexporter'}">
                                    <i class="icon-arrow-up"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-xs btn-default"
                                        :disabled="idx === form.columns.length - 1"
                                        @click="moveColumnDown(idx)"
                                        title="{l s='Move down' mod='drsoftfrorderexporter'}">
                                    <i class="icon-arrow-down"></i>
                                </button>
                            </div>

                        </div>
                    </template>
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
