# MediVault PHP + MySQL Backend

This project now includes a PHP backend and MySQL schema for use with XAMPP.

## Setup

1. Copy this folder into your XAMPP `htdocs` directory, for example:
   - `C:\xampp\htdocs\medi_vault`
2. Start Apache and MySQL with the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Import `db.sql` into MySQL.
5. Open the app in your browser:
   - `http://localhost/medi_vault/login.php`

## Default admin credentials

- Staff ID: `admin`
- Password: `admin123`

## Files added

- `config.php` — database connection settings
- `auth.php` — session helpers and access control
- `login.php` — login form and authentication
- `logout.php` — session logout handler
- `index.php` — protected dashboard
- `patient_search.php` — patient search with MySQL query
- `new_patient.php` — patient registration form and validation
- `appointments.php` — appointment list and scheduling form
- `admin.php` — admin user management
- `db.sql` — MySQL database schema and seed user

## Notes

- If your MySQL root password is not blank, update `DB_PASS` in `config.php`.
- Use `admin.php` to create additional staff and admin users.
