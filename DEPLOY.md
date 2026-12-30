# CoinNest Demo — MilesWeb Shared Hosting Deployment Guide

**Demo only:** This is a simulated crypto paper-trading web app starting every user with **₹1,00,000 virtual cash**. No real money, deposits, withdrawals, or real wallets are handled.

## 1. Requirements on MilesWeb
- **PHP 8.0+** (8.1 / 8.2 / 8.3 recommended)
- Extensions enabled: `pdo_mysql`, `curl`, `openssl`, `mbstring`, `json`
- **MySQL 8.0+** or **MariaDB 10.4+**
- **SSL (HTTPS)** enabled on your domain/subdomain (AutoSSL / Let's Encrypt in cPanel)

## 2. Create MySQL Database & Import Schema
1. Log in to **MilesWeb cPanel** → **MySQL Databases**.
2. Create a new database (e.g. `cpaneluser_coinnest`).
3. Create a database user with a strong password and assign **ALL PRIVILEGES** to the database.
4. Open **phpMyAdmin**, select the new database, click **Import**, and upload:
   ```
   sql/schema.sql
   ```
5. Confirm all 11 tables were created and `coins` has 8 seeded coins (BTC, ETH, SOL, POL, ADA, XRP, BNB, DOGE).

## 3. Configure Secrets (`config/config.php`)
Edit `config/config.php` before uploading (or via cPanel File Manager):
- `app_url`: your full HTTPS URL with **no trailing slash**, e.g. `https://demo.yourdomain.com`
- `db.host`: usually `localhost`
- `db.name`, `db.user`, `db.pass`: from Step 2
- `smtp.*`: your MilesWeb email account (e.g. `mail.yourdomain.com`, port `465`, encryption `ssl`, username `noreply@yourdomain.com`, password) — or Gmail App Password (`smtp.gmail.com`, port `587`, encryption `tls`)
- `coingecko.api_key` *(optional)*: leave blank for public tier, or paste a free CoinGecko Demo API key to avoid shared-IP rate limits.

> **Security:** `config/`, `includes/`, `sql/`, `cache/`, and `tests/` are all blocked from public HTTP access by both the root `.htaccess` and per-folder `.htaccess` files. For maximum isolation, you may also move `config/config.php` one level above `public_html/` and update line 16 of `includes/bootstrap.php`.

## 4. Upload Files to MilesWeb
1. **Do NOT upload `config/config.local.php`** (that file is for local XAMPP testing only and contains `root` with an empty password + `debug => true`).
2. **Do NOT upload `tests/`** (optional local verification script).
3. Zip the remaining contents of the `coinnest/` folder (so `index.php`, `.htaccess`, `admin/`, `api/`, `assets/`, `config/`, `includes/`, `cache/`, `sql/` sit directly inside `public_html/` or your subdomain folder).
2. Upload the zip via **cPanel File Manager** and click **Extract**.
3. Verify permissions:
   - Folders: `755` (`cache/` **must** be writable by PHP for CoinGecko JSON caching)
   - Files: `644`
   - Make sure hidden `.htaccess` files are extracted (enable *Show Hidden Files* in File Manager settings).

## 5. Create Your First Admin Account (One-Time)
1. Open `https://yourdomain.com/admin/setup.php` in your browser.
2. Create your admin username, email, and strong password (10+ characters).
3. As soon as the admin row is saved, `admin/setup.php` permanently locks itself (`403`).
4. **Delete `admin/setup.php`** from File Manager for clean hygiene.
5. Sign in anytime at `https://yourdomain.com/admin/` (`admin/login.php`).

## 6. Post-Deploy Checklist
- [ ] Visit `/` — verify **"Demo only"** banner appears and prices load from CoinGecko.
- [ ] Sign up as a normal user — confirm starting balance is **₹1,00,000**.
- [ ] Verify a logged-in normal user **cannot** access `/admin/` (redirects to separate admin login).
- [ ] Execute a Demo Buy and Demo Sell on `/trade.php` and verify holdings, P&L, and `/wallet.php` history update.
- [ ] Toggle a coin star on `/markets.php` and filter by **Watchlist**.
- [ ] Test **Forgot password** email delivery via SMTP.
- [ ] Submit a message on `/contact.php` and confirm it appears in `/admin/messages.php`.
- [ ] Edit the **Telegram link** in `/admin/settings.php` and confirm the **"Chat on Telegram"** button on `/contact.php` updates immediately.
- [ ] Verify `https://yourdomain.com/config/config.php` returns **403 Forbidden**.
