import Alpine from 'alpinejs';

/**
 * bulkExporter — bulk export modal (order list page).
 *
 * Works with a HTMX <form> in bulk_actions.tpl.
 * Selection state is stored in Alpine.store('bulkExport') so it can be shared
 * with the trigger button, which lives outside this component's DOM scope
 * (the button is moved to the PrestaShop toolbar at runtime).
 *
 * @param {string} ajaxUrl - Admin controller AJAX URL
 */
Alpine.data('bulkExporter', (ajaxUrl) => ({
  ajaxUrl,
  loading: false,
  format: window.drsoftfrDefaultFormat || 'csv',
  method: window.drsoftfrDefaultMethod || 'download',
  progress: 0,

  // Proxy to the shared store so templates can use selectedOrders directly
  get selectedOrders() {
    return this.$store.bulkExport.selectedOrders;
  },

  init() {
    // Keep the store in sync whenever a checkbox changes
    document.addEventListener('change', (e) => {
      if (e.target.type === 'checkbox') {
        this.$store.bulkExport.updateSelection();
      }
    });
  },

  // Called by @htmx:after-request on the <form>
  handleBulkExportResponse(event) {
    const response = JSON.parse(event.detail.xhr.responseText);
    this.progress = 100;

    if (response.success) {
      DrSoftFrExport.handleExportResponse(response);
      setTimeout(() => {
        this.closeModal();
        location.reload();
      }, 2000);
    } else {
      DrSoftFrExport.showError(response.message);
      this.loading = false;
    }
  },

  handleBulkExportError() {
    DrSoftFrExport.showError('An error occurred during export.');
    this.loading = false;
  },

  openModal() {
    this.$store.bulkExport.updateSelection();
    if (this.$store.bulkExport.selectedOrders.length === 0) {
      alert('Please select at least one order.');
      return;
    }
    this.$refs.modal.classList.add('show');
    this.$refs.modal.style.display = 'block';
    document.body.classList.add('modal-open');
  },

  closeModal() {
    this.$refs.modal.classList.remove('show');
    this.$refs.modal.style.display = 'none';
    document.body.classList.remove('modal-open');
    this.loading = false;
    this.progress = 0;
  },
}));
