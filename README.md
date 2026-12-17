# DWCC ClinicQ

ClinicQ is a Laravel web application for the Divine Word College of Calapan school clinic. Its interface follows the DWCC forest, institutional, and deep greens with white and pale-green panels, and uses the official DWCC seal as supplied.

## Requirements

- PHP 8.3 or later with the extensions required by Laravel
- Composer
- Node.js and npm
- SQLite for a local setup, or MySQL/MariaDB for a shared deployment

## Local setup

1. Install PHP and JavaScript dependencies:

   ```powershell
   composer install
   npm install
   ```

2. Copy `.env.example` to `.env`, then configure `APP_URL`, `APP_KEY`, and the database connection. For SQLite, set `DB_CONNECTION=sqlite` and set `DB_DATABASE` to the absolute path of the project database file, for example:

   ```dotenv
   DB_CONNECTION=sqlite
   DB_DATABASE=C:\laragon\www\DWCC-Clinic-Appointment-Website\database\database.sqlite
   ```

   Create `database\database.sqlite` if it does not exist. To use MySQL or MariaDB, create a database such as `clinicq_db` and set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for that database.

3. Generate an application key, migrate the schema, and seed clinic schedules and appointment slots:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Build the production assets and start the application:

   ```powershell
   npm.cmd run build
   php artisan serve
   ```

   During development, `npm.cmd run dev` can keep Vite running. Run `php artisan schedule:work` in a separate terminal to execute the daily appointment reminder schedule locally. In production, configure Laravel's scheduler to invoke `php artisan schedule:run` every minute. On macOS or Linux, use `npm` instead of `npm.cmd`.

5. In local and testing environments, `php artisan migrate --seed` creates the following demo accounts. All use the password `password`:

   | Role | Email |
   | --- | --- |
   | Super Administrator | `superadmin@clinicq.com` |
   | Doctor (former administrator demo login) | `admin@clinicq.com` |
   | Doctor | `namedoctor@clinicq.com` |
   | Nurse | `namenurse@clinicq.com` |
   | Nurse | `demo.nurse2@clinicq.com` |
   | Patient | `demo.patient1@clinicq.com` |
   | Patient | `demo.patient2@clinicq.com` |
   | Patient | `demo.patient3@clinicq.com` |
   | Patient | `demo.patient4@clinicq.com` |
   | Patient | `demo.patient5@clinicq.com` |
   | Patient | `demo.patient6@clinicq.com` |
   | Patient | `demo.patient7@clinicq.com` |
   | Patient | `demo.patient8@clinicq.com` |
   | Patient | `demo.patient9@clinicq.com` |
   | Patient | `demo.patient10@clinicq.com` |

   The ten demo patients have different pending appointment reasons and queue entries so clinic and patient workflows can be exercised. Demo accounts and their shared password are never seeded outside local and testing environments; do not use them in production.

   For production, register the account that will be the first super administrator, then bootstrap it once from the command line:

   ```powershell
   php artisan clinicq:assign-super-admin admin@example.test
   ```

   Sign in with that account and open `/superadmin`. Use **User accounts** to assign patient, nurse, doctor, or super administrator access to other accounts. The former clinic administrator role and dashboard have been merged into Doctor; existing accounts are migrated automatically. There is no receptionist role; nurses and doctors handle clinic operations. The first super administrator can only be bootstrapped once.

   For initial staff provisioning from the command line, the supported roles are `nurse` and `doctor`:

   ```powershell
   php artisan clinicq:assign-role nurse@example.test nurse
   ```

## ClinicQ features

- Patient registration, login, patient and staff dashboards, and role-protected clinic operations.
- Appointment booking with active slot capacity checks, cancellations, staff review, check-in, and queue number assignment.
- Queue management for scheduled patients and walk-ins, with call-next, skip, recall, no-show, and consultation completion actions.
- Public queue board that displays queue numbers only and refreshes automatically.
- Patient visit history and staff-only clinical records, vital signs, and access audit entries.
- Medicine and supply records, stock movement history, low-stock and expiry indicators, and prevention of issuing expired or unavailable stock.
- Clinic weekly schedules, generated appointment slots, and closure dates.
- Clinic activity notifications stored in the account and reports for visits, diagnoses, peak appointment hours, and inventory usage, with CSV export.
- Clinic passes and medical certificates with a public verification link that does not disclose patient details.

## Important configuration and privacy notes

- When public registration is enabled, it creates patient accounts only. After bootstrap, super administrators manage access levels from the super-admin panel.
- Role permissions, clinical-data boundaries, account activation, audit logging, and the intentionally unsupported backup/maintenance controls are documented in [docs/rbac.md](docs/rbac.md).
- Use HTTPS, a strong `APP_KEY`, a private production database, database backups, and least-privilege hosting credentials before storing real patient information.
- Confirmed appointments scheduled for the next day receive an in-app and email reminder at 8:00 AM, subject to the scheduler running. Configure and verify the production mail transport before relying on email delivery; other clinic activity notifications are stored in the account.
- The document verification link is available for printing; QR-code rendering and PDF/Excel exports are not currently included. Reports can be downloaded as CSV.

## Tests

Run the feature and unit test suites with:

```powershell
php artisan test
```
