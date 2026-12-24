# AulaCore UI Design System

This document is the visual source of truth for UI-1 through UI-5. New module screens must follow these rules and use the shared tokens and components introduced in UI-0. UI-0 changes the shell and global skins only; module-specific content remains in its current form until its assigned wave.

## Direction and scope

- Design for fast, calm school administration: modern, minimal, fresh, spacious, legible, and productivity-focused. Stripe, Linear, and Notion are references for clarity, not templates to copy.
- Avoid generic dashboard grids made from rows of identical heavy square cards. Use hierarchy, whitespace, clear typography, and selective emphasis instead of decoration for its own sake.
- Preserve all business behavior and functional hooks when updating a screen: routes, policies, permissions, middleware, form names, IDs, `data-*` attributes, request endpoints, and AJAX response contracts.
- Use local assets only. Preserve the request nonce and strict CSP; do not add CDNs, inline event handlers, or scripts without the response nonce.

## Theme axes and tokens

The root element carries two independent preferences:

- `data-mode="light|dark"` selects the surface mode.
- `data-palette="petroleo|azul|esmeralda|terracota|grafito"` selects the institutional accent palette.
- Keep `data-bs-theme` synchronized with `data-mode` for Bootstrap compatibility.
- The default is Petróleo AulaCore in light mode. Either control must work in all ten combinations; changing mode must not reset the palette.
- Use CSS custom properties instead of literal palette colors in new module styles. The available tokens are `--ac-bg`, `--ac-surface`, `--ac-surface-elevated`, `--ac-border`, `--ac-text`, `--ac-text-muted`, `--ac-accent`, `--ac-accent-soft`, `--ac-accent-hover`, `--ac-ring`, `--ac-success`, `--ac-warning`, `--ac-danger`, and `--ac-info`.
- Use `window.AppCore.getThemeTokens()` for chart colors. It reads the active theme, so charts can be refreshed when either root attribute changes.
- Keep foreground and background pairs at WCAG AA contrast at minimum (4.5:1 for normal text, 3:1 for large text and non-text UI). Prefer AAA for body text. Never rely on color alone to convey status.

## Typography and numbers

- Use the locally hosted Manrope or Instrument Sans fonts; do not add a remote font dependency.
- Page title: `1.35rem–1.5rem`, weight `700`, `letter-spacing: -0.02em`.
- Section title: `1rem–1.05rem`, weight `650` or the nearest available local font weight.
- Body: `0.875rem` / `14px`, `line-height: 1.5`.
- Labels and metadata: `0.78rem–0.8125rem`; micro-badges: `0.75rem`.
- Apply `font-variant-numeric: tabular-nums` to amounts (`S/`), DNI, codes, percentages, and grades.

## Icons, containers, and status

- Icons must have a functional purpose that improves scanning or interaction. Do not add icons to every label or decorative corner.
- Do not place every icon in a generic square badge. When hierarchy needs an icon container—such as an avatar, key KPI, modal heading, or empty state—use a soft circle (`rounded-circle` or `border-radius: 50%`) with an 8%–14% accent tint.
- Status indicators use rounded pill badges with a small dot and a soft/translucent status tint. Maintain readable text contrast in both modes and include a textual status.
- Use `resources/views/components/ui/badge.blade.php` with `success`, `warning`, `danger`, `info`, or `neutral` variants. Do not create a second status-color system in module CSS.

## Interaction, dialogs, and empty states

- Hover and active feedback should use the current `--ac-accent` and a subtle surface tint. Keyboard `:focus-visible` must have a soft, visible ring using `--ac-ring`.
- Respect reduced-motion preferences. Keep transitions brief and purposeful.
- Dialogs have a clear header, an airy body, and a footer with visible action hierarchy. Their surface, text, border, and buttons must follow active tokens in both modes.
- Empty states explain what is absent and, when possible, give the next useful action. Use `resources/views/components/ui/empty-state.blade.php`.

## Shared Blade components

Use the reusable components under `resources/views/components/ui/` for new module work:

- `<x-ui.theme-bootstrap>` migrates appearance preferences and sets both root axes before first paint; `<x-ui.mode-toggle>` is the accessible light/dark switch.
- `<x-ui.page-header title="…" description="…" eyebrow="…">` for page-level title, context, and optional `actions` slot.
- `<x-ui.stat-card label="…" value="…" icon="…">` for a concise KPI; reserve it for a meaningful summary, not every number on a page.
- `<x-ui.badge variant="success|warning|danger|info|neutral">` for compact state labels.
- `<x-ui.empty-state title="…" description="…" icon="…">` for genuinely empty collections and search results.
- `<x-ui.table-shell density="standard|compact">` to provide the rounded, bordered table surface. Compact tables opt into density `compact`; their DataTables initializer uses page length `5` and `[5, 10, 25, 50]`.
- `<x-ui.mode-toggle>` and `<x-ui.theme-bootstrap>` keep the two appearance controls and the prepaint preference migration consistent on authenticated and guest pages.

## Tables and DataTables 2.3.8

- Wrap tables in `<x-ui.table-shell>` when building new module screens. The global DataTables skin is also applied to existing DataTables without changing their markup or AJAX contracts.
- The shell has a `14–16px` radius, one hairline token border, hidden outer overflow, and a clean surface. Rows have comfortable padding, subtle separators, and an accent-tinted hover state.
- Keep toolbar controls in a clear, responsive row. Search uses the integrated search glyph and pill input; the length selector and filters remain visible and keyboard-accessible.
- Main tables use `window.AppCore.initDataTable(table, options)` with page length `10` and length menu `[10, 25, 50, 100]`. Compact tables use `density: 'compact'` (or `data-table-density="compact"`) for page length `5` and `[5, 10, 25, 50]`.
- Keep DataTables language Spanish and preserve every current endpoint, filter, column contract, action hook, and server-side behavior. The server-side parameter parser accepts a minimum of `5` while retaining `10` as its default.
- The secondary expense table in Tesorería uses compact density; its receipts table and the student register remain standard-density primary tables.
- Do not add jQuery outside DataTables and its dependent plugins.

## Shell and responsive behavior

- Keep the sidebar quiet and scannable, grouped with discreet labels and a soft accent pill for the active link. Mobile navigation opens and closes through the existing accessible menu control.
- Keep context selectors, theme palette, mode toggle, notifications, and account actions legible without overlap. Test at `1440×900` and `390×844`; the document shell must not create horizontal overflow.
- Preserve existing IDs and `data-*` selectors used by tests and JavaScript. Theme mode and palette remain independent and persist across reloads.
