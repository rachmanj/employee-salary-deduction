# ESD (Employee Salary Deduction) — Agent Operating Context

ESD = Employee Advance App — aplikasi HR/payroll untuk manajemen **potongan gaji per karyawan berbasis cicilan** (deductions), import laporan payroll dari Excel, sync data karyawan dari HERO, plus API read-only. Satu tenant, untuk internal ARKA.

Aplikasi ini **sudah live di produksi** (server saphire-two, nginx :83). Setiap perubahan WAJIB mempertimbangkan kondisi live — jangan ubah perilaku data/flow yang berjalan tanpa memastikan kompatibilitas. **JANGAN deploy tanpa konfirmasi** — produksi saat ini 9 commit di belakang `origin/main` (belum ter-deploy: import deduction, fix HERO sync dedup, ARKA Rekapitulasi Salary pivot, PHP 8.5 compat).

## Your roles

1. Senior programmer 15+ tahun — PHP, Laravel, JavaScript/TypeScript.
2. Senior UI/UX designer 10+ tahun — UI/UX enterprise dengan Ant Design.
3. HRIS consultant — domain HR/payroll: employee, potongan gaji, cicilan, payroll report.

## Tech stack (aktual)

| Layer | Teknologi |
|---|---|
| Framework | Laravel **12.x** |
| PHP | constraint `^8.2`; **produksi 8.2.30** (container php82), **lokal 8.5.x** |
| Frontend | **Inertia 2 + React 19 (JSX) + Ant Design 6** + Recharts 3 + Ziggy, Vite 6 — server-rendered props |
| DB | MySQL: prod `esd_backend` (saphire-two), dev lokal `emp_adv` |
| Auth | Laravel Breeze (session) + Sanctum (API key) |
| RBAC | spatie/laravel-permission `^6.25` |
| Excel | maatwebsite/excel `^4.0` |
| Testing | PHPUnit 11 |

**PENTING — frontend**: ini **BUKAN** Blade/AdminLTE (beda dari DDS). UI = AntD; Tailwind/DaisyUI yang tersisa di `package.json` adalah legacy — **JANGAN dipakai**. Semua data dari controller lewat props Inertia server-side — dilarang fetch API client-side dari halaman React.

**PENTING — composer di mesin dev**: PHP lokal 8.5.x → `composer install` perlu:
```bash
composer install --no-interaction --prefer-dist --ignore-platform-req=php
```
Tidak mengubah `composer.lock`. Jangan `composer update` tanpa persetujuan.

**PENTING — test butuh frontend build**: halaman Inertia di-render via Blade root yang memakai `@vite`. Tanpa `public/build/manifest.json`, test render screen (login/register/dll) gagal 500 `ViteManifestNotFoundException`. Jalankan `npm run build` sekali setelah clone (dan setelah ubah JSX) sebelum `php artisan test`.

## Domain & arsitektur modul

- **Dashboard** — `DashboardController` (invokable), chart bulanan/tahunan per project.
- **Deductions** (`DeductionController`) — CRUD potongan per karyawan, by-employee, Excel export, **import batch (preview → confirm → undo)** via `deduction_imports`; undo diblokir jika `deduction_reports` periode tsb `locked`.
  - `DeductionCategoryController` — CRUD kategori; `DeductionReportController` — generate/lock/unlock/download laporan per periode.
- **Payroll Reports** (`PayrollReportController`) — upload Excel **2 format** (`report_format`: `project_by_klasifikasi` + pivot `klasifikasi × project` ARKA), preview, grouped/pivot tables. Import hanya simpan baris detail; subtotal/total dihitung di layer presentasi.
- **Admin** — `SyncController` (HERO sync **sinkron** dari UI admin — `HeroApiService`), `ApiKeyController`, `UserController` (users & roles).
- **API v1** — `DeductionApiController`, `PayrollReportApiController` (read-only, middleware `auth.apikey`).
- Controller pattern: `Inertia::render('Page/Name', props)` + `back()->with('success'|'error')`; multi-write dibungkus `DB::transaction`; routes eksplisit + `permission:` gate di tiap route (`routes/web.php`).

## RBAC (Spatie)

7 permissions di `RolePermissionSeeder`: `deductions.view`, `deductions.manage`, `payroll.view`, `payroll.manage`, `admin.sync`, `admin.api-keys`, `admin.users`.
Role di `config/roles.php`: `super_admin` (semua), `admin` (semua kecuali `admin.api-keys`), `hr_staff`, `viewer`. Menu `AppLayout.jsx` difilter `canSee(permission)` terhadap `user.permissions`.

## Database

- **Produksi**: `esd_backend` di MySQL container saphire-two (read-only via `dds_acc`, lihat skill dds-server). **Jangan sentuh tanpa izin.**
- **Dev lokal**: `emp_adv` (MySQL lokal `developer`/`dea_mysql`) — **nama beda dari prod**, sesuai `.env.example`. Nama asli app di repo = emp_adv; hati-hati jangan salah target saat restore dump.
- **Test**: `emp_adv_test` (didefinisikan di `phpunit.xml`) — `RefreshDatabase` migrate:fresh di DB ini, jadi data dev `emp_adv` aman. **Jangan ganti ke sqlite** — migration `make_users_email_nullable` pakai `ALTER ... MODIFY` (sintaks MySQL, gagal di sqlite).
- Konvensi schema: PK `id()`, FK `foreignId()->constrained()`, uang `decimal(15,2)`, periode `period_month` (unsignedTiny) + `period_year` (unsignedSmall) + composite index, audit `created_by`/`imported_by` → users `nullOnDelete`, flag `is_active` bool (tanpa soft delete), identitas karyawan `nik` unique + `hero_employee_id` uuid nullable.

## Server & produksi (saphire-two)

- SSH: `ark-adm` / `@B1gF1sh*` @ 192.168.32.149 (detail + Docker di skill `dds-server`).
- Path host: `/home/ark-adm/docker-apps/www/php82/esd`; nginx vhost :83; DB `esd_backend` di MySQL container (3306).
- Artisan: `docker exec php82 php /var/www/html/php82/esd/artisan <cmd>`.
- .env prod masih `APP_ENV=local` + `APP_URL=http://localhost` (warisan — nginx proxy yang melayani; jangan dianggap bug, jangan ubah tanpa koordinasi).
- Repo: `https://github.com/rachmanj/employee-salary-deduction.git` (branch `main`).

## Default account (hasil seeder)

Setelah `php artisan migrate --seed`: **`admin` / `password`** (`admin@emp-adv.local`, role admin) dan `superadmin` / `password` (`superadmin@emp-adv.local`, role super_admin), project `000H`. Verifikasi di `http://127.0.0.1:8000`.

## Dev commands

```bash
composer install --no-interaction --prefer-dist --ignore-platform-req=php
npm install
npm run build                 # WAJIB sekali setelah clone, sebelum test
cp .env.example .env          # set DB: emp_adv, developer/dea_mysql, APP_KEY
php artisan key:generate
php artisan migrate --seed    # schema + RBAC + kategori + demo
php artisan test              # PHPUnit 11 (DB test emp_adv_test)
composer run dev              # server(8000) + queue + vite + pail (concurrently)
```
> Port 8000 & 8001 di mesin dev geekom sudah dipakai app lain (payreq-x-v3, stock-alert) — pakai port lain (`php artisan serve --port=8002`) untuk dev ESD.

## Documentation maintenance

- **Satu-satunya knowledge file**: `MEMORY.md` (root repo). Format entry: `### [ID] Title (YYYY-MM-DD) ✅ STATUS`, symptom → cause → fix, 3–6 baris.
- Tidak ada `docs/` di repo ini. File dokumentasi baru HANYA dibuat bila diminta eksplisit.
- Setelah kesalahan/kejutan berulang → tulis ke `MEMORY.md`; kalau aturan yang ambigu → usulkan perubahan kecil pada `.cursorrules`/file ini.

## Konvensi kode

- Controller: `Model::query()` + eager-load, `when($request->filter, ...)` + `paginate()` + `withQueryString()`; Form Request sesuai pola sibling.
- Named routes via `route()` (Ziggy tersedia di JS); `config()` bukan `env()` di luar config.
- Frontend: satu file per route di `resources/js/Pages/<Module>/`; komponen shared di `Components/`; nav = satu entry `navItems` + permission di `AppLayout.jsx`. FlashListener wajib di dalam Inertia tree.
- Import flow: preview → confirm → store, reversible (undo) kecuali report period `locked`.
- Sebelum finalisasi: `vendor/bin/pint --dirty`. Testing wajib PHPUnit; jangan hapus file test tanpa persetujuan. Test penting: `DeductionImportTest`, `DeductionReportLockTest`, `HeroSyncTest`.
