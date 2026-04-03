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

// Stores
import './stores/bulk-export';

// Components
import './components/connection-tester';
import './components/export-cleaner';
import './components/order-exporter';
import './components/bulk-exporter';
import './components/profile-manager';

// Utilities
import './utils/export';
import './utils/profiles';

window.htmx = htmx;

// Boot Alpine once the DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => Alpine.start());
} else {
  Alpine.start();
}
