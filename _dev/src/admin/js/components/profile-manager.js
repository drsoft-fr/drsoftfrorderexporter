import Alpine from 'alpinejs';

/**
 * profileManager — export profile CRUD panel (module config page).
 *
 * Manages the full profile lifecycle: list, create, edit, delete.
 * Provides a column selector grouped by category with optional custom labels.
 *
 * @param {string} ajaxUrl        - Admin controller AJAX URL
 * @param {Array}  availableFields - Array of {key, label, category} from ExportFieldEnum
 */
Alpine.data('profileManager', (ajaxUrl, availableFields) => ({
  ajaxUrl,
  availableFields,

  // List view state
  profiles: [],

  // Form view state
  showForm: false,
  saving: false,
  editingId: null,

  form: {
    name: '',
    export_format: 'csv',
    export_method: 'download',
    is_default: false,
    columns: [],       // array of selected field keys (ordered)
    customLabels: {},  // { [key]: string } — override column header
  },

  // ── Computed ──────────────────────────────────────────────────────────────

  /**
   * Fields grouped by category, preserving declaration order within each group.
   * Returns { [category]: [{key, label, category}] }
   */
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
    };
    this.showForm = true;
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

    this.form = {
      name: profile.name,
      export_format: profile.export_format,
      export_method: profile.export_method,
      is_default: parseInt(profile.is_default || '') === 1,
      columns: cols,
      customLabels: labels,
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

  // Count how many fields in a category are currently selected
  countSelectedInCategory(fields) {
    return fields.filter((f) => this.form.columns.includes(f.key)).length;
  },

  // Select all fields in a category
  selectCategory(fields) {
    fields.forEach((f) => {
      if (!this.form.columns.includes(f.key)) {
        this.form.columns.push(f.key);
      }
    });
  },

  // Deselect all fields in a category
  deselectCategory(fields) {
    fields.forEach((f) => {
      const idx = this.form.columns.indexOf(f.key);
      if (idx !== -1) {
        this.form.columns.splice(idx, 1);
        delete this.form.customLabels[f.key];
      }
    });
  },

  // Select every available field
  selectAllColumns() {
    this.form.columns = this.availableFields.map((f) => f.key);
  },

  // Deselect everything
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

  // ── Save / Delete ─────────────────────────────────────────────────────────

  async saveProfile() {
    if (!this.form.name.trim()) {
      DrSoftFrExport.showError('Profile name is required.');
      return;
    }
    if (this.form.columns.length === 0) {
      DrSoftFrExport.showError('Please select at least one column.');
      return;
    }

    this.saving = true;

    try {
      const body = new URLSearchParams({
        ajax: '1',
        action: 'saveProfile',
        name: this.form.name,
        export_format: this.form.export_format,
        export_method: this.form.export_method,
        is_default: this.form.is_default ? '1' : '0',
        columns: JSON.stringify(this.form.columns),
        column_labels: JSON.stringify(this.form.customLabels),
      });

      if (this.editingId) {
        body.set('id_export_profile', this.editingId);
      }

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
