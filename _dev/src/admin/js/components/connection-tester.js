import Alpine from 'alpinejs';

/**
 * connectionTester — tests FTP, Email or Webhook connectivity.
 * Used on the module configuration page.
 */
Alpine.data('connectionTester', () => ({
  testing: false,
  result: null,
  resultType: '', // 'success' | 'error'

  async testConnection(method, config) {
    this.testing = true;
    this.result = null;
    try {
      const formData = new FormData();
      formData.append('ajax', '1');
      formData.append('action', 'testConnection');
      formData.append('method', method);
      Object.entries(config).forEach(([k, v]) => formData.append(k, v));

      const res = await fetch(window.adminDrSoftFrAjaxUrl, {
        method: 'POST',
        body: formData,
      });
      const data = await res.json();
      this.resultType = data.success ? 'success' : 'error';
      this.result = data.message;
    } catch {
      this.resultType = 'error';
      this.result = 'Connection test failed. Please try again.';
    } finally {
      this.testing = false;
    }
  },

  testFtp() {
    this.testConnection('ftp', {
      host: document.getElementById('DRSOFT_FR_FTP_HOST')?.value || '',
      port: document.getElementById('DRSOFT_FR_FTP_PORT')?.value || '',
      user: document.getElementById('DRSOFT_FR_FTP_USER')?.value || '',
      pass: document.getElementById('DRSOFT_FR_FTP_PASS')?.value || '',
      ssl: document.getElementById('DRSOFT_FR_FTP_SSL_on')?.checked ? '1' : '0',
    });
  },

  testEmail() {
    this.testConnection('email', {
      email_recipient:
        document.getElementById('DRSOFT_FR_EMAIL_RECIPIENT')?.value || '',
    });
  },

  testWebhook() {
    this.testConnection('webhook', {
      url: document.getElementById('DRSOFT_FR_WEBHOOK_URL')?.value || '',
      method: document.getElementById('DRSOFT_FR_WEBHOOK_METHOD')?.value || '',
      auth_type:
        document.getElementById('DRSOFT_FR_WEBHOOK_AUTH_TYPE')?.value || '',
      auth_value:
        document.getElementById('DRSOFT_FR_WEBHOOK_AUTH_VALUE')?.value || '',
    });
  },
}));
