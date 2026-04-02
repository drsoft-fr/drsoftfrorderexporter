import Alpine from 'alpinejs';

/**
 * Move the bulk export trigger button into the PrestaShop orders toolbar.
 *
 * The button is rendered at the bottom of the page (in bulk_actions.tpl)
 * but needs to appear in the grid action toolbar. We move the DOM node
 * instead of cloning it, preserving Alpine's standalone x-data context.
 *
 * Centralised here rather than in an inline <script> in the .tpl file.
 */
const TOOLBAR_SELECTORS = [
  '#order_grid .grid-table-head .btn-group',
  '#order_grid .btn-group',
  '#order_grid > .btn-group',
  '.page-head-actions .btn-group',
  '.page-head-actions',
  '.header-toolbar .btn-group',
  '.header-toolbar',
  '.btn-toolbar',
];

function moveTriggerButton() {
  const btn = document.querySelector('.drsoft-fr-bulk-export-trigger');
  if (!btn) return false;

  // Already in a toolbar — stop, don't iterate further selectors
  if (TOOLBAR_SELECTORS.some((s) => document.querySelector(s)?.contains(btn))) {
    return true;
  }

  for (const selector of TOOLBAR_SELECTORS) {
    const target = document.querySelector(selector);
    if (target) {
      target.appendChild(btn);
      return true;
    }
  }

  return false;
}

document.addEventListener('alpine:init', () => {
  setTimeout(moveTriggerButton, 400);
  setTimeout(moveTriggerButton, 1200);
});

/**
 * bulkExporter — bulk export modal (order list page).
 *
 * Works with a HTMX <form> in bulk_actions.tpl.
 * The modal is opened/closed via Bootstrap's JS so the backdrop overlay
 * is handled automatically (Bootstrap creates and removes it).
 *
 * Selection state lives in Alpine.store('bulkExport') so it is shared
 * with the trigger button, which is moved outside this component's DOM scope.
 *
 * @param {string} ajaxUrl - Admin controller AJAX URL
 */
Alpine.data('bulkExporter', (ajaxUrl) => ({
  ajaxUrl,
  loading: false,
  format: window.drsoftfrDefaultFormat || 'csv',
  method: window.drsoftfrDefaultMethod || 'download',
  progress: 0,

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

    // Reset state if Bootstrap closes the modal via Escape key or backdrop click
    this.$refs.modal.addEventListener('hidden.bs.modal', () => {
      this.loading = false;
      this.progress = 0;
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
    // Bootstrap handles the backdrop and aria attributes automatically
    $(this.$refs.modal).modal('show');
  },

  closeModal() {
    $(this.$refs.modal).modal('hide');
    this.loading = false;
    this.progress = 0;
  },
}));
