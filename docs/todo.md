**Purpose**: Track current work and immediate priorities  
**Last Updated**: 2026-06-19

# Current Tasks

## Working On Now

_(None — payroll dual-format support and dashboard tab improvements complete.)_

## Up Next

- `[ ] P2: Connect HERO_API_URL + HERO_API_KEY in production .env and verify hero:sync`
- `[ ] P2: Upload sample payroll Excel in `docs/employee-count-nilai-by-klasifikasi.md` format and validate dashboard Yearly/Monthly tabs`
- `[ ] P3: Remove unused Breeze UI components and clean duplicate npm deps (React/Inertia versions)`
- `[ ] P3: Remove daisyui from package.json if no longer referenced`
- `[ ] P3: Koperasi MAJU API integration (future — manual cooperative deductions for now)`

## Recently Completed

- `[done] P0: Laravel Breeze auth (Inertia/React) with username-or-email login` (2026-06-11)
- `[done] P0: Spatie permission migrations, config/roles.php, RolePermissionSeeder` (2026-06-11)
- `[done] P0: App shell — sidebar, navbar, dark mode, toast (initially DaisyUI; migrated to AntD)` (2026-06-11)
- `[done] P1: HERO sync — HeroApiService, hero:sync command, admin sync UI` (2026-06-11)
- `[done] P1: Deduction categories + deductions CRUD, per-employee view, Excel export` (2026-06-11)
- `[done] P1: Payroll report upload/preview, dashboard with recharts` (2026-06-11)
- `[done] P1: API keys + public API v1 + docs/api-guide.md + in-app API docs` (2026-06-11)
- `[done] P1: UI migration to Ant Design — AppLayout, GuestLayout, all domain + auth + profile pages` (2026-06-11)
- `[done] P2: Dark mode as default theme; GuestLayout uses Ant Design tokens` (2026-06-11)
- `[done] P2: Fix blank login page (FlashListener outside Inertia context)` (2026-06-11)
- `[done] P2: HERO Sync page — tabbed Employees/Projects/Departments tables with search and pagination` (2026-06-12)
- `[done] P1: Payroll report table rebuild — CLASIFIKASI format import, UI subtotals, tax highlight, drop is_subtotal` (2026-06-15)
- `[done] P1: Deduction monthly pivot Excel reports — generate, store, lock, download (`/deduction-reports`)` (2026-06-15)
- `[done] P1: Deduction report lock auto-increments paid_installments; unlock reverses; delete-file removes Excel only` (2026-06-15)
- `[done] P2: Dashboard monthly chart — per-project line series + right-aligned report table currency columns` (2026-06-15)
- `[done] P1: Payroll dual-format support — klasifikasi×project pivot import, employee_count, PayrollReportPivotTable` (2026-06-19)
- `[done] P2: Dashboard Yearly/Monthly tabs — salary + jumlah karyawan charts, filterable report table with column toggles` (2026-06-19)

## Quick Notes

- Default admin: `admin` / `password` or `admin@emp-adv.local` / `password`
- Dev URL: `http://127.0.0.1:8000` (not port 3000 — see `MEMORY.md` [005])
- MySQL database: `emp_adv_db` (see `.env`)
- UI stack: Ant Design 6; dark mode default when `localStorage.theme` unset
- Architecture and decisions: `docs/architecture.md`, `docs/decisions.md`
