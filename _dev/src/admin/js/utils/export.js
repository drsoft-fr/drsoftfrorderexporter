/**
 * DrSoftFrExport — global utility for notifications and file downloads.
 * Attached to window so it is accessible from Alpine components and templates.
 */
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

  triggerDownload(url) {
    if (!url) return;
    const link = document.createElement('a');
    link.href = url;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    setTimeout(() => document.body.removeChild(link), 100);
  },

  handleExportResponse(response) {
    this.showSuccess(response.message);
    if (response.download_url) {
      setTimeout(() => this.triggerDownload(response.download_url), 500);
    }
  },
};
