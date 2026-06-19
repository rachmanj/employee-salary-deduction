**Purpose**: Current system architecture for emp-adv  
**Last Updated**: 2026-06-19

# Employee Advance App — Architecture

## Overview

HRIS app for employee salary deduction administration, payroll recap upload, dashboards, and external API access. Master employee/project/department data syncs from ARKA-HERO.

**Implementation status (2026-06-19)**: Phases 1–5 complete. Payroll recap supports two upload formats (`project_by_klasifikasi` and `klasifikasi_by_project`). Dashboard has Yearly/Monthly tabs with salary and headcount charts.

## Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12, PHP 8.2 |
| Frontend | Inertia + React 19, Vite 6 |
| UI | **Ant Design 6** (`antd`, `@ant-design/icons`); Tailwind retained minimally for legacy Breeze component files |
| Auth | Laravel Breeze (Inertia/React), username or email login |
| RBAC | spatie/laravel-permission ^6.25 |
| Excel | maatwebsite/excel 3.1 |
| Charts | recharts |
| DB | MySQL (`emp_adv_db` local); SQLite optional |

## Frontend Structure

```mermaid
flowchart TD
    app[app.jsx]
    antd[AntdProvider]
    inertia[Inertia App]
    guest[GuestLayout]
    appLayout[AppLayout]
    pages[Domain Pages]

    app --> antd --> inertia
    inertia --> guest
    inertia --> appLayout --> pages
    appLayout --> flash[FlashListener / toasts]
```

| File | Role |
|------|------|
| [`resources/js/app.jsx`](../resources/js/app.jsx) | Inertia bootstrap; wraps app in `AntdProvider`; imports `antd/dist/reset.css` |
| [`resources/js/Providers/AntdProvider.jsx`](../resources/js/Providers/AntdProvider.jsx) | `ConfigProvider` theme (dark default), `App` context, theme toggle via `localStorage.theme` |
| [`resources/js/Layouts/AppLayout.jsx`](../resources/js/Layouts/AppLayout.jsx) | Authenticated shell: `Layout` + `Sider` + `Menu`, header, user dropdown, dark/light toggle |
| [`resources/js/Layouts/GuestLayout.jsx`](../resources/js/Layouts/GuestLayout.jsx) | Auth pages: centered `Card`, `token.colorBgLayout` background |
| [`resources/js/Components/Toast.jsx`](../resources/js/Components/Toast.jsx) | `FlashListener` — Inertia flash → Ant Design `message` |
| [`resources/js/utils/format.js`](../resources/js/utils/format.js) | `formatCurrency`, `typeTagColor` helpers |
| [`resources/js/utils/payrollReport.js`](../resources/js/utils/payrollReport.js) | Payroll grouping, pivot builder, tax-highlight helpers |
| [`resources/js/Components/PayrollReportGroupedTable.jsx`](../resources/js/Components/PayrollReportGroupedTable.jsx) | Grouped table for `project_by_klasifikasi` format |
| [`resources/js/Components/PayrollReportPivotTable.jsx`](../resources/js/Components/PayrollReportPivotTable.jsx) | Pivot table for `klasifikasi_by_project` format |

**Theme**: Dark mode is default when `localStorage.theme` is unset. Toggle persists in `localStorage`. Guest and app layouts both respect Ant Design tokens.

**Critical pattern**: `FlashListener` must render inside the Inertia tree (e.g. in `AppLayout`), not wrap `<App>` in `app.jsx` — otherwise React crashes and pages render blank.

## Domain Models

- `Employee`, `Project`, `Department` — synced from HERO
- `DeductionCategory`, `Deduction` — salary deductions (ON-SLIP / OFF-SLIP)
- `DeductionReport` — generated monthly pivot Excel reports (draft/locked, stored under `storage/app/deduction-reports/`)
- `PayrollReport`, `PayrollReportLine` — uploaded recap gaji (one report per year/month; lines are detail rows only)

### Payroll reports (`payroll_reports` + `payroll_report_lines`)

One report per `(period_year, period_month)`. `report_format` discriminates upload template:

| `report_format` | Excel layout | Importer |
|-----------------|--------------|----------|
| `project_by_klasifikasi` (default) | Rows = Project × Klasifikasi; cols = Gaji, Kompensasi, Pajak | [`PayrollReportImport.php`](../app/Imports/PayrollReportImport.php) |
| `klasifikasi_by_project` | Rows = Klasifikasi; cols = Project × (jumlah karyawan, Nilai); 2-row merged header | [`PayrollReportKlasifikasiImport.php`](../app/Imports/PayrollReportKlasifikasiImport.php) |

Format auto-detected on upload: first cell `Klasifikasi` + second row contains `jumlah karyawan` → new format.

#### Line columns (`payroll_report_lines`)

| Column | `project_by_klasifikasi` | `klasifikasi_by_project` |
|--------|--------------------------|--------------------------|
| `project_code`, `classification` | From Excel | From pivoted Excel |
| `salary`, `compensation`, `tax` | From Excel | Stored as 0 |
| `employee_count` | null | From jumlah karyawan column |
| `total` | `salary + compensation + tax` (or explicit TOTAL col) | Nilai column value |

**Display** (format-aware on Show/Upload):
- `project_by_klasifikasi` → [`PayrollReportGroupedTable`](../resources/js/Components/PayrollReportGroupedTable.jsx) — per-project subtotals in UI; tax highlight for Staff/Non Staff
- `klasifikasi_by_project` → [`PayrollReportPivotTable`](../resources/js/Components/PayrollReportPivotTable.jsx) — matches Excel pivot layout

**Sample formats**: [`docs/project-payroll-by-clasifikasi.md`](project-payroll-by-clasifikasi.md), [`docs/employee-count-nilai-by-klasifikasi.md`](employee-count-nilai-by-klasifikasi.md)

### Deduction monthly reports (`deduction_reports`)

One pivot Excel per `(period_month, period_year)`. Generated via [`DeductionPivotExport.php`](../app/Exports/DeductionPivotExport.php), stored at `storage/app/deduction-reports/{year}-{month}.xlsx`.

| Column group | Notes |
|--------------|-------|
| NIK, Name | One row per employee with deductions in the period |
| Dynamic category columns | Active `deduction_categories` ordered by `sort_order` |
| Total ON-SLIP | Sum of `on_slip` categories |
| Total OFF-SLIP | Sum of `off_slip_personal` + `off_slip_cooperative` |
| Total Cooperative | Sum of `off_slip_cooperative` only |
| Grand Total | Total ON-SLIP + Total OFF-SLIP |

**Lifecycle**: `draft` (regenerate/delete allowed) → `locked` (immutable; no regenerate/delete). UI at `/deduction-reports`.

### Dashboard (`/dashboard`)

[`Dashboard.jsx`](../resources/js/Pages/Dashboard.jsx) uses Ant Design **Tabs**:

| Tab | Filters | Content |
|-----|---------|---------|
| **Yearly** | Year | YTD stats; Monthly Salary Total line chart; Monthly Jumlah Karyawan line chart (total + per project) |
| **Monthly** | Year + Month | Month total & headcount stats; per-project salary/total bar; per-project jumlah bar; report lines table |

**Monthly report table** features: multi-select project filter; toggle Salary/Compensation/Tax columns; column order Project → Classification → Jumlah → (optional cols) → Total; pagination.

[`DashboardController`](../app/Http/Controllers/DashboardController.php) props:

| Prop | Purpose |
|------|---------|
| `projectMonthlyTotals` | Salary/nilai per month with dynamic keys per `project_code` |
| `projectMonthlyEmployeeCounts` | Headcount per month with dynamic keys per `project_code` |
| `trackedProjectCodes` | Project codes in year's reports |
| `projectBreakdown` | Selected month per-project salary/total/employee_count |
| `selectedReport.lines` | Full detail rows for monthly table |
| `stats.selectedMonthTotal` / `selectedMonthEmployeeCount` | Values for filtered month (not hardcoded to December) |

- `ApiKey` — external API authentication
- `SyncLog` — HERO sync history
- `User` — app users with Spatie roles

## Routes

### Web (auth + verified)

- `/dashboard` — Yearly/Monthly payroll tabs (charts + filterable report table)
- `/deductions`, `/deductions/categories`, `/employees/{nik}/deductions`
- `/deduction-reports` — generate, download, lock, delete monthly deduction pivot Excel
- `/payroll-reports`, `/payroll-reports/upload`
- `/admin/sync` — HERO sync controls, logs, and tabbed employee/project/department tables
- `/admin/api-keys`
- `/profile` — Breeze profile (Ant Design forms)

### Auth (guest)

- `/login` — username or email + password
- Register / password reset routes (Breeze; Ant Design UI)

### API (`/api/v1`, `auth.apikey` middleware)

- `GET /employees/{nik}/deductions`
- `GET /payroll-reports`, `/payroll-reports/{id}/lines`, `/payroll-reports/summary`

## HERO Integration

- `App\Services\HeroApiService` calls HERO `/api/employees/active`, `/api/projects`, `/api/departments`
- `php artisan hero:sync` — daily scheduled via `routes/console.php`
- Config: `HERO_API_URL`, `HERO_API_KEY` in `.env`

## Roles

| Role | Permissions |
|------|-------------|
| admin | all |
| hr_staff | deductions.*, payroll.* |
| viewer | deductions.view, payroll.view |

Config slugs in [`config/roles.php`](../config/roles.php). Seeded via `RolePermissionSeeder`.

## Payroll Data Flow

```mermaid
flowchart TD
    ExcelOld[Excel PROJECT x KLASIFIKASI]
    ExcelNew[Excel KLASIFIKASI x PROJECT]
    Detect[PayrollReportController detectReportFormat]
    ImportOld[PayrollReportImport]
    ImportNew[PayrollReportKlasifikasiImport]
    Report[payroll_reports.report_format]
    Lines[payroll_report_lines]
    Grouped[PayrollReportGroupedTable]
    Pivot[PayrollReportPivotTable]
    Dash[DashboardController]

    ExcelOld --> Detect
    ExcelNew --> Detect
    Detect -->|project_by_klasifikasi| ImportOld
    Detect -->|klasifikasi_by_project| ImportNew
    ImportOld --> Lines
    ImportNew --> Lines
    ImportOld --> Report
    ImportNew --> Report
    Report --> Lines
    Lines -->|old format| Grouped
    Lines -->|new format| Pivot
    Lines --> Dash
```

## Data Flow

```mermaid
flowchart TD
    HERO[ARKA-HERO API]
    Sync[HeroApiService]
    DB[(MySQL)]
    UI[Inertia React + AntD]
    API[External Apps]

    HERO --> Sync --> DB
    DB --> UI
    DB --> API
    UI --> DB
```

## Key Files

- [`app/Services/HeroApiService.php`](../app/Services/HeroApiService.php)
- [`app/Imports/PayrollReportImport.php`](../app/Imports/PayrollReportImport.php)
- [`app/Imports/PayrollReportKlasifikasiImport.php`](../app/Imports/PayrollReportKlasifikasiImport.php)
- [`app/Http/Middleware/AuthApiKey.php`](../app/Http/Middleware/AuthApiKey.php)
- [`app/Http/Controllers/DashboardController.php`](../app/Http/Controllers/DashboardController.php)
- [`resources/js/Layouts/AppLayout.jsx`](../resources/js/Layouts/AppLayout.jsx)
- [`resources/js/Pages/Dashboard.jsx`](../resources/js/Pages/Dashboard.jsx) — Yearly/Monthly tabs, salary + headcount charts, filterable report table
- [`resources/js/Pages/PayrollReports/Show.jsx`](../resources/js/Pages/PayrollReports/Show.jsx)
- [`resources/js/Pages/PayrollReports/Upload.jsx`](../resources/js/Pages/PayrollReports/Upload.jsx)
- [`resources/js/Pages/Auth/Login.jsx`](../resources/js/Pages/Auth/Login.jsx)
- [`routes/web.php`](../routes/web.php), [`routes/api.php`](../routes/api.php)
- [`docs/api-guide.md`](api-guide.md)

## Local Development

```text
php artisan serve          # http://127.0.0.1:8000
npm run dev                # Vite HMR
php artisan migrate --seed # roles, categories, demo data
```

Default admin: `admin` / `password` (or `admin@emp-adv.local` / `password`).

## Known Follow-ups

- Remove unused Breeze UI components (`TextInput`, `PrimaryButton`, etc.) and duplicate npm deps (React 18/19, Inertia 2/3 in `package.json`)
- Connect production HERO credentials and upload sample payroll Excel to populate dashboard charts
- `daisyui` still in `package.json` but no longer used in active layouts
