/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

import '@/admin/css/admin.css';
import Alpine from 'alpinejs';
import htmx from 'htmx.org';

// Make HTMX available globally
window.htmx = htmx;

// Alpine.js data component for connection testing
Alpine.data('connectionTester', () => ({
  testing: false,
  result: null,
  resultType: '', // 'success' or 'error'

  async testConnection(method, config) {
    this.testing = true;
    this.result = null;

    try {
      const formData = new FormData();
      formData.append('ajax', 'true');
      formData.append('action', 'testConnection');
      formData.append('method', method);

      // Add config parameters
      Object.entries(config).forEach(([key, value]) => {
        formData.append(key, value);
      });

      const response = await fetch(window.adminDrSoftFrAjaxUrl, {
        method: 'POST',
        body: formData,
      });

      const data = await response.json();

      this.resultType = data.success ? 'success' : 'error';
      this.result = data.message;
    } catch (error) {
      this.resultType = 'error';
      this.result = 'Connection test failed. Please try again.';
      console.error('Connection test error:', error);
    } finally {
      this.testing = false;
    }
  },

  testFtp() {
    const config = {
      host: document.getElementById('DRSOFT_FR_FTP_HOST')?.value || '',
      port: document.getElementById('DRSOFT_FR_FTP_PORT')?.value || '',
      user: document.getElementById('DRSOFT_FR_FTP_USER')?.value || '',
      pass: document.getElementById('DRSOFT_FR_FTP_PASS')?.value || '',
      ssl: document.getElementById('DRSOFT_FR_FTP_SSL_on')?.checked || false,
    };
    this.testConnection('ftp', config);
  },

  testEmail() {
    const config = {
      email_recipient:
        document.getElementById('DRSOFT_FR_EMAIL_RECIPIENT')?.value || '',
    };
    this.testConnection('email', config);
  },

  testWebhook() {
    const config = {
      url: document.getElementById('DRSOFT_FR_WEBHOOK_URL')?.value || '',
      method: document.getElementById('DRSOFT_FR_WEBHOOK_METHOD')?.value || '',
      auth_type:
        document.getElementById('DRSOFT_FR_WEBHOOK_AUTH_TYPE')?.value || '',
      auth_value:
        document.getElementById('DRSOFT_FR_WEBHOOK_AUTH_VALUE')?.value || '',
    };
    this.testConnection('webhook', config);
  },
}));

// Alpine.js data component for default values
Alpine.data('exportDefaults', () => ({
  init() {
    this.loadDefaultValues();
  },

  loadDefaultValues() {
    // Set default format
    if (typeof window.drsoftfrDefaultFormat !== 'undefined') {
      const formatSelects = document.querySelectorAll(
        '#drsoft-fr-export-format, #drsoft-fr-bulk-export-format'
      );
      formatSelects.forEach(
        (select) => (select.value = window.drsoftfrDefaultFormat)
      );
    }

    // Set default method
    if (typeof window.drsoftfrDefaultMethod !== 'undefined') {
      const methodSelects = document.querySelectorAll(
        '#drsoft-fr-export-method, #drsoft-fr-bulk-export-method'
      );
      methodSelects.forEach(
        (select) => (select.value = window.drsoftfrDefaultMethod)
      );
    }
  },
}));

// Utility functions for notifications
window.DrSoftFrExport = {
  showSuccess(message) {
    if (typeof $.growl !== 'undefined') {
      $.growl.notice({ title: 'Success', message });
    } else {
      alert(message);
    }
  },

  showError(message) {
    if (typeof $.growl !== 'undefined') {
      $.growl.error({ title: 'Error', message });
    } else {
      alert(message);
    }
  },
};

// Start Alpine.js
Alpine.start();

console.log('drSoft.fr Order Exporter - Admin assets loaded');
