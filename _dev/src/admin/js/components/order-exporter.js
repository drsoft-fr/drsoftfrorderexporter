import Alpine from 'alpinejs';
import { loadProfiles } from '@/admin/js/utils/profiles';

/**
 * orderExporter — single order export panel (order detail page).
 *
 * Works with a HTMX <form> in order_export_button.tpl.
 * HTMX handles the POST; Alpine drives the reactive UI state.
 * Hidden inputs inside the form are kept in sync via Alpine :value bindings,
 * so no hx-vals is needed.
 *
 * @param {number} orderId   - PrestaShop order ID
 * @param {string} ajaxUrl   - Admin controller AJAX URL
 */
Alpine.data('orderExporter', (orderId, ajaxUrl) => ({
  orderId,
  ajaxUrl,
  loading: false,
  confirmReexport: false,
  format: window.drsoftfrDefaultFormat || 'csv',
  method: window.drsoftfrDefaultMethod || 'download',

  // Profile state
  profiles: [],
  profileId: 0,
  activeProfile: null,

  async init() {
    this.profiles = await loadProfiles(this.ajaxUrl);

    // Pre-select the default profile if one exists
    const defaultProfile = this.profiles.find((p) => parseInt(p.is_default || '') === 1);
    if (defaultProfile) {
      this.profileId = defaultProfile.id_export_profile;
      this.activeProfile = defaultProfile;
    }
  },

  onProfileChange() {
    const id = parseInt(this.profileId, 10);
    if (id > 0) {
      this.activeProfile = this.profiles.find((p) => parseInt(p.id_export_profile || '') === id) || null;
      if (this.activeProfile) {
        this.format = this.activeProfile.export_format;
        this.method = this.activeProfile.export_method;
      }
    } else {
      this.activeProfile = null;
    }
  },

  // Called by @htmx:after-request on the <form>
  handleExportResponse(event) {
    const response = JSON.parse(event.detail.xhr.responseText);

    if (response.needs_confirmation) {
      if (confirm(response.message)) {
        this.confirmReexport = true;
        this.loading = false;
        this.$refs.exportForm.requestSubmit();
      } else {
        this.loading = false;
      }
      return;
    }

    if (response.success) {
      this.confirmReexport = false;
      DrSoftFrExport.handleExportResponse(response);
      if (!response.download_url) {
        setTimeout(() => location.reload(), 2000);
      } else {
        this.loading = false;
      }
    } else {
      DrSoftFrExport.showError(response.message);
      this.loading = false;
    }
  },

  handleExportError() {
    DrSoftFrExport.showError('An error occurred during order export.');
    this.loading = false;
  },

  // Uses fetch directly — not form-based, no HTMX needed
  resetStatus() {
    if (
      !confirm(
        'Are you sure you want to reset the export status of this order?'
      )
    )
      return;

    fetch(this.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        ajax: '1',
        action: 'resetExportStatus',
        id_order: this.orderId,
      }),
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          DrSoftFrExport.showSuccess(data.message);
          setTimeout(() => location.reload(), 1500);
        } else {
          DrSoftFrExport.showError(data.message);
        }
      })
      .catch(() =>
        DrSoftFrExport.showError(
          'Erreur lors de la réinitialisation du statut.'
        )
      );
  },
}));
