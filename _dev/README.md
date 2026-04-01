# drSoft.fr Order Exporter - Asset Development

Modern asset compilation using **Vite** + **TailwindCSS v4** + **Alpine.js** + **HTMX**.

## Stack

- ⚡ **Vite** - Ultra-fast build tool with HMR
- 🎨 **TailwindCSS v4** - Utility-first CSS (with `drsoft:` prefix)
- 🏔️ **Alpine.js** - Lightweight reactive framework
- 🔄 **HTMX** - AJAX without writing JavaScript
- ✨ **Prettier** - Code formatting

## Installation

```bash
cd _dev
npm install
```

## Development

### Watch mode (auto-compile on changes)
```bash
npm run watch
```

### Development mode (with HMR)
```bash
npm run dev
```

### Build for production
```bash
npm run build
```

### Format code
```bash
npm run format
```

### Check formatting
```bash
npm run format:check
```

## Project Structure

```
_dev/
├── src/
│   └── admin/
│       ├── js/
│       │   └── main.js          # Entry point
│       └── css/
│           └── admin.css        # TailwindCSS v4 config
├── package.json
├── vite.config.js
└── .prettierrc
```

## Output

Compiled assets are generated in:
- `../views/js/admin.js`
- `../views/css/admin.css`

## TailwindCSS v4 Usage

TailwindCSS v4 uses **CSS-native configuration** with the `drsoft:` prefix:

```html
<div class="drsoft:mt-4 drsoft:p-6 drsoft:bg-blue-500">
  Content
</div>
```

Custom theme configuration is in `src/admin/css/admin.css`:

```css
@theme {
  --prefix: drsoft;
  --color-primary: #0d6efd;
}
```

## Alpine.js Components

### Connection Tester
```html
<div x-data="connectionTester()">
  <button @click="testFtp()" x-bind:disabled="testing">
    <span x-show="testing">Testing...</span>
    <span x-show="!testing">Test Connection</span>
  </button>

  <div x-show="result" x-bind:class="resultType" x-text="result"></div>
</div>
```

### Export Defaults
```html
<div x-data="exportDefaults()">
  <!-- Automatically loads default format/method -->
</div>
```

## HTMX Usage

```html
<button
  hx-post="/admin-ajax-endpoint"
  hx-trigger="click"
  hx-target="#result"
  hx-swap="innerHTML">
  Export Order
</button>
```

## Notes

- Source maps are enabled for debugging
- Console logs are preserved in production builds
- Prettier with TailwindCSS plugin for consistent formatting
- ES modules with modern JavaScript (ES6+)
