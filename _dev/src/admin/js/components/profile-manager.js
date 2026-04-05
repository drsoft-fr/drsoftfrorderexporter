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
    /** [{label: string, value: string}] — fixed-value custom columns. */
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
    try { return JSON.parse(json) || []; } catch { return []; }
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

  editProfile(profile) {
    this.editingId = profile.id_export_profile;

    const cols = this.parseColumns(profile.columns);
    let labels = {};
    try { labels = JSON.parse(profile.column_labels || '{}') || {}; } catch { labels = {}; }

    let opts = {};
    try { opts = JSON.parse(profile.options || '{}') || {}; } catch { opts = {}; }

    this.form = {
      name: profile.name,
      export_format: profile.export_format,
      export_method: profile.export_method,
      is_default: parseInt(profile.is_default || '') === 1,
      columns: cols,
      customLabels: labels,
      customColumns: opts.custom_columns || [],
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
    this.form.customColumns.push({ label: '', value: '' });
    this.form.columns.push(`__custom_${idx}`);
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

    const regularColumns = this.form.columns.filter((k) => !k.startsWith('__custom_'));
    if (regularColumns.length === 0 && this.form.customColumns.length === 0) {
      DrSoftFrExport.showError('Please select at least one column.');
      return;
    }

    for (const col of this.form.customColumns) {
      if (!col.label.trim()) {
        DrSoftFrExport.showError('Each custom column must have a label.');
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
        options.custom_columns = this.form.customColumns.map((c) => ({
          label: c.label.trim(),
          value: c.value,
        }));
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
