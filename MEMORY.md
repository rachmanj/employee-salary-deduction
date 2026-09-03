**Purpose**: AI's persistent knowledge base for project context and learnings  
**Last Updated**: 2026-09-03

## Memory Maintenance Guidelines

- Entry format: `### [ID] Title (YYYY-MM-DD) ✅ STATUS`
- Keep entries 3–6 lines; actionable symptom → cause → fix.
- Archive to `memory-YYYY-MM.md` if file exceeds ~500 lines.

---

## Project Memory Entries

### [001] Spatie Permission 7.x blocked on PHP 8.2 (2026-06-05) ✅ COMPLETE

**Challenge**: `composer require spatie/laravel-permission` resolved to 7.x requiring PHP 8.3+.  
**Solution**: Use `"spatie/laravel-permission": "^6.25"` in `composer.json`. On PowerShell, quote constraints: `composer require "spatie/laravel-permission:^6.25"`.  
**Learning**: Check `composer show … --all` and local `php -v` before picking major versions.

### [002] RBAC wired in code but not in database (2026-06-05) ✅ COMPLETE

**Challenge**: Permission tables were not published initially.  
**Solution**: Migration `2026_06_11_145521_create_permission_tables.php` + `RolePermissionSeeder`; run `php artisan migrate --seed`.  
**Learning**: Package install ≠ schema; grep migrations for `create_permission_tables`.

### [003] Missing config/roles.php (2026-06-05) ✅ COMPLETE

**Challenge**: `User::isAdminUser()` relied on fallback slug.  
**Solution**: Added `config/roles.php`; documented in `docs/decisions.md`.  
**Learning**: Grep for `config('roles` when auditing RBAC.

### [004] Database tooling preference (2026-06-05) ✅ COMPLETE

**Decision**: Per `.cursorrules`, use **MySQL MCP** for read-only data inspection instead of `php artisan tinker` when exploring MySQL data.  
**Learning**: Use Artisan for migrations, seed, cache, queues; MCP for SELECT/counts/schema exploration.

### [005] Dev URL vs .cursorrules verification (2026-06-05) ✅ COMPLETE

**Challenge**: `.cursorrules` says to verify with Chrome DevTools at `http://localhost:3000`; Laravel `php artisan serve` defaults to port **8000**, and this repo has no Next.js app on 3000.  
**Solution**: For this project, test at `http://127.0.0.1:8000` (or `APP_URL`) unless a separate frontend on 3000 is added.  
**Learning**: Treat port 3000 rule as template mismatch until stack includes a Node app on that port.

### [007] Full app implementation baseline (2026-06-11) ✅ COMPLETE

**Scope**: Breeze auth, **Ant Design (antd)** layout, HERO sync, deductions, payroll upload, dashboard, API keys + v1 API.  
**Default admin**: username `admin`, password `password`.  
**Migration order**: employees must migrate before deductions (timestamps 145605 → 145607).

### [008] UI migrated from DaisyUI to Ant Design (2026-06-11) ✅ COMPLETE

**Stack**: `antd`, `@ant-design/icons`; `AntdProvider` wraps Inertia app in `resources/js/app.jsx`.  
**Layout**: `AppLayout` (sidebar + header + dark mode); `GuestLayout` for auth cards.  
**Fixed shell**: Sider `position: fixed` (full viewport height); header `position: sticky`; inner layout `marginLeft` tracks sider width (240 / 80 / 0 mobile collapsed).  
**Toasts**: `FlashListener` must live inside Inertia tree (`AppLayout`), not wrapping `<App>` in `app.jsx` — otherwise login blank screen.  
**Verify**: `http://127.0.0.1:8000` with `php artisan serve` + `npm run dev`.

### [009] Dark mode default + guest page theming (2026-06-11) ✅ COMPLETE

**Change**: `AntdProvider` defaults to dark when `localStorage.theme` unset; `GuestLayout` uses `token.colorBgLayout` not `#f5f5f5`.  
**Learning**: Hardcoded light backgrounds bypass Ant Design dark algorithm.

### [010] Blank dashboard — missing InputNumber import (2026-06-11) ✅ COMPLETE

**Symptom**: `/dashboard` blank screen, `#app` empty.  
**Cause**: `Dashboard.jsx` used `InputNumber` without importing from `antd` → ReferenceError.  
**Fix**: Add `InputNumber` to antd import. Same class of bug as [008] FlashListener placement.

### [011] HERO Sync Now appeared to do nothing (2026-06-11) ✅ COMPLETE

**Symptom**: Clicking Sync Now on `/admin/sync` — no logs, counts unchanged, no feedback.  
**Cause**: `SyncController` dispatched `HeroSyncJob` to database queue; no `queue:work` running. Also `HERO_API_URL` empty in `.env`.  
**Fix**: Admin UI runs `HeroApiService::sync()` synchronously; warning alert + error/success toasts; scheduled `hero:sync` still uses artisan command.

### [012] Payroll report format — no TOTAL column, UI-computed subtotals (2026-06-15) ✅ COMPLETE

**Symptom**: Upload of `PROJECT × CLASIFIKASI` Excel (gaji/kompensasi/pajak only) stored `total = 0`; subtotal rows never rendered.  
**Cause**: Import expected explicit TOTAL column and `is_subtotal` DB rows; source spreadsheet has neither.  
**Fix**: `PayrollReportImport` filters TOTAL rows, computes `total = gaji + kompensasi + pajak`; dropped `is_subtotal` column; `PayrollReportGroupedTable` renders per-project + grand totals in UI; tax cells highlighted yellow for Staff/Non Staff when `tax > 0`.  
**Learning**: Store only detail lines; aggregate subtotals in presentation layer. Sample format: `docs/project-payroll-by-clasifikasi.md`.

### [013] Dashboard monthly chart — per-project lines (2026-06-15) ✅ COMPLETE

**Change**: `DashboardController` passes `projectMonthlyTotals` + `trackedProjectCodes`; monthly line chart shows company Total plus one line per project across Jan–Dec.  
**Learning**: Recharts multi-series data = one row per month with dynamic keys per `project_code`.

### [014] Payroll pivot format — klasifikasi × project with jumlah & nilai (2026-06-19) ✅ COMPLETE

**Change**: New Excel template pivots rows as Klasifikasi and columns as Project × (jumlah karyawan, Nilai). Auto-detected via first cell `Klasifikasi` + subheader `jumlah karyawan`.  
**Fix**: `PayrollReportKlasifikasiImport` + `report_format` on `payroll_reports`; `employee_count` on lines; `PayrollReportPivotTable` for display. Old `project_by_klasifikasi` reports unchanged.  
**Learning**: Keep both importers; branch UI on `report_format`. Sample: `docs/employee-count-nilai-by-klasifikasi.md`.

### [015] Dashboard Yearly/Monthly tabs + report table controls (2026-06-19) ✅ COMPLETE

**Change**: `/dashboard` split into Yearly (YTD + Jan–Dec line charts) and Monthly (snapshot bars + report table). Monthly table: project multi-filter, toggle Salary/Compensation/Tax columns, Jumlah after Classification.  
**Learning**: Year filter global; month filter only on Monthly tab. `selectedMonthTotal` uses filtered month, not December.

### [016] Users & Roles module — super_admin, admin, viewer RBAC (2026-06-19) ✅ COMPLETE

**Roles**: `super_admin` (all perms incl. `admin.api-keys`, `admin.users`), `admin` (all except `admin.api-keys`), `hr_staff`, `viewer` (view-only; no API Keys, Users/Roles, HERO Sync menus).  
**Users**: `superadmin` / `superadmin@emp-adv.local` (super_admin, cannot delete or be edited by others); `admin` / `admin@emp-adv.local` (admin).  
**UI**: `/admin/users` — `UserController` + `Admin/Users.jsx`; nav gated by `admin.users` permission only (no role bypass in `AppLayout.canSee`).

### [017] Deduction Excel import with undo batches (2026-06-29) ✅ COMPLETE

**Flow**: `/deductions/import` — user selects category + period, uploads Excel/CSV with columns NIK + Amount; preview then confirm. Each import creates a `deduction_imports` batch; rows link via `deductions.deduction_import_id`.  
**Undo**: `/deductions/imports` — DELETE batch removes its deductions; blocked when `deduction_reports` for that period is `locked` (unlock report first).  
**Import class**: `App\Imports\DeductionImport` (parser); model `App\Models\DeductionImport` (batch). Tests: `tests/Feature/DeductionImportTest.php`.

### [020] ARKA payroll .xls quirks — payment details parsing (2026-09-03) ✅ COMPLETE

**Real file "Report Salary Juli 2026"**: bagian `RINCIAN PEMBAYARAN` (sheet bawah) — Via Bank Gaji = **AMOUNT per bank** (Mandiri/BPD/BNI/BCA; `=SUM` file membuktikan: 4 bank = 8.491.424.856 = total), BUKAN no. rekening. Via Cash = 11 baris (termasuk 0). Summary: Total Pembayaran/Total Salary/Selisih.  
**Quirks (penting utk parser)**: (1) index kolom TIDAK tetap (marker di col 3/5, label/value col 5/7, `PROGRAM GAJI` numpang di baris bank pertama) → parser wajib scan non-empty cells per row (2 sel terakhir = label+value; 1 sel = total grup). (2) Sel total/summary = **FORMULA tanpa cached value** — PhpSpreadsheet Xls reader mengembalikan string `=SUM(...)` walau readDataOnly; `WithCalculatedFormulas` TIDAK menolong utk .xls → **hitung sendiri**: bank total & cash subtotal = sum detail, payment_total = keduanya, salary_total = sum parsedRows, difference. (3) Test fixture harus meniru layout asli (offset kolom acak + formula), bukan layout rapi. Komponen UI: `PayrollReportPaymentDetails.jsx`; tabel `payroll_report_payments` (group bank/cash, label, amount, is_total, sort_order) + 3 kolom summary di payroll_reports. Commit 344159f (awal, salah asumsi) → ccf19e1 (fix real-file).

### [019] HERO API structure + employee deactivation (2026-09-03) ✅ COMPLETE

**API**: `GET {HERO_API_URL}/api/employees/active` → `{status, data:[...]}` — **unpaginated** (full active list; 1001 items). Item: `id` (INT = HERO employee id), `nik`, `employee:{fullname}` (TANPA id!), `position:{id,position_name,department}`, `project:{id,project_code,project_name}`, `is_active`.  
**Trap**: kolom `employees.hero_employee_id` = uuid nullable UNIQUE, tapi HERO id integer → mapping `$item['employee']['id']` selalu null (100% baris null). JANGAN isi int ke kolom uuid; kalau mau linkage HERO id → migration ubah kolom ke bigint dulu.  
**Deactivation** (commit 779c4bb): upsertEmployees men-set `is_active=0` + `synced_at=now()` utk NIK yg tidak ada di response `/active`; message sync log jadi "Synced {X} employees, deactivated {Y}". Prod 2026-09-03: 1382 → 1001 aktif / 381 nonaktif. CLI `hero:sync` tetap mencetak count saja — cek `sync_logs.message` untuk angka deactivated.

### [018] Local dev setup + prod gap (2026-09-03) ✅ COMPLETE

**DB naming**: prod MySQL = `esd_backend` (saphire-two); dev lokal = `emp_adv` (`developer`/`dea_mysql`) sesuai `.env.example` — nama BEDA dari prod. Test = `emp_adv_test` (via phpunit.xml) supaya `RefreshDatabase` tidak menghapus data dev. Jangan ganti test ke sqlite — migration `make_users_email_nullable` pakai `ALTER ... MODIFY` (MySQL-only).  
**Test butuh build**: 7 Breeze render-test gagal 500 `ViteManifestNotFoundException` tanpa `public/build/manifest.json` → jalankan `npm run build` setelah clone/sebelum test.  
**Prod status**: saphire-two :83 ada di commit `93e8bca` ("first commit 2") = 9 commit di belakang origin/main (import deduction, HERO sync dedup, ARKA Rekapitulasi pivot, maatwebsite ^4.0/PHP 8.5 compat belum ter-deploy). `.env` prod masih `APP_ENV=local` + `APP_URL=http://localhost` (warisan).  
**Composer lokal**: PHP 8.5 → `composer install --ignore-platform-req=php` (lock tetap utuh).  
**Port dev**: 8000 = payreq-x-v3, 8001 = stock-alert (server lama di geekom) → dev ESD pakai `--port=8002+`. AGENT.md ditambahkan di root (pola dds-laravel); phpunit.xml diarahkan ke `emp_adv_test`.

