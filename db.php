<?php
declare(strict_types=1);

/**
 * CoinNest Demo — PDO Database Connection & Query Helpers
 * Default: MySQL/MariaDB (MilesWeb shared hosting) with real prepared statements.
 * Optional: SQLite driver ONLY when config.local.php sets 'db.driver' => 'sqlite'
 *           (used for local preview when mysqld.exe is blocked or unavailable).
 */

function db_driver(): string
{
    return strtolower((string)cfg('db.driver', 'mysql'));
}

function db_sqlite_init(PDO $pdo): void
{
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            virtual_balance REAL NOT NULL DEFAULT 100000.00,
            currency_pref TEXT NOT NULL DEFAULT 'INR',
            theme_pref TEXT NOT NULL DEFAULT 'dark',
            is_blocked INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_login_at TEXT NULL
        );
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_login_at TEXT NULL
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            scope TEXT NOT NULL,
            identifier TEXT NOT NULL,
            ip_address TEXT NOT NULL,
            attempted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS password_resets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL UNIQUE,
            expires_at TEXT NOT NULL,
            used_at TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS coins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            coingecko_id TEXT NOT NULL UNIQUE,
            symbol TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            glyph TEXT NOT NULL DEFAULT '●',
            accent TEXT NOT NULL DEFAULT 'primary',
            fallback_price_inr REAL NOT NULL DEFAULT 100.0000,
            fallback_change_24h REAL NOT NULL DEFAULT 0.00,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 100,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS holdings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            coin_id INTEGER NOT NULL,
            quantity REAL NOT NULL DEFAULT 0,
            avg_buy_price_inr REAL NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(user_id, coin_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            coin_id INTEGER NOT NULL,
            side TEXT NOT NULL,
            quantity REAL NOT NULL,
            price_inr REAL NOT NULL,
            subtotal_inr REAL NOT NULL,
            fee_inr REAL NOT NULL DEFAULT 0,
            total_inr REAL NOT NULL,
            realized_pnl_inr REAL NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS watchlist (
            user_id INTEGER NOT NULL,
            coin_id INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, coin_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS vault_positions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            coin_id INTEGER NOT NULL,
            principal_inr REAL NOT NULL,
            apy_percent REAL NOT NULL,
            lock_days INTEGER NOT NULL DEFAULT 30,
            status TEXT NOT NULL DEFAULT 'active',
            started_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            matures_at TEXT NOT NULL,
            withdrawn_at TEXT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            ip_address TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS payment_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            side TEXT NOT NULL,
            coin_symbol TEXT NOT NULL,
            unit_price_inr REAL NOT NULL,
            quantity REAL NOT NULL,
            total_inr REAL NOT NULL,
            screenshot_file TEXT NOT NULL,
            user_note TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'pending',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS admin_login_otps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_id INTEGER NOT NULL,
            otp_hash TEXT NOT NULL,
            attempts INTEGER NOT NULL DEFAULT 0,
            expires_at TEXT NOT NULL,
            used_at TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
        );
    ");

    if ((int)$pdo->query('SELECT COUNT(*) FROM coins')->fetchColumn() === 0) {
        $seed = $pdo->prepare(
            'INSERT OR IGNORE INTO coins (coingecko_id, symbol, name, glyph, accent, fallback_price_inr, fallback_change_24h, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)'
        );
        foreach ([
            ['usd-coin', 'USDC', 'USD Coin', '$', 'gain', 99.00, 0.02, 1],
            ['tether', 'USDT', 'Tether', '₮', 'primary', 99.00, 0.01, 2],
        ] as $row) {
            $seed->execute($row);
        }
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $st->execute(['telegram_url', 'https://t.me/your_channel']);
        $st->execute(['support_email', 'support@your-domain.com']);
        $st->execute(['usdc_price_inr', '99']);
        $st->execute(['usdt_price_inr', '99']);
        $st->execute(['payment_account_details', 'A/c Detail: XXXX-XXXX-XXXX (Set in Admin → Settings)']);
        $st->execute(['payment_barcode_file', '']);
        $st->execute(['demo_notice', 'Demo only — Paper trading with virtual ₹1,00,000 balance. No real money, deposits, withdrawals, or real wallets.']);
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (db_driver() === 'sqlite') {
        $path = (string)cfg('db.sqlite_path', COINNEST_ROOT . '/cache/local_preview.sqlite');
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        db_sqlite_init($pdo);
        return $pdo;
    }

    $host    = (string)cfg('db.host', 'localhost');
    $port    = (int)cfg('db.port', 3306);
    $name    = (string)cfg('db.name', '');
    $user    = (string)cfg('db.user', '');
    $pass    = (string)cfg('db.pass', '');
    $charset = (string)cfg('db.charset', 'utf8mb4');

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('CoinNest DB connection failed: ' . $ex->getMessage());
        http_response_code(500);
        exit('Database connection failed. Please check config/config.php and ensure sql/schema.sql is imported.');
    }

    return $pdo;
}

function db_now(): string
{
    return date('Y-m-d H:i:s');
}

function db_prepare_sql(string $sql): string
{
    if (db_driver() === 'sqlite') {
        $sql = preg_replace('/\s+FOR\s+UPDATE\b/i', '', $sql) ?? $sql;
        $sql = str_replace('NOW()', 'CURRENT_TIMESTAMP', $sql);
    }
    return $sql;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare(db_prepare_sql($sql));
    $stmt->execute($params);
    return $stmt;
}

function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $row) {
                $cache[$row['setting_key']] = (string)$row['setting_value'];
            }
        } catch (Throwable) {
            // Table may not exist yet during setup
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    if (db_driver() === 'sqlite') {
        db_query(
            'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at',
            [$key, $value, db_now()]
        );
        return;
    }
    db_query(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}
