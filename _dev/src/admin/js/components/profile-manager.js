import Alpine from 'alpinejs';

/**
 * profileManager — export profile CRUD panel (module config page).
 *
 * Manages the full profile lifecycle: list, create, edit, delete.
 *
 * Features:
 *  - Column selection grouped by category with optional custom labels
 *  - Column reordering (↑ / ↓)
 *  - Custom columns with a fixed value (appended as __custom_N in the columns array)
 *  - CSV-specific configuration: separator and line ending
 *  - Row mode: per_product (default) or per_order with configurable aggregate separator
 *
 * @param {string} ajaxUrl        - Admin controller AJAX URL
 * @param {Array}  availableFields - Array of {key, label, category} from ExportFieldEnum
 */
Alpine.data('profileManager', (ajaxUrl, availableFields) => ({
  ajaxUrl,
  availableFields,

  // List view
  profiles: [],

  // Form view
  showForm: false,
  saving: false,
  editingId: null,

  form: {
    name: '',
    export_format: 'csv',
    export_method: 'download',
    is_default: false,
    /** Ordered array of column keys (ExportFieldEnum values + '__custom_N'). */
    columns: [],
    /** { [key]: string } — custom header label for regular columns. */
    customLabels: {},
    /**
     * Custom columns. Each entry:
     * {label, type, value, field, fields, separator, primary, fallback, format, offset_days}
     * type: 'fixed' | 'field' | 'concat' | 'fallback' | 'date'
     */
    customColumns: [],
    /** CSV-specific options. */
    csvDelimiter: ';',
    csvLineEnding: '\n',
    /** Row mode (CSV + Excel only). */
    rowMode: 'per_product',
    aggregateSeparator: ' | ',
  },

  // ── Computed ──────────────────────────────────────────────────────────────

  get fieldsByCategory() {
    return this.availableFields.reduce((acc, field) => {
      const cat = field.category || 'Other';
      if (!acc[cat]) acc[cat] = [];
      acc[cat].push(field);
      return acc;
    }, {});
  },

  // ── Lifecycle ─────────────────────────────────────────────────────────────

  async init() {
    await this.fetchProfiles();
  },

  // ── Profile list ──────────────────────────────────────────────────────────

  async fetchProfiles() {
    try {
      const params = new URLSearchParams({ ajax: '1', action: 'getProfiles' });
      const response = await fetch(`${this.ajaxUrl}&${params}`);
      const data = await response.json();
      this.profiles = data.success ? data.profiles : [];
    } catch {
      DrSoftFrExport.showError('Failed to load profiles.');
    }
  },

  parseColumns(json) {
    try {
      return JSON.parse(json) || [];
    } catch {
      return [];
    }
  },

  // ── Form helpers ──────────────────────────────────────────────────────────

  newProfile() {
    this.editingId = null;
    this.form = {
      name: '',
      export_format: 'csv',
      export_method: 'download',
      is_default: false,
      columns: [],
      customLabels: {},
      customColumns: [],
      csvDelimiter: ';',
      csvLineEnding: '\n',
      rowMode: 'per_product',
      aggregateSeparator: ' | ',
    };
    this.showForm = true;
  },

  /** Return a blank custom column with all fields initialized. */
  blankCustomColumn(label = '') {
    return {
      label,
      type: 'fixed',
      // fixed
      value: '',
      // field
      field: '',
      // concat
      fields: [],
      separator: ' ',
      // fallback
      primary: '',
      fallback: '',
      // date
      format: 'Y-m-d',
      offset_days: 0,
    };
  },

  /** Change the type of a custom column, resetting type-specific fields. */
  setCustomColumnType(idx, type) {
    const col = this.form.customColumns[idx];
    if (!col) return;
    col.type = type;
    // Reset type-specific fields to avoid stale values being serialized
    col.value = '';
    col.field = '';
    col.fields = [];
    col.separator = ' ';
    col.primary = '';
    col.fallback = '';
    col.format = 'Y-m-d';
    col.offset_days = 0;
  },

  editProfile(profile) {
    this.editingId = profile.id_export_profile;

    const cols = this.parseColumns(profile.columns);
    let labels = {};
    try {
      labels = JSON.parse(profile.column_labels || '{}') || {};
    } catch {
      labels = {};
    }

    let opts = {};
    try {
      opts = JSON.parse(profile.options || '{}') || {};
    } catch {
      opts = {};
    }

    this.form = {
      name: profile.name,
      export_format: profile.export_format,
      export_method: profile.export_method,
      is_default: parseInt(profile.is_default || '') === 1,
      columns: cols,
      customLabels: labels,
      customColumns: (opts.custom_columns || []).map((c) => ({
        ...this.blankCustomColumn(c.label || ''),
        ...c,
      })),
      csvDelimiter: opts.delimiter || ';',
      csvLineEnding: opts.line_ending || '\n',
      rowMode: opts.row_mode || 'per_product',
      aggregateSeparator: opts.aggregate_separator || ' | ',
    };
    this.showForm = true;
  },

  cancelForm() {
    this.showForm = false;
    this.editingId = null;
  },

  // ── Column selection ──────────────────────────────────────────────────────

  isSelected(key) {
    return this.form.columns.includes(key);
  },

  toggleColumn(key) {
    const idx = this.form.columns.indexOf(key);
    if (idx === -1) {
      this.form.columns.push(key);
    } else {
      this.form.columns.splice(idx, 1);
      delete this.form.customLabels[key];
    }
  },

  countSelectedInCategory(fields) {
    return fields.filter((f) => this.form.columns.includes(f.key)).length;
  },

  selectCategory(fields) {
    fields.forEach((f) => {
      if (!this.form.columns.includes(f.key)) this.form.columns.push(f.key);
    });
  },

  deselectCategory(fields) {
    fields.forEach((f) => {
      const idx = this.form.columns.indexOf(f.key);
      if (idx !== -1) {
        this.form.columns.splice(idx, 1);
        delete this.form.customLabels[f.key];
      }
    });
  },

  selectAllColumns() {
    this.form.columns = this.availableFields.map((f) => f.key);
  },

  deselectAllColumns() {
    this.form.columns = [];
    this.form.customLabels = {};
  },

  getCustomLabel(key) {
    return this.form.customLabels[key] || '';
  },

  setCustomLabel(key, value) {
    if (value.trim()) {
      this.form.customLabels[key] = value.trim();
    } else {
      delete this.form.customLabels[key];
    }
  },

  // ── Column reordering ─────────────────────────────────────────────────────

  /**
   * Return a display name for any column key (regular or custom).
   * Used in the reorder panel.
   */
  getColumnDisplayName(key) {
    if (key.startsWith('__custom_')) {
      const idx = parseInt(key.slice(9), 10);
      const col = this.form.customColumns[idx];
      return col?.label ? `[Fixed] ${col.label}` : `[Fixed] column ${idx + 1}`;
    }
    const customLabel = this.form.customLabels[key];
    if (customLabel) return customLabel;
    const field = this.availableFields.find((f) => f.key === key);
    return field?.label || key;
  },

  moveColumnUp(idx) {
    if (idx === 0) return;
    const cols = this.form.columns;
    [cols[idx - 1], cols[idx]] = [cols[idx], cols[idx - 1]];
  },

  moveColumnDown(idx) {
    const cols = this.form.columns;
    if (idx >= cols.length - 1) return;
    [cols[idx], cols[idx + 1]] = [cols[idx + 1], cols[idx]];
  },

  // ── Custom columns ────────────────────────────────────────────────────────

  addCustomColumn() {
    const idx = this.form.customColumns.length;
    this.form.customColumns.push(this.blankCustomColumn());
    this.form.columns.push(`__custom_${idx}`);
  },

  /**
   * Import CSV template: parse the first line of a CSV file to extract headers,
   * then create one custom column per header with type 'fixed'.
   */
  importCsvTemplate(file) {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
      const text = e.target.result || '';
      // Read only the first line
      const firstLine = text.split(/\r?\n/)[0] || '';
      if (!firstLine) return;

      // Auto-detect delimiter: count occurrences of ; vs ,
      const countSemicolon = (firstLine.match(/;/g) || []).length;
      const countComma = (firstLine.match(/,/g) || []).length;
      const delimiter = countSemicolon >= countComma ? ';' : ',';

      // Split, strip surrounding quotes if present
      const headers = firstLine
        .split(delimiter)
        .map((h) => h.trim().replace(/^["']|["']$/g, ''));

      let added = 0;
      for (const header of headers) {
        if (!header) continue;
        const idx = this.form.customColumns.length;
        this.form.customColumns.push(this.blankCustomColumn(header));
        this.form.columns.push(`__custom_${idx}`);
        added++;
      }

      if (added > 0) {
        DrSoftFrExport.showSuccess(
          `${added} column(s) imported from CSV template.`
        );
      }
    };
    reader.readAsText(file);
  },

  removeCustomColumn(idx) {
    const key = `__custom_${idx}`;

    // Remove from columns order
    const colIdx = this.form.columns.indexOf(key);
    if (colIdx !== -1) this.form.columns.splice(colIdx, 1);

    // Remove from customColumns
    this.form.customColumns.splice(idx, 1);

    // Re-number remaining __custom_* keys in the columns array
    for (let i = 0; i < this.form.columns.length; i++) {
      const match = this.form.columns[i].match(/^__custom_(\d+)$/);
      if (match) {
        const n = parseInt(match[1], 10);
        if (n > idx) {
          this.form.columns[i] = `__custom_${n - 1}`;
        }
      }
    }
  },

  // ── Save / Delete ─────────────────────────────────────────────────────────

  async saveProfile() {
    if (!this.form.name.trim()) {
      DrSoftFrExport.showError('Profile name is required.');
      return;
    }

    const regularColumns = this.form.columns.filter(
      (k) => !k.startsWith('__custom_')
    );
    if (regularColumns.length === 0 && this.form.customColumns.length === 0) {
      DrSoftFrExport.showError('Please select at least one column.');
      return;
    }

    for (const [i, col] of this.form.customColumns.entries()) {
      if (!col.label.trim()) {
        DrSoftFrExport.showError(`Column ${i + 1}: label is required.`);
        return;
      }
      const type = col.type || 'fixed';
      if (type === 'field' && !col.field) {
        DrSoftFrExport.showError(
          `Column "${col.label}": a field must be selected.`
        );
        return;
      }
      if (type === 'concat' && (!col.fields || col.fields.length < 2)) {
        DrSoftFrExport.showError(
          `Column "${col.label}": at least 2 fields are required for concatenation.`
        );
        return;
      }
      if (type === 'fallback' && (!col.primary || !col.fallback)) {
        DrSoftFrExport.showError(
          `Column "${col.label}": primary and fallback fields are required.`
        );
        return;
      }
      if (type === 'date' && !col.format) {
        DrSoftFrExport.showError(
          `Column "${col.label}": date format is required.`
        );
        return;
      }
    }

    this.saving = true;

    try {
      // Build options JSON
      const options = {};
      if (this.form.export_format === 'csv') {
        options.delimiter = this.form.csvDelimiter;
        options.line_ending = this.form.csvLineEnding;
      }
      if (['csv', 'excel'].includes(this.form.export_format)) {
        options.row_mode = this.form.rowMode;
        if (this.form.rowMode === 'per_order') {
          options.aggregate_separator = this.form.aggregateSeparator;
        }
      }
      if (this.form.customColumns.length > 0) {
        options.custom_columns = this.form.customColumns.map((c) => {
          const type = c.type || 'fixed';
          const col = { label: c.label.trim(), type };
          if (type === 'fixed') {
            col.value = c.value;
          }
          if (type === 'field') {
            col.field = c.field;
          }
          if (type === 'concat') {
            col.fields = c.fields;
            col.separator = c.separator || ' ';
          }
          if (type === 'fallback') {
            col.primary = c.primary;
            col.fallback = c.fallback;
          }
          if (type === 'date') {
            col.format = c.format || 'Y-m-d';
            col.offset_days = parseInt(c.offset_days || 0, 10);
          }
          return col;
        });
      }

      const body = new URLSearchParams({
        ajax: '1',
        action: 'saveProfile',
        name: this.form.name,
        export_format: this.form.export_format,
        export_method: this.form.export_method,
        is_default: this.form.is_default ? '1' : '0',
        columns: JSON.stringify(this.form.columns),
        column_labels: JSON.stringify(this.form.customLabels),
        options: JSON.stringify(options),
      });

      if (this.editingId) body.set('id_export_profile', this.editingId);

      const response = await fetch(this.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body,
      });
      const data = await response.json();

      if (data.success) {
        DrSoftFrExport.showSuccess(data.message);
        await this.fetchProfiles();
        this.cancelForm();
      } else {
        DrSoftFrExport.showError(data.message);
      }
    } catch {
      DrSoftFrExport.showError('An error occurred while saving the profile.');
    } finally {
      this.saving = false;
    }
  },

  async deleteProfile(id) {
    if (!confirm('Delete this profile? This action cannot be undone.')) return;

    try {
      const body = new URLSearchParams({
        ajax: '1',
        action: 'deleteProfile',
        id_export_profile: id,
      });

      const response = await fetch(this.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body,
      });
      const data = await response.json();

      if (data.success) {
        DrSoftFrExport.showSuccess(data.message);
        await this.fetchProfiles();
      } else {
        DrSoftFrExport.showError(data.message);
      }
    } catch {
      DrSoftFrExport.showError('An error occurred while deleting the profile.');
    }
  },
}));
