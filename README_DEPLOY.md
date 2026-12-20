# ThreadLine Studio — Core Setup & Deployment

## 1. Public web host setup

1. **Check hosting requirements.**
   Use PHP 8.1 or later with the `PDO` and `pdo_mysql` extensions enabled.
   Use MySQL 8.0.16 or later (the schema uses enforced `CHECK` constraints).
   Enable HTTPS for the live site.

2. **Upload the project.**
   Upload the application files to the hosting account.
   Configure the website's document root to the project directory
   (the directory containing `index.php`).

   Do not expose `config/`, `database/`, `includes/`, or this README
   as downloadable files. Deny direct web access to those folders
   using the host's web-server access rules, or move non-public files
   outside the document root where practical.

3. **Create the database.**
   In the host control panel, create a MySQL database and a dedicated
   database user. Grant that user only the permissions the application
   needs on this database.

4. **Import the schema.**
   Open phpMyAdmin (or the host's database import tool), select the
   new database, and import `database/schema.sql`.

   Confirm that these tables were created:
   - users
   - password_resets
   - inventory

5. **Configure the connection.**
   Set the database values used by `config/db.php`.
   Prefer environment variables where the host supports them:

   DB_HOST=your-database-host
   DB_PORT=3306
   DB_NAME=your_database_name
   DB_USER=your_database_user
   DB_PASS=your_database_password
   DB_CHARSET=utf8mb4

   If environment variables are unavailable, update the fallback
   values in `config/db.php`.

   Do not commit or publish real database credentials.
   Test the connection by opening the application after configuration.

6. **Set upload permissions.**
   Make sure `uploads/` exists and is writable by the PHP/web-server user.

   Start with ownership assigned to the hosting account and permissions
   such as `755`; use `775` only when the host's group-permission setup
   requires it.

   Do not use `777`.

   Keep uploaded files limited to expected image types and prevent
   PHP/script execution in `uploads/` using the host's web-server rules.

7. **Configure password-reset email.**

   Set `APP_URL` to the full public application base URL.

   Example:
   https://shop.example.com

   Set `MAIL_FROM` to a valid sender address and configure the host's
   PHP `mail()`/sendmail or SMTP delivery.

   Set `APP_ENV=production`.

   The localhost error-log reset-link fallback is for development only;
   do not use it as the production mail-delivery method.

8. **Final deployment check.**

   Confirm HTTPS works, database credentials are not exposed,
   the application can write uploaded images, and password-reset
   emails arrive.

   Remove or change the demo account after testing.


## 2. Demo account SQL

The following hash was generated with PHP:

password_hash('ThreadLineDemo!2026', PASSWORD_DEFAULT)

Import/run this statement after importing the schema:

INSERT INTO users (full_name, email, password_hash)
VALUES (
    'ThreadLine Demo Admin',
    'demo@threadline.local',
    '$2y$12$J/765D5qJYo.FCWd2y0/4.NKCa6LzwHoaNrGbzlKoVDd.5W/4F1Oy'
);

Demo login:
Email: demo@threadline.local
Password: ThreadLineDemo!2026

This is a test-only account.

Change the email to an address you control before testing
email-based password recovery.

Delete the demo account or change its password before handing
the site over or making it publicly available.


## 3. Browser test checklist

- [ ] Registration:
  Open `auth/register.php`, submit valid details, and confirm
  the account appears in `users`.

  Confirm `password_hash` is a hash, not the submitted password.
  Try an existing email and invalid form values.

- [ ] Login:
  Open `auth/login.php`, sign in with the registered or demo account,
  and confirm the browser is redirected to `index.php`.

  Confirm the navbar shows the signed-in user and Logout.
  Try an incorrect password and confirm the page shows a generic error.

- [ ] Logout:
  Click Logout and confirm the browser returns to `auth/login.php`,
  a logout confirmation appears, and the navbar returns to Login/Register.

- [ ] Protected route:
  While logged out, open `index.php` directly.

  Confirm the request redirects to `auth/login.php` with an
  authentication warning.

  Sign in and confirm the dashboard becomes accessible.

- [ ] Forgot password:
  Open `auth/forgot_password.php` and submit a registered email.

  Confirm the same generic confirmation is shown for both registered
  and unregistered addresses.

  For a real test, use an inbox you control and verify that the
  reset email arrives.

- [ ] Reset password:
  Open the email link before its 45-minute expiry.

  Submit a matching password of at least 8 characters and confirm
  redirection to login.

  Sign in using the new password; confirm the old password no longer works.

- [ ] Token safety:
  Confirm the corresponding `password_resets.token_hash` contains
  only a hash, `used_at` is populated after a successful reset,
  and reusing the same link is rejected.

  Confirm older unused reset links for that user are rejected after
  a successful reset.


## 4. Screenshots for the assignment report

Capture screenshots from your own running application.

Hide passwords, database credentials, full reset tokens,
and other sensitive information.

1. phpMyAdmin showing the `threadline_studio` database and the
   `users`, `password_resets`, and `inventory` tables.

2. Registration page with the registration form.

3. Registration result showing the successful account-creation
   message (and, separately if useful, a validation error such
   as duplicate email).

4. Login page and successful login showing the protected dashboard
   and authenticated navbar.

5. Protected-route test showing the login redirect/warning when
   `index.php` is opened while logged out.

6. Logout result showing the confirmation message and logged-out navbar.

7. Forgot-password page showing the generic confirmation message.
   Do not show a real user's private email address.

8. Password-reset email with the reset link obscured, or the
   reset-password form opened from that link.

9. Successful password-reset result at the login page, plus a
   phpMyAdmin view showing `used_at` populated for the consumed
   reset-token row.

   Do not expose the full token hash in the report.