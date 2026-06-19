**Purpose**: Record technical decisions and rationale for future reference  
**Last Updated**: 2026-06-19

# Technical Decision Records

---

## Decision: Laravel 12 application skeleton — 2026-06-05

**Context**: Greenfield HRIS employee-advance module; need maintainable PHP stack with auth, queues, and migrations.

**Options Considered**:

1. **Laravel 12 (chosen)**
   - Pros: Current LTS-style ecosystem, built-in auth patterns, queues, Blade + Vite, team familiarity.
   - Cons: Heavier than micro-framework for a tiny API-only service.
2. **API-only (Lumen / custom Slim)**
   - Pros: Smaller footprint.
   - Cons: Reinvent session/UI integration; poorer fit if admin UI is server-rendered.

**Decision**: Standard Laravel 12 project layout (`bootstrap/app.php`, single `AppServiceProvider`).

**Rationale**: Matches Laravel 11+ skeleton conventions in user rules; supports full HRIS workflows (web UI, jobs, mail) without splitting stacks early.

**Implementation**: Stock `laravel/laravel`-derived tree; `composer.json` requires `laravel/framework: ^12.0`.

**Review Date**: 2026-12-01 (revisit if splitting API vs admin UI).

---

## Decision: spatie/laravel-permission 6.x on PHP 8.2 — 2026-06-05

**Context**: Need roles/permissions for employee, approver, HR admin, and payroll roles. Initial `composer require` pulled 7.x which requires PHP 8.3+.

**Options Considered**:

1. **spatie/laravel-permission ^6.25 (chosen)**
   - Pros: Works on PHP 8.2 with Laravel 12; mature RBAC.
   - Cons: Not latest major until PHP upgraded.
2. **spatie/laravel-permission 7.x**
   - Pros: Newest features.
   - Cons: Requires PHP 8.3+ on this machine.
3. **Custom roles table**
   - Pros: Minimal dependency.
   - Cons: Reinvents caching, guards, middleware.

**Decision**: Pin `spatie/laravel-permission: ^6.25` in `composer.json`.

**Rationale**: Environment is PHP 8.2; 6.x is compatible and sufficient for role/permission middleware.

**Implementation**:
- `User` model uses `HasRoles`.
- Middleware aliases in `bootstrap/app.php`: `role`, `permission`, `role_or_permission`.
- Migration `2026_06_11_145521_create_permission_tables.php`; `RolePermissionSeeder` seeds roles.

**Review Date**: When upgrading host PHP to 8.3+.

---

## Decision: Database-backed session, cache, and queue (default env) — 2026-06-05

**Context**: `.env.example` targets simple local setup without Redis.

**Decision**: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

**Rationale**: Works with SQLite/MySQL without extra infrastructure; aligns with default migrations for `sessions`, `cache`, `jobs`.

**Implementation**: Migrations `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`, sessions in users migration.

**Review Date**: Before production load testing (may move cache/queue to Redis).

---

## Decision: SQLite as default local database — 2026-06-05

**Context**: Fast onboarding; `composer` post-create touches `database/database.sqlite`.

**Decision**: `DB_CONNECTION=sqlite` in `.env.example`.

**Rationale**: Zero-config local dev; MySQL available when matching production.

**Implementation**: `config/database.php`; switch via `.env` for MySQL MCP / shared dev DB.

**Review Date**: When schema grows or team needs shared MySQL fixtures.

---

## Decision: Admin role name via config with fallback — 2026-06-05

**Context**: `User::isAdminUser()` should not hardcode role string in multiple places.

**Decision**: Use `config('roles.admin', 'admin')` via [`config/roles.php`](../config/roles.php).

**Rationale**: Single source for role slugs used in code and seeders.

**Implementation**: `app/Models/User.php`; slugs seeded in `RolePermissionSeeder`.

**Review Date**: When defining full role matrix (employee, manager, HR, finance).

---

## Decision: Tailwind CSS 4 via Vite plugin — 2026-06-05 (superseded for UI)

**Context**: UI for advance workflows will need consistent enterprise styling.

**Decision**: `@tailwindcss/vite` + `tailwindcss` in `package.json`; Breeze auth stubs still reference Tailwind classes.

**Status**: **Superseded** for primary UI by Ant Design (2026-06-11). Tailwind remains for unused Breeze component files only.

**Review Date**: Remove Tailwind/DaisyUI when legacy components are deleted.

---

## Decision: Laravel Breeze + Inertia/React for auth and SPA shell — 2026-06-11

**Context**: Need session auth, profile, and server-driven React pages without a separate API for the admin UI.

**Options Considered**:

1. **Breeze Inertia/React (chosen)**
   - Pros: Official Laravel pattern; forms, auth routes, and middleware out of the box.
   - Cons: Brings default Tailwind components that must be replaced for custom UI.
2. **Livewire + Blade**
   - Pros: Simpler JS surface.
   - Cons: Less fit for chart-heavy dashboard and shared patterns with React ecosystem.

**Decision**: `laravel/breeze:^2.4` with Inertia/React; login accepts username or email via custom `LoginRequest`.

**Implementation**: `routes/auth.php`, `resources/js/Pages/Auth/*`, `HandleInertiaRequests` shares auth user + permissions.

**Review Date**: If splitting public API-only clients from admin UI.

---

## Decision: Ant Design as primary UI library — 2026-06-11

**Context**: Initial implementation used DaisyUI sidebar/layout. User requested enterprise UI with Ant Design.

**Options Considered**:

1. **Ant Design 6 (chosen)**
   - Pros: Rich enterprise components (Table, Form, Layout, Modal); consistent design system; dark algorithm built-in.
   - Cons: Larger bundle; must wrap app in `ConfigProvider` and `App` for message/modal context.
2. **Keep DaisyUI + Tailwind**
   - Pros: Smaller migration.
   - Cons: Does not match requested Ant Design UX.

**Decision**: Replace DaisyUI layouts and domain pages with `antd` + `@ant-design/icons`. Remove DaisyUI from active `tailwind.config.js`.

**Rationale**: Matches user requirement and `.cursorrules` React/enterprise UI direction.

**Implementation**:
- [`resources/js/Providers/AntdProvider.jsx`](../resources/js/Providers/AntdProvider.jsx) — theme + dark/light toggle
- [`resources/js/Layouts/AppLayout.jsx`](../resources/js/Layouts/AppLayout.jsx), [`GuestLayout.jsx`](../resources/js/Layouts/GuestLayout.jsx)
- All domain pages and auth/profile forms migrated to Ant Design components
- Toasts via `FlashListener` inside `AppLayout` (not at Inertia root)

**Review Date**: After bundle-size review; consider lazy-loading heavy pages (Dashboard/recharts).

---

## Decision: Dark mode as default theme — 2026-06-11

**Context**: Guest login page had hardcoded light gray background (`#f5f5f5`); user requested dark background and dark mode by default.

**Decision**: Default `isDark` to `true` when `localStorage.theme` is unset; persist user toggle in `localStorage.theme`. Guest layout uses `theme.useToken().colorBgLayout` instead of fixed colors.

**Rationale**: Consistent dark experience on login and app; respects explicit user choice once toggled.

**Implementation**: `AntdProvider` initializer; `GuestLayout` uses Ant Design tokens for background and logo color.

**Review Date**: If adding system `prefers-color-scheme` detection alongside manual toggle.

---

## Decision: Payroll subtotals computed in UI, not stored in DB — 2026-06-15

**Context**: Source payroll Excel uses `PROJECT × CLASIFIKASI` rows with gaji/kompensasi/pajak only — no TOTAL column and no subtotal rows (see `docs/project-payroll-by-clasifikasi.md`). Initial schema stored `is_subtotal` rows from spreadsheets that included TOTAL lines.

**Options Considered**:

1. **Store detail lines only; compute subtotals in UI (chosen)**
   - Pros: Matches actual upload format; avoids duplicate/derived data; simpler import.
   - Cons: API consumers must aggregate if they need project totals.
2. **Generate and store subtotal rows on import**
   - Pros: API returns ready-made totals.
   - Cons: Redundant with detail lines; harder to keep in sync if line edits added later.

**Decision**: Drop `is_subtotal` column; import skips rows containing `TOTAL`; compute `total = salary + compensation + tax` per line when Excel has no TOTAL column. Render per-project and grand totals in `PayrollReportGroupedTable`.

**Implementation**:
- Migration `2026_06_15_132102_drop_is_subtotal_from_payroll_report_lines_table.php`
- [`app/Imports/PayrollReportImport.php`](../app/Imports/PayrollReportImport.php)
- [`resources/js/Components/PayrollReportGroupedTable.jsx`](../resources/js/Components/PayrollReportGroupedTable.jsx)
- Tax highlight: Staff / Non Staff rows with `tax > 0`

**Review Date**: If API clients need pre-aggregated project totals endpoint.

---

## Decision: Dual payroll upload formats with `report_format` discriminator — 2026-06-19

**Context**: Users changed the Excel template from `PROJECT × KLASIFIKASI` (gaji/kompensasi/pajak) to a pivoted `KLASIFIKASI × PROJECT` layout with jumlah karyawan and Nilai (see `docs/employee-count-nilai-by-klasifikasi.md`). Existing uploaded reports must remain readable.

**Options Considered**:

1. **Add columns + second importer; keep old data; branch UI by `report_format` (chosen)**
   - Pros: No data loss; both templates supported; normalized lines still queryable for dashboard/API.
   - Cons: Two code paths to maintain.
2. **Replace old format entirely**
   - Pros: Simpler codebase.
   - Cons: Breaks existing reports; rejected per user preference.

**Decision**: Add `employee_count` to lines and `report_format` to reports. Auto-detect format on upload. Store normalized rows as `(project_code, classification, …)` in both cases. Render `PayrollReportGroupedTable` or `PayrollReportPivotTable` based on format.

**Implementation**:
- Migrations `2026_06_19_093524_add_employee_count_to_payroll_report_lines_table.php`, `2026_06_19_093524_add_report_format_to_payroll_reports_table.php`
- [`app/Imports/PayrollReportKlasifikasiImport.php`](../app/Imports/PayrollReportKlasifikasiImport.php)
- [`resources/js/Components/PayrollReportPivotTable.jsx`](../resources/js/Components/PayrollReportPivotTable.jsx)

**Review Date**: If a third template variant appears — consider a strategy/registry pattern for importers.
