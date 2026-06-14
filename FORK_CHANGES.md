# Fork changes

This file tracks every modification this fork makes on top of upstream
`firefly-iii/firefly-iii`. The goal is to keep upstream merges mechanical: when
a merge conflict appears, the table below tells you exactly which hunks are
ours and why.

The fork follows an **additive layering rule**: prefer new files in dedicated
`Fork`/`fork-*` namespaces. Edits to upstream files are kept tiny and
documented here.

## New files (zero upstream conflict risk)

### Backend (PHP)

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers/Fork/NetWorthWidgetController.php` | 12-month net-worth trend series. |
| `app/Http/Controllers/Fork/SavingsRateWidgetController.php` | 12-month savings rate (income − expense / income). |
| `app/Http/Controllers/Fork/CashFlowForecastController.php` | 60-day cash-flow projection using bills + recurring + discretionary. |
| `app/Http/Controllers/Fork/SpendingHeatmapController.php` | Daily withdrawal totals for the last 13 weeks (calendar heatmap). |
| `app/Http/Controllers/Fork/SubscriptionsAuditController.php` | Monthly burn, upcoming renewals, dormant bills. |
| `app/Http/Controllers/Fork/AnomaliesController.php` | Withdrawals >2σ above 90-day category mean. |
| `app/Http/Controllers/Fork/PeriodComparisonController.php` | This-period vs previous-period income/expense/savings rate. |
| `app/Http/Controllers/Fork/CommandPaletteController.php` | Cmd/Ctrl-K search across accounts, categories, budgets, tags. |
| `routes/fork.php` | All `/fork/...` routes, included from `routes/web.php`. |

### Frontend (views, JS, SCSS)

| Path | Purpose |
| --- | --- |
| `resources/views/v2/partials/dashboard/fork-net-worth.blade.php` | Net-worth widget partial. |
| `resources/views/v2/partials/dashboard/fork-savings-rate.blade.php` | Savings-rate widget partial. |
| `resources/views/v2/partials/dashboard/fork-cash-flow.blade.php` | Cash-flow forecast widget partial. |
| `resources/views/v2/partials/dashboard/fork-heatmap.blade.php` | Spending heatmap widget partial. |
| `resources/views/v2/partials/dashboard/fork-subscriptions.blade.php` | Subscriptions audit widget partial. |
| `resources/views/v2/partials/dashboard/fork-anomalies.blade.php` | Anomalies widget partial. |
| `resources/views/v2/partials/dashboard/fork-comparison.blade.php` | Period-over-period comparison strip. |
| `resources/views/v2/partials/layout/fork-mobile-nav.blade.php` | Bottom navigation for `<md` screens. |
| `resources/views/v2/partials/layout/fork-palette.blade.php` | Command palette modal. |
| `resources/assets/v2/src/pages/dashboard/fork-net-worth.js` | Alpine component + Chart.js line chart. |
| `resources/assets/v2/src/pages/dashboard/fork-savings-rate.js` | Alpine component + Chart.js bar chart. |
| `resources/assets/v2/src/pages/dashboard/fork-cash-flow.js` | Alpine component + Chart.js area chart. |
| `resources/assets/v2/src/pages/dashboard/fork-heatmap.js` | Alpine component for the spending heatmap. |
| `resources/assets/v2/src/pages/dashboard/fork-subscriptions.js` | Alpine component for the subscriptions audit. |
| `resources/assets/v2/src/pages/dashboard/fork-anomalies.js` | Alpine component for the anomalies widget. |
| `resources/assets/v2/src/pages/dashboard/fork-comparison.js` | Alpine component for the comparison strip. |
| `resources/assets/v2/src/pages/fork/global.js` | Global fork bundle: palette, keyboard shortcuts, PWA SW. |
| `resources/assets/v2/src/sass/_fork-tokens.scss` | CSS custom properties (typography, spacing, colors). |
| `resources/assets/v2/src/sass/_fork-overrides.scss` | Visual polish + bottom nav + palette styles. |
| `public/fork-manifest.webmanifest` | PWA manifest. |
| `public/fork-sw.js` | PWA service worker (caches build assets only). |

## Edits to upstream files

These are the only upstream files modified. Each edit is minimal and additive.

| File | Change | Lines |
| --- | --- | --- |
| `routes/web.php` | Appended `require __DIR__.'/fork.php';` at end of file. | +2 |
| `resources/assets/v2/src/sass/app.scss` | Two `@use 'fork-tokens';` / `@use 'fork-overrides';` lines after Font Awesome imports. | +3 |
| `resources/assets/v2/src/pages/dashboard/dashboard.js` | Seven imports and seven entries in the `comps` map. | +14 |
| `resources/assets/v2/vite.config.js` | One additional entry: `'src/pages/fork/global.js'`. | +2 |
| `resources/views/v2/index.blade.php` | Four `<div class="row">` blocks containing fork widget includes, between the boxes row and the existing accounts row. | +18 |
| `resources/views/v2/layout/v2.blade.php` | Three lines: mobile nav include, palette include, global Vite entry. | +3 |
| `resources/views/v2/partials/layout/head.blade.php` | Two lines: PWA manifest link, theme-color meta. | +2 |

## Upstream merge checklist

When merging from upstream, expect conflicts only in the files above.
Resolution is mechanical:

1. **`routes/web.php`** — keep the trailing `require __DIR__.'/fork.php';`.
2. **`app.scss`** — keep the two `@use` lines for `fork-tokens` and
   `fork-overrides` after Font Awesome.
3. **`dashboard.js`** — keep the fork imports and the entries in the `comps`
   object.
4. **`vite.config.js`** — keep `'src/pages/fork/global.js'` in `input`.
5. **`v2/index.blade.php`** — keep the four fork-widget rows between the boxes
   row and the accounts row.
6. **`v2.blade.php`** — keep the mobile nav, palette, and global Vite lines
   above `@include('partials.layout.scripts')`.
7. **`head.blade.php`** — keep the PWA manifest link and theme-color meta tag.

All other fork-only assets live under `Fork`, `fork.php`, or `fork-*` and will
never collide with upstream.
