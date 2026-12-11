# Bank Manager

Bank Manager is a Laravel application for branch operations, including employee access control, cash tracking, account creation, debit and credit handling, reporting, and branch configuration.

## Features

- Role-based access for super admin, general admin, manager, and cashier users.
- Daily cash calculation and balance editing.
- Customer account creation, listing, viewing, and editing.
- Debit and credit entry workflows.
- Employee management and branch settings.
- Uploaded logo management for branch branding.

## Tech Stack

- Laravel 11
- PHP 8.2+
- Vite
- Bootstrap 5
- Tailwind CSS utilities for asset compilation

## Setup

1. Install dependencies.
	- `composer install`
	- `npm install`
2. Configure environment values in `.env`.
3. Generate the application key if needed.
	- `php artisan key:generate`
4. Run database migrations and seed data.
	- `php artisan migrate:fresh --seed`
5. Start the development servers.
	- `php artisan serve`
	- `npm run dev`

## Security & Accounting Rules (December 2026 update)

- First super admin can be registered only when the database has no users; after that `/register/calculas` is closed.
- Role limits: Super Admin → any role, General Admin → Manager/Cashier, Manager → Cashier. Non-super admins can only edit/delete users they created. The last Super Admin cannot be deleted or demoted.
- Cash entries (opening balance, debit/credit) are always saved under the logged-in cashier; Super Admin can choose a cashier.
- Cashiers can change only today's entries. **Day Close** (Generate Report page) locks a cashier's day; only Super Admin can reopen it, with a reason.
- Every create/update/delete, login and day close/reopen is recorded in the **Audit Log** (Super Admin menu).
- All delete actions use POST + CSRF. Login is locked for 5 minutes after 5 wrong passwords.
- Money columns are `DECIMAL(15,2)`; timezone is `Asia/Dhaka`.

## Updating an existing installation

1. Take a database backup (phpMyAdmin → Export).
2. Copy the updated files.
3. Make sure `.env` has `APP_TIMEZONE=Asia/Dhaka` (and on the live server `APP_ENV=production`, `APP_DEBUG=false`).
4. Run `php artisan migrate`. The money-column migration first keeps full copies in `debit_credits_backup_20261211` and `bank_capitals_backup_20261211`.
5. Run `php artisan optimize:clear`.
6. Run tests (uses in-memory SQLite, never touches MySQL): `php artisan test`.

## Notes

- The app uses session-based role access, so ensure the employee records and roles are seeded correctly before testing the protected pages.
- Uploaded logos are stored under `public/upload/logos`.
