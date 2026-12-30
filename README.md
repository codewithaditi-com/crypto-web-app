# CoinNest — USDC & USDT Exchange Desk (PHP 8 + MySQL)

A responsive PHP 8 & MySQL web application styled with the dark glassmorphic CoinNest design system, featuring a **Company Details Home page**, **Markets (live CoinGecko API + server cache)**, **USDC/USDT Buy & Sale wireframe flow** (Price × Quantity calculator, Barcode QR, A/c Details, private screenshot upload), **Contact Us + dynamic Telegram button**, and a **flexible Admin Panel** with **2-Step Email OTP login** and **Site Editor CMS**.

> **Important about GitHub Pages:**
> GitHub Pages only hosts **static** HTML, CSS, and JavaScript files — it **cannot execute PHP or MySQL**.
> Use **GitHub** to version-control your code and run automated checks (`.github/workflows/php-check.yml`), and deploy `coinnest/` to **MilesWeb** (or any PHP 8.0+ & MySQL hosting provider) using [coinnest/DEPLOY.md](coinnest/DEPLOY.md).

## Features
- **Public & User Pages (`coinnest/`):**
  - `index.php` — Company Details Home page (editable from Admin)
  - `markets.php` — Live cached CoinGecko INR rates, sparklines, search & watchlist
  - `buy-sell.php` — `BUY` / `SALE` dropdowns (`USDC` & `USDT`), live `Price × Quantity = Result`, Barcode QR, A/c Detail, and secure screenshot upload
  - `about.php` — About & disclaimer page
  - `contact.php` — Contact form saved to DB + dynamic **Chat on Telegram** button
  - Auth: `signup.php`, `login.php`, `logout.php`, `forgot-password.php`, `reset-password.php` (hashed passwords, CSRF, login rate limiting, SMTP reset links)
- **Isolated Admin Panel (`coinnest/admin/`):**
  - Separate `admins` table & `COINNEST_ADMIN_SESS` session cookie
  - **2-Step Email OTP** verification (`admin/verify-otp.php`) with SHA-256 hashed 6-digit codes, 10-minute expiry, 60s resend cooldown, and 5-attempt lockout
  - **Site Editor (`admin/content.php`):** Edit brand name, accent colors, top notice ribbon, menu labels, Home, Buy/Sale, About, and Contact text live
  - **Settings (`admin/settings.php`):** Edit USDC/USDT prices, upload Barcode QR image, A/c Details, Telegram link, support email, and **All Button Links**
  - **Requests (`admin/requests.php`):** Review private uploaded screenshots (`admin/proof.php`), Approve, Reject, or Delete
  - **Users / Transactions / Coins / Messages** management
- **Security:**
  - PDO prepared statements (`EMULATE_PREPARES => false`)
  - CSRF tokens on all POST & JSON API endpoints
  - `.htaccess` blocks direct access to `config/`, `includes/`, `sql/`, `cache/`, `tests/`, and `uploads/proofs/`
  - Secrets are excluded from Git via `.gitignore` (use `coinnest/config/config.example.php` as template)

## Setup After Cloning from GitHub
1. Copy `coinnest/config/config.example.php` to `coinnest/config/config.php`.
2. Fill in your MySQL database credentials, `app_url`, and SMTP settings in `coinnest/config/config.php`.
3. Import `coinnest/sql/schema.sql` into MySQL / MariaDB (13 tables, `USDC` & `USDT` seeded at `₹99`).
4. Ensure `coinnest/cache/`, `coinnest/uploads/barcode/`, and `coinnest/uploads/proofs/` are writable (`755`).
5. Visit `/admin/setup.php` **once** to create your admin account, then **delete `admin/setup.php`**.

## Push to GitHub
```bash
git init
git add .
git commit -m "Initial commit: CoinNest PHP 8 + MySQL app"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPO.git
git push -u origin main
```

> Verify `coinnest/config/config.php` and `coinnest/config/config.local.php` are **never** staged before pushing (`git status`).

## Automated CI
Every push and pull request runs `.github/workflows/php-check.yml`:
- PHP 8.2 syntax lint (`php -l`) on all files
- JavaScript syntax check (`node --check`)
- Static security, CSRF, admin isolation, and link integrity check (`python3 coinnest/tests/smoke_test.py`)

See [coinnest/DEPLOY.md](coinnest/DEPLOY.md) for full MilesWeb shared hosting deployment steps.
