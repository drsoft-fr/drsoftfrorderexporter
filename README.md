# drSoft.fr Order Exporter

![PrestaShop](https://img.shields.io/badge/PrestaShop-8.x%20|%209.x-brightgreen.svg)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue.svg)
![License](https://img.shields.io/badge/license-AFL%203.0-orange.svg)

A flexible PrestaShop module to export orders to a supplier or wholesaler in multiple formats, with full control over columns, transmission method, and automation.

---

## Features

### Export formats
- **CSV** — configurable delimiter, line ending, UTF-8 BOM
- **Excel (XLSX)** — via PhpSpreadsheet; falls back to CSV if not installed
- **XML**
- **JSON**

### Transmission methods
- **Manual download**
- **Email** — sends the export file as an attachment
- **FTP / SFTP** — SFTP via cURL (`sftp://`); ext-ssh2 kept as fallback
- **Webhook / API** — cURL with Bearer, Basic, API Key authentication

### Export triggers
- **Single order** — panel in the order detail view (PrestaShop 8.x sidebar)
- **Bulk export** — order list with multi-select
- **Cron** — token-secured URL, configurable frequency and date range

### Export profiles
Create reusable profiles with full control over:
- Column selection grouped by category
- Custom header labels per column
- Fixed-value custom columns
- Column ordering (drag or ↑/↓)
- CSV-specific options: delimiter, line ending
- **Row mode**: one row per product line (default) or one row per order with aggregated product fields

### Reliability & performance
- Anti-duplicate protection with re-export confirmation
- Transmitter retry — 3 attempts, 2 s delay (4xx and auth failures not retried)
- N+1 queries eliminated — 2 SQL queries regardless of order count
- Automatic export file cleanup with configurable retention period

### Traceability
- Export status column in the order list
- Per-order export history
- PrestaShop native logs

---

## Requirements

| Requirement | Version |
|---|---|
| PrestaShop | 8.0+ |
| PHP | 8.1+ |
| MySQL | 5.6+ |
| PHP ext-curl | required |
| phpoffice/phpspreadsheet | optional (Excel export) |

---

## Installation

1. Download or clone this repository into your `modules/` directory
2. In your back-office go to **Modules > Module Manager**
3. Search for **drSoft.fr Order Exporter** and click **Install**
4. Configure the module under **Modules > Module Manager > Configure**

> **Note for developers:** the compiled front-end assets (`views/js/admin.js`, `views/css/admin.css`) are not committed. Run the build before installing:
> ```bash
> cd _dev && npm install && npm run build
> ```
> Stack: Alpine.js 3 · HTMX 2 · Tailwind CSS v4 · Vite 6

---

## Configuration

### Transmission methods

**FTP / SFTP**
- Host, port, username, password, remote path
- SFTP is the recommended secure option (no ext-ssh2 required)

**Email**
- Recipient address (uses PrestaShop mail system)

**Webhook / API**
- Endpoint URL, HTTP method (POST / PUT / PATCH)
- Authentication: None, Bearer token, Basic, API Key

### Cron export

Copy the cron URL shown in the module configuration and add it to your scheduler:

```bash
# Example — every hour
0 * * * * curl -s "https://your-domain.com/module/drsoftfrorderexporter/cron?token=YOUR_TOKEN"
```

Available frequencies: hourly, daily, weekly.

Optional cron settings:
- `DRSOFT_FR_CRON_MAX_ORDER_AGE_DAYS` — limit orders to the last N days
- `DRSOFT_FR_CRON_PROFILE_ID` — use a specific export profile

---

## Exported fields

| Category | Fields |
|---|---|
| Order | ID, reference, date, status, note |
| Customer | Email, first name, last name, company |
| Delivery address | Company, name, address, postcode, city, country, phone |
| Invoice address | Same as delivery |
| Product | Reference, EAN13, supplier reference, name, quantity, unit price (excl./incl. tax), total (excl./incl. tax), tax rate |
| Carrier & payment | Carrier name, payment method |
| Totals | Total paid (excl./incl. tax), shipping cost (excl./incl. tax), discounts |

All fields are optional and configurable per profile.

---

## Module structure

```
drsoftfrorderexporter/
├── _dev/                          # Front-end sources (Alpine.js / HTMX / Tailwind)
├── classes/
│   ├── DrSoftFrExportHistory.php  # Export history log
│   ├── DrSoftFrExportProfile.php  # Export profile ObjectModel
│   ├── DrSoftFrOrderExport.php    # Order data fetching + export entry point
│   └── DrSoftFrOrderStatus.php    # Per-order export status
├── controllers/
│   ├── admin/AdminDrSoftFrExportController.php
│   └── front/cron.php
├── src/
│   ├── Enum/                      # ConfigurationEnum, ExportFieldEnum, …
│   ├── Exporter/                  # AbstractExporter, CsvExporter, ExcelExporter, XmlExporter, JsonExporter
│   ├── Service/ExportService.php  # File generation & cleanup
│   ├── Transmitter/               # EmailTransmitter, FtpTransmitter, WebhookTransmitter
│   └── Install/                   # Installer + SQL scripts
└── views/
    └── templates/admin/           # profiles.tpl, order_export_button.tpl, bulk_actions.tpl
```

---

## Contributing

Pull requests are welcome. Please open an issue first to discuss significant changes.

Bug reports: [github.com/drsoft-fr/drsoftfrorderexporter/issues](https://github.com/drsoft-fr/drsoftfrorderexporter/issues)

---

## Author

**drSoft.fr** — [drsoft.fr](https://drsoft.fr) — contact@drsoft.fr

## License

[Academic Free License 3.0](http://opensource.org/licenses/afl-3.0.php)

---

© 2007-2025 drSoft.fr
