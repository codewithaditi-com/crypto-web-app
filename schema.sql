-- ============================================================================
-- CoinNest Demo (Paper Trading) — MySQL / MariaDB Schema
-- Compatible with MySQL 8.0+ and MariaDB 10.4+ (MilesWeb Shared Hosting)
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- 1. Users (Demo paper-trading accounts; NO real money)
CREATE TABLE IF NOT EXISTS `users` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`       VARCHAR(100) NOT NULL,
  `email`           VARCHAR(190) NOT NULL,
  `password_hash`   VARCHAR(255) NOT NULL,
  `virtual_balance` DECIMAL(18,2) NOT NULL DEFAULT 100000.00,
  `currency_pref`   ENUM('INR','USD') NOT NULL DEFAULT 'INR',
  `theme_pref`      ENUM('dark','light') NOT NULL DEFAULT 'dark',
  `is_blocked`      TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at`   DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_blocked` (`is_blocked`),
  KEY `idx_users_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admins (Completely isolated from users table)
CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(60) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Login rate limiting attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scope`        ENUM('user','admin') NOT NULL,
  `identifier`   VARCHAR(190) NOT NULL,
  `ip_address`   VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_lookup` (`scope`, `identifier`, `ip_address`, `attempted_at`),
  KEY `idx_attempts_ip` (`scope`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Password reset tokens (stores SHA-256 hash only, never raw token)
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at`    DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token_hash`),
  KEY `idx_reset_user` (`user_id`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Listed coins (managed by Admin panel, synced with CoinGecko API)
CREATE TABLE IF NOT EXISTS `coins` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coingecko_id`        VARCHAR(80) NOT NULL,
  `symbol`              VARCHAR(16) NOT NULL,
  `name`                VARCHAR(80) NOT NULL,
  `glyph`               VARCHAR(8) NOT NULL DEFAULT '●',
  `accent`              ENUM('primary','gain','loss') NOT NULL DEFAULT 'primary',
  `fallback_price_inr`  DECIMAL(18,4) NOT NULL DEFAULT 100.0000,
  `fallback_change_24h` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `is_active`           TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`          INT NOT NULL DEFAULT 100,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coins_gecko` (`coingecko_id`),
  UNIQUE KEY `uq_coins_symbol` (`symbol`),
  KEY `idx_coins_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. User demo holdings (weighted average cost basis for accurate P&L)
CREATE TABLE IF NOT EXISTS `holdings` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           INT UNSIGNED NOT NULL,
  `coin_id`           INT UNSIGNED NOT NULL,
  `quantity`          DECIMAL(24,10) NOT NULL DEFAULT 0.0000000000,
  `avg_buy_price_inr` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_coin` (`user_id`, `coin_id`),
  KEY `idx_holdings_coin` (`coin_id`),
  CONSTRAINT `fk_holdings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_holdings_coin` FOREIGN KEY (`coin_id`) REFERENCES `coins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Simulated virtual trades (buy & sell history)
CREATE TABLE IF NOT EXISTS `transactions` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `coin_id`          INT UNSIGNED NOT NULL,
  `side`             ENUM('buy','sell') NOT NULL,
  `quantity`         DECIMAL(24,10) NOT NULL,
  `price_inr`        DECIMAL(18,4) NOT NULL,
  `subtotal_inr`     DECIMAL(18,2) NOT NULL,
  `fee_inr`          DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `total_inr`        DECIMAL(18,2) NOT NULL,
  `realized_pnl_inr` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tx_user_date` (`user_id`, `created_at`),
  KEY `idx_tx_coin` (`coin_id`),
  KEY `idx_tx_created` (`created_at`),
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tx_coin` FOREIGN KEY (`coin_id`) REFERENCES `coins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. User watchlist
CREATE TABLE IF NOT EXISTS `watchlist` (
  `user_id`    INT UNSIGNED NOT NULL,
  `coin_id`    INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `coin_id`),
  CONSTRAINT `fk_wl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wl_coin` FOREIGN KEY (`coin_id`) REFERENCES `coins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Simulated Demo Yield Vaults (virtual funds only)
CREATE TABLE IF NOT EXISTS `vault_positions` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `coin_id`       INT UNSIGNED NOT NULL,
  `principal_inr` DECIMAL(18,2) NOT NULL,
  `apy_percent`   DECIMAL(6,2) NOT NULL,
  `lock_days`     INT NOT NULL DEFAULT 30,
  `status`        ENUM('active','withdrawn') NOT NULL DEFAULT 'active',
  `started_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `matures_at`    DATETIME NOT NULL,
  `withdrawn_at`  DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vp_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_vp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vp_coin` FOREIGN KEY (`coin_id`) REFERENCES `coins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Contact Us messages submitted by visitors/users
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `subject`    VARCHAR(160) NOT NULL,
  `message`    TEXT NOT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_read_date` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Site settings managed by Admin panel (Telegram link, prices, barcode, etc.)
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key`   VARCHAR(64) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Buy / Sale Payment Proof Requests (matching wireframe flow)
CREATE TABLE IF NOT EXISTS `payment_requests` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `side`            ENUM('buy','sale') NOT NULL,
  `coin_symbol`     VARCHAR(16) NOT NULL,
  `unit_price_inr`  DECIMAL(18,4) NOT NULL,
  `quantity`        DECIMAL(24,6) NOT NULL,
  `total_inr`       DECIMAL(18,2) NOT NULL,
  `screenshot_file` VARCHAR(120) NOT NULL,
  `user_note`       VARCHAR(500) NOT NULL DEFAULT '',
  `status`          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_user` (`user_id`),
  KEY `idx_pr_status` (`status`, `created_at`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Admin Login Email OTPs (stores SHA-256 hash only, never raw OTP)
CREATE TABLE IF NOT EXISTS `admin_login_otps` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`   INT UNSIGNED NOT NULL,
  `otp_hash`   CHAR(64) NOT NULL,
  `attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `used_at`    DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_otp_lookup` (`admin_id`, `used_at`, `expires_at`),
  CONSTRAINT `fk_admin_otp` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

INSERT IGNORE INTO `coins`
  (`coingecko_id`, `symbol`, `name`, `glyph`, `accent`, `fallback_price_inr`, `fallback_change_24h`, `is_active`, `sort_order`)
VALUES
  ('usd-coin', 'USDC', 'USD Coin', '$', 'gain',    99.0000, 0.02, 1, 1),
  ('tether',   'USDT', 'Tether',   '₮', 'primary', 99.0000, 0.01, 1, 2);

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('telegram_url',            'https://t.me/your_channel'),
  ('support_email',           'support@your-domain.com'),
  ('usdc_price_inr',          '99'),
  ('usdt_price_inr',          '99'),
  ('payment_account_details', 'A/c Detail: XXXX-XXXX-XXXX (Set real authorized details in Admin → Settings)'),
  ('payment_barcode_file',    ''),
  ('demo_notice',             'Demo only — Paper trading with virtual ₹1,00,000 balance. No real money, deposits, withdrawals, or real wallets.');

-- Admin Account Setup:
-- For security, no hardcoded default admin password is seeded in SQL.
-- After importing schema.sql, visit /admin/setup.php ONCE to create your first admin
-- account (hashed with password_hash()). setup.php locks itself permanently as soon as
-- 1 admin row exists. Delete admin/setup.php right after creating your admin account.
