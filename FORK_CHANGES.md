# Fork changes

This file tracks every modification this fork makes on top of upstream
`firefly-iii/firefly-iii`. The goal is to keep upstream merges mechanical: when
a merge conflict appears, the table below tells you exactly which hunks are
ours and why.

The fork follows an **additive layering rule**: prefer new files in dedicated
`Fork`/`fork-*` namespaces. Edits to upstream files are kept tiny and
documented here.

## New files (zero upstream conflict risk)

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers/Fork/NetWorthWidgetController.php` | Returns a 12-month net-worth series for the dashboard widget. |
| `app/Http/Controllers/Fork/SavingsRateWidgetController.php` | Returns a 12-month savings-rate series (income minus expense / income). |
| `routes/fork.php` | Routes for the controllers above, prefixed `/fork/widgets/...`. |
| `resources/views/v2/partials/dashboard/fork-net-worth.blade.php` | Blade partial for the net-worth widget. |
| `resources/views/v2/partials/dashboard/fork-savings-rate.blade.php` | Blade partial for the savings-rate widget. |
| `resources/assets/v2/src/pages/dashboard/fork-net-worth.js` | Alpine.js component + Chart.js line chart. |
| `resources/assets/v2/src/pages/dashboard/fork-savings-rate.js` | Alpine.js component + Chart.js bar chart. |
| `resources/assets/v2/src/sass/_fork-tokens.scss` | CSS custom properties (typography, spacing, colors). |
| `resources/assets/v2/src/sass/_fork-overrides.scss` | Visual polish: typography, card styles, skeleton loaders. |

## Edits to upstream files

These are the only upstream files modified. Each edit is minimal and additive.

| File | Change | Lines |
| --- | --- | --- |
| `routes/web.php` | Appended `require __DIR__.'/fork.php';` at end of file. | +2 |
| `resources/assets/v2/src/sass/app.scss` | Added two `@use 'fork-tokens';` / `@use 'fork-overrides';` lines after the Font Awesome imports. | +3 |
| `resources/views/v2/index.blade.php` | Added a `<div class="row">` with two `@include` calls for the new widgets, between the boxes row and the existing accounts row. | +5 |
| `resources/assets/v2/src/pages/dashboard/dashboard.js` | Added two imports and two entries to the `comps` map. | +6 |

## Upstream merge checklist

When merging from upstream, expect conflicts only in the four files above.
Resolution is mechanical:

1. **`routes/web.php`** — keep the trailing `require __DIR__.'/fork.php';`.
2. **`app.scss`** — keep the two `@use` lines for `fork-tokens` and
   `fork-overrides` after Font Awesome.
3. **`v2/index.blade.php`** — keep the fork-widgets row between the boxes row
   and the accounts row.
4. **`dashboard.js`** — keep the two fork imports and the two entries in the
   `comps` object.

All other fork-only assets live under `Fork`, `fork.php`, or `fork-*` and will
never collide with upstream.
