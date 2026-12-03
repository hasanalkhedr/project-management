# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Laravel 11 + Filament 3 admin application for a construction contracting company (شركة أبراج الريان للمقاولات). It covers projects/clients/contracts, finances (payments, expenses, transactions, profits, multi-currency), suppliers and materials, HR (employees, departments, job titles, leaves, employee contracts), and an integration with an external attendance system called **VitaHR**. There are no custom HTTP routes (`routes/web.php` is empty) — the entire UI is the Filament panel served at the site root (`->path('')`).

The UI is Arabic-first and RTL: labels go through `__()` with translations in `lang/ar.json`, `lang/ar/*.php` and `lang/en/*.php` (VitaHR strings in `lang/*/vitahr.php`). The language switcher offers `ar` and `en`.

## Commands

```bash
composer install && npm install
php artisan migrate                 # local/default connection only (see VitaHR below)
php artisan serve                   # app
npm run dev                         # Vite (Filament theme: resources/css/filament/admin/theme.css)
npm run build
php artisan queue:work              # needed for VitaHR FCM notification jobs (QUEUE_CONNECTION=database)
php artisan schedule:work           # runs vitahr:dispatch-pending-account-notifications every minute

php artisan test                                   # PHPUnit (only example tests exist)
php artisan test --filter=SomeTest                 # single test
vendor/bin/pint                                    # code style

php artisan shield:generate --all  # regenerate Filament Shield permissions/policies after adding resources
```

## Architecture

### Two databases
- **Default connection** (`DB_CONNECTION`): this app's own schema, managed by `database/migrations`.
- **`vitahr` connection** (MySQL, `DB_VITAHR_*` env vars in `config/database.php`): the schema belongs to the separate VitaHR backend repo. **Never write migrations for it here.** Models in `app/Models/Vitahr/` set `protected $connection = 'vitahr'`; transactions on that data must use `DB::connection('vitahr')->transaction(...)`.

### VitaHR integration
- Filament resources/pages for VitaHR live in `app/Filament/Vitahr/` and are discovered alongside the main ones in `app/Providers/Filament/AdminPanelProvider.php`. Policies are in `app/Policies/Vitahr/` (namespace `App\Policies\Vitahr`). Keep the `Vitahr` casing consistent between folders and namespaces — Windows tolerates mismatches, Linux autoloading does not.
- `App\Observers\EmployeeObserver` (registered in `AppServiceProvider`) syncs local `App\Models\Employee` → `App\Models\Vitahr\Employee` on create/update/delete/restore, matching by `vitahr_employee_id` then `employee_number`, and writes back `vitahr_employee_id` with `saveQuietly()`. Failures are logged, not thrown.
- Employee account requests: `EmployeeAccountRequestReviewService` approves/rejects requests and creates notification rows; the scheduled command `vitahr:dispatch-pending-account-notifications` (`routes/console.php`) queues `SendEmployeeAccountRequestNotification` jobs, which send FCM push notifications via `kreait/laravel-firebase` (`config/firebase.php`).
- Attendance reporting: `app/Filament/Vitahr/Pages/AttendanceReport.php` with Excel/PDF exports in `app/Exports/`.

### Authorization
Filament Shield (spatie/laravel-permission) drives access. Every resource has a policy in `app/Policies` checking Shield-style permission names (`view_any_<resource>`, `create_<resource>`, …). `super_admin` bypasses checks via a `before` gate. When adding a resource, add its policy and regenerate Shield permissions. Users are managed through `tomatophp/filament-users`.

### PDF generation
Contracts and reports are rendered to PDF with **mPDF** (RTL, Arabic fonts) from Blade views in `resources/views/filament/pages/*-pdf.blade.php`. Export logic lives in `app/Filament/Actions/Export*ToPdfAction.php` and in report pages (e.g. `GeneralReports`, `ProjectResource/Pages/ProjectReports`, `SupplierResource/Pages/SupplierReport`). Contract content fields support variable substitution (`prepareVariables` / `processContentFields`) before rendering. Images (logo, stamp) are loaded from `public/images` via `file://` paths.

### Domain notes
- There are two employee-contract models/resources: `EmployeeContract` (older) and `EmployeeContractNew` (newer, linked to `Employee`); both still have PDF exports.
- `ProjectContract` and `BlankContract` are template-like contracts with sectioned content exported to PDF.
- Expenses can be purchase invoices with line items (`ExpenseMaterial`, managed via `ExpenseResource/RelationManagers/MaterialsRelationManager`) referencing `Material`/`MaterialCategory` and a `Supplier`.
- Dashboard widgets are registered explicitly in `AdminPanelProvider` (widget auto-discovery is disabled); trend charts use `flowframe/laravel-trend`.
- The panel uses `->databaseTransactions()` and `->spa()`.
