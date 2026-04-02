import Alpine from 'alpinejs';

/**
 * Shared store for bulk export selection state.
 *
 * Lives in an Alpine store (not in a component) because the trigger button
 * is moved to the PrestaShop toolbar — outside the bulkExporter x-data scope.
 * A store survives DOM moves and is accessible from any Alpine component.
 */
Alpine.store('bulkExport', {
  selectedOrders: [],

  updateSelection() {
    const selectors = [
      'input[name="order_orders_bulk[]"]:checked',
      'input[name="orderBox[]"]:checked',
      'input.js-bulk-action-checkbox:checked',
    ];
    this.selectedOrders = [];
    selectors.forEach((selector) => {
      document.querySelectorAll(selector).forEach((cb) => {
        if (cb.value && !this.selectedOrders.includes(cb.value)) {
          this.selectedOrders.push(cb.value);
        }
      });
    });
  },
});
