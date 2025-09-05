MediTrack (MedReminder)
=======================

A lightweight medication reminder and adherence tracker built with PHP, MySQL, and Bootstrap. Track medications, generate daily schedules, mark doses as taken or missed, and review adherence analytics.

Features
--------
- **Authentication**: Register/Login with secure password hashing.
- **Medications**: Add medication name, dosage, frequency, start/end dates.
- **Scheduling**: Auto-generates daily schedule entries between start and end dates.
- **Dashboard**: See today’s schedule and mark doses as Taken/Missed.
- **Reports**: Adherence analytics with a bar chart (last 14 days by default), filters by date range and medication.
- **Notifications**:
  - Email reminders (example script included; PHPMailer recommended).
  - Browser notifications (optional, via the Notifications API).
- **Preferences**: Per-user reminder preferences (email/browser, minutes before).

Tech Stack
----------
- **Backend**: PHP (PDO, prepared statements)
- **Frontend**: Bootstrap 5, Chart.js
- **Database**: MySQL (utf8mb4)
- **Runtime**: Works well with XAMPP/WAMP/MAMP or any LAMP stack

Getting Started
---------------
### Prerequisites
- PHP 8.0+ with PDO MySQL extension
- MySQL 5.7+ (or MariaDB)
- Web server (Apache via XAMPP/WAMP/MAMP, or similar)

### Installation
1) Clone or copy into your web root (example uses XAMPP):
- Path: `C:\xampp\htdocs\MediTrack`

2) Create database and tables:
- Create a database named `meditrack`.
- Import `schema.sql` via phpMyAdmin or the MySQL CLI.

3) Configure credentials:
- Edit `includes/config.php` and set your MySQL host, database, user, and password:
  - `$DB_HOST`, `$DB_NAME`, `$DB_USER`, `$DB_PASS`

4) Run locally:
- Open: `http://localhost/MediTrack/public/`
- You should see the login page.

Usage Guide
-----------
1) Register a new account (`public/register.php`).
2) Add a medication (`public/add_medication.php`):
   - Enter name, dosage, frequency, start/end dates.
   - System generates daily schedule entries.
3) Use the dashboard (`public/dashboard.php`):
   - View today’s doses and mark them as Taken/Missed.
4) View reports (`public/reports.php`):
   - Filter by date range and medication.
   - See adherence percentage and recent history chart.
5) Configure reminders (`public/settings.php`):
   - Enable/disable Email and Browser notifications.
   - Set “minutes before” for each type.

Configuration
-------------
- Database and session setup: `includes/config.php`
- Database connection (PDO): `includes/db.php`
- Authentication helpers: `includes/auth.php`
- Email reminder example: `includes/reminder_email_example.php`

Database Schema (Summary)
-------------------------
Tables created by `schema.sql`:
- `users` — user accounts
- `medications` — medications linked to users
- `schedule_logs` — daily schedule entries with status: `pending` | `taken` | `missed`
- `schedules` — optional flexible schedules (future use)
- `reminders` — per-user reminder preferences (email/browser)

Email Reminders
---------------
An example script is provided in `includes/reminder_email_example.php` to send reminders for today’s pending doses.

Recommended for production:
- Install PHPMailer via Composer.
- Configure SMTP credentials.
- Run the reminder sender via a cron job or Task Scheduler.

Example cron (Linux):
- `*/30 * * * * /usr/bin/php /path/to/MediTrack/includes/reminder_email_example.php`

Windows Task Scheduler:
- Create a task to run `php.exe` with arguments:
  - `C:\xampp\php\php.exe C:\xampp\htdocs\MediTrack\includes\reminder_email_example.php`

Browser Notifications
---------------------
- Basic support via the Notifications API is included (`assets/notifications.js`).
- Users must grant permission in the browser.
- Use `notifyMedication(title, body)` to trigger a local notification.

Project Structure
-----------------
- `public/` — Web-facing pages (login, register, dashboard, reports, settings)
- `includes/` — Config, DB, auth, and reminder scripts
- `assets/` — Styles and JavaScript (theme, notifications, helpers)
- `schema.sql` — Full database schema
- `README.md` — This file

Security Notes
--------------
- Passwords are hashed using PHP’s `password_hash`.
- PDO with prepared statements is used for SQL queries.
- Always serve over HTTPS in production.
- Configure proper file permissions and hide non-public directories from the web root in production deployments.

Troubleshooting
---------------
- Blank page or DB errors: verify DB credentials in `includes/config.php` and confirm `schema.sql` was imported.
- Tables missing (e.g., `reminders`): visit `public/settings.php` once; it auto-creates the table if missing.
- Styles not loading: ensure you’re using the correct base URL (e.g., `/MediTrack/...`) and files exist in `assets/`.
- Chart not showing: confirm Chart.js CDN is reachable and your date filter returns data.

License
-------
MIT License. See `LICENSE` (add one if missing).

Acknowledgements
----------------
- Bootstrap 5
- Chart.js
- PHPMailer (recommended for production email)