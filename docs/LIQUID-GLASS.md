# Liquid Glass design system

Files: `src/SmartPharmacy.Web/wwwroot/css/liquid-glass.css`, `wwwroot/js/liquid-glass.js`,
`wwwroot/js/pharmacy-map.js`. Bootstrap 5.3 supplies the grid, utilities, dropdowns and modals; its colour
variables are remapped onto the tokens below.

## Idea

One memorable element — the floating frosted sidebar over a still ambient backdrop of two soft light
fields (teal and ice blue) — and quiet, disciplined surfaces everywhere else. Motion only answers an
action (opening a menu, a dialog, a toast, pressing a button).

## Tokens

| Token | Light | Dark | Use |
|---|---|---|---|
| `--sp-frost` / `--sp-bg` | `#f4f8fb` | `#07121d` | Page background |
| `--sp-ice` | `#ddeef7` | — | Image wells, empty-state icons |
| `--sp-navy` | `#0e2a47` | headings `#f2f7fb` | Headings, active chips |
| `--sp-teal` | `#2b8a87` | `#45b3ad` | Primary actions, active nav |
| `--sp-cyan` | `#3ab0cc` | `#5fc7e0` | Focus rings, highlights |
| `--sp-silver` | `#c7d1da` | — | Borders on hover |
| `--sp-glass` | white 62 % | navy 58 % | Panels (`.glass`) |
| `--sp-glass-strong` | white 80 % | navy 82 % | Menus, dialogs, toasts, active nav |
| `--sp-blur` | `saturate(170%) blur(22px)` | same | `backdrop-filter` |

Radii: sheets 22 px, controls 12 px, pills. One shadow recipe (`--sp-shadow`, `--sp-shadow-lift` on hover).
Type: the Apple system stack (SF Pro on Apple devices), tabular figures for money and stock, sentence case.

## Components

`.glass` (+ `.sheet`, `.sheet-tight`, `.glass-strong`, `.glass-soft`) · `.sidebar` / `.sidebar-link` ·
`.topbar` · `.page-head` · `.stats` / `.stat` · `.table-sheet` + `.table` + `.table-stack` (rows become
labelled blocks under 768 px) · `.badge-tone.tone-{neutral|info|accent|warning|success|danger}` ·
`.product-card` / `.product-grid` · `.category-tile` · `.chip` · `.empty` · `.toast-stack` / `.sp-toast` ·
`.form-grid` / `.form-section` / `.form-actions` · `.btn-glass`, `.btn-danger-soft`.

Shared partials: `_StatCard`, `_StatusBadge`, `_EmptyState`, `_Pager`, `_SortHeader`, `_ProductCard`,
`_InventoryList`, `_StockAlerts`, `_PharmacyFields`, `_Flash` (toasts + confirmation dialog).

## Behaviour (`liquid-glass.js`)

- **Theme**: `.theme-toggle` switches `data-theme` on `<html>`, saves it in a cookie (read by the server, so the
  first paint is already right — no flash) and `localStorage`. Without a saved choice, the OS preference is used.
- **Sidebar**: collapses to icons on desktop (remembered); becomes a drawer with scrim under 992 px; `Esc` closes it.
- **Confirmations**: any form with `data-confirm="…"` opens the glass dialog first (`data-confirm-title`,
  `data-confirm-ok`, `data-confirm-tone="primary"`).
- **Busy and loading**: submit buttons show a spinner; filter forms with `data-table="id"` dim the table.
  `data-autosubmit` on a select submits its form.
- **Quick add to cart**: forms with `data-ajax-cart` post via `fetch` (with the anti-forgery token) and update
  the cart badge; they fall back to a normal post.
- **Charts**: `<canvas data-chart='{"type":"line|bar|doughnut","labels":[],"values":[],"money":true}'>` is drawn
  with Chart.js in theme colours and redrawn when the theme changes.
- **Toasts**: TempData flash messages become toasts; `window.spToast(type, message)` for scripts.

## Accessibility

Skip link, landmarks, visible `:focus-visible` rings, `aria-current` on navigation and filters, `aria-sort`
on sortable headers, labelled icon buttons, live regions for toasts, `prefers-reduced-motion` and
`prefers-reduced-transparency` respected, solid fallbacks when `backdrop-filter` is unsupported, print styles
for invoices. All scripts are external or carry the CSP nonce.
