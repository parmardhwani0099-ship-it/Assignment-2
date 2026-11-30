# Customer Loyalty Rewards — Setup Guide

## 1. Requirements
- PHP 8.1+ (8.2+ recommended) with `pdo_mysql` enabled
- MySQL 8+ or MariaDB
- Apache (XAMPP) or PHP's built-in development server

## 2. Project structure

```text
customer/
├── public/                 # Web root: only this folder should be public
│   ├── assets/css/         # styles.css and admin.css
│   ├── assets/js/
│   ├── admin/              # Admin-only pages
│   ├── index.php           # Home page after login
│   ├── login.php
│   ├── register.php
│   └── ...
├── src/                    # Database, authentication and business logic
├── views/                  # Shared page layouts
├── sql/                    # Database schema and migrations
├── scripts/                # CLI setup scripts
└── .env                    # Local configuration; do not publish
```

## 3. Configure the environment
1. Copy `.env.example` to `.env` (the provided project already includes `.env`).
2. Set your MySQL database name/user/password.
3. Set `APP_URL` to the URL that points to the **public** folder:
   - PHP built-in server: `http://localhost:8000`
   - XAMPP with folder at `htdocs/customer`: `http://localhost/customer/public`
4. Replace `PEPPER` with a random value of at least 32 characters. Example generation:
   `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`

The CSS and JavaScript files are loaded from `public/assets`. If `APP_URL` does not point to the public folder, the browser will request the wrong asset URL and the styling will not load.

## 4. Create the database
In phpMyAdmin or MySQL, create the database named in `.env` (default: `pink_loyalty_rewards`), then import:
1. `sql/schema.sql`
2. `sql/migrations/002_redemption.sql`
3. `sql/migrations/003_admin.sql`

Run migrations only once, in the listed order. If a migration has already been applied, do not run it again.

## 5. Create the admin account
After configuring `.env` and importing the database, run this from the project root:

```bash
php scripts/create_admin.php
```

It creates the admin account using `ADMIN_SEED_EMAIL` and `ADMIN_SEED_PASSWORD` from `.env`. If the account already exists, it resets that account's password and role to admin. Keep `.env` private and change the sample password before using the project.

## 6. Start the website

### Option A — PHP built-in server (simple)
Open a terminal in the `customer` project folder and run:

```bash
php -S localhost:8000 -t public
```

Open `http://localhost:8000`.

### Option B — XAMPP
1. Put the `customer` folder inside `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. Set `APP_URL=http://localhost/customer/public` in `.env`.
4. Open `http://localhost/customer/public/`.

For a real deployment, configure Apache's document root to the project's `public/` folder instead of exposing `src/`, `sql/`, `.env`, or `tests/`.

## 7. Expected navigation

```text
Login page
   |
   | successful login
   v
Home / Index page
   |
   | admin account clicks "Open admin dashboard"
   v
Admin dashboard
```

- Customer: Login → Index → Redeem code / Rewards.
- Admin: Login → Index → Open admin dashboard → Codes / Rewards / Customers / Redemptions / Monitoring.
- The admin pages require an account with role `admin`; a normal customer account receives an access-denied response.

## 8. Troubleshooting
- **CSS not loading:** confirm `APP_URL` includes `/customer/public` for the XAMPP setup, or matches the host/port for the built-in server. Open browser DevTools → Network and check that `assets/css/styles.css` returns HTTP 200.
- **Login says invalid email/password:** make sure the account exists in `users`, the password is correct, and the admin seeding command has been run for the admin account.
- **Database connection error:** check that MySQL is running and `.env` values match your database.
- **Blank page / PHP error:** check the Apache/PHP error log or run the built-in server in the terminal to see the error.
- **Admin page says 403:** sign in using the admin account created by `php scripts/create_admin.php`.

Do not upload `.env` or use the sample credentials on a public server.
