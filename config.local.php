<?php
declare(strict_types=1);

/**
 * LOCAL PREVIEW OVERRIDE ONLY — DO NOT UPLOAD THIS FILE TO MILESWEB!
 * On this PC, mysqld.exe/mariadbd.exe is blocked by Windows Device Guard policy,
 * so local preview runs cleanly on SQLite using PHP 8.2 built-in server.
 * MilesWeb production uses MySQL (config/config.php + sql/schema.sql) unchanged.
 */

return [
    'app_url' => 'http://localhost:8000',
    'debug'   => true,

    'db' => [
        'driver'      => 'sqlite',
        'sqlite_path' => __DIR__ . '/../cache/local_preview.sqlite',
    ],
];
