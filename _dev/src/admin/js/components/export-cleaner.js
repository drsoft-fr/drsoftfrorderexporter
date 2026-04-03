import Alpine from 'alpinejs';

/**
 * exportCleaner — triggers manual cleanup of old export files.
 * Used on the module configuration page.
 */
Alpine.data('exportCleaner', () => ({
  cleaning: false,
  result: null,
  resultType: '',

  async clean() {
    this.cleaning = true;
    this.result = null;
    try {
      const fd = new FormData();
      fd.append('ajax', '1');
      fd.append('action', 'cleanExports');

      const res = await fetch(window.adminDrSoftFrAjaxUrl, { method: 'POST', body: fd });
      const data = await res.json();
      this.resultType = data.success ? 'success' : 'error';
      this.result = data.message;
    } catch {
      this.resultType = 'error';
      this.result = 'Request failed.';
    } finally {
      this.cleaning = false;
    }
  },
}));
