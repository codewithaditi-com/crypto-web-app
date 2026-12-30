<?php
declare(strict_types=1);

/**
 * CoinNest Demo — CoinGecko API Client with Server-Side File Caching
 * Falls back gracefully to stale cache or DB fallback prices if rate-limited/offline.
 */

function coingecko_http_get(string $url): ?string
{
    $timeout = (int)cfg('coingecko.timeout_seconds', 8);
    $apiKey  = trim((string)cfg('coingecko.api_key', ''));

    $headers = [
        'Accept: application/json',
        'User-Agent: CoinNestDemo/1.0',
    ];
    if ($apiKey !== '') {
        $headers[] = 'x-cg-demo-api-key: ' . $apiKey;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($body) && $code >= 200 && $code < 300) {
            return $body;
        }
        return null;
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => $timeout,
            'header'  => implode("\r\n", $headers) . "\r\n",
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    return is_string($body) ? $body : null;
}

function cache_path(string $name): string
{
    $dir = COINNEST_ROOT . '/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
}

function get_listed_coins(bool $activeOnly = true): array
{
    $sql = $activeOnly
        ? 'SELECT * FROM coins WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        : 'SELECT * FROM coins ORDER BY sort_order ASC, id ASC';
    return db_query($sql)->fetchAll();
}

/**
 * Returns live/cached CoinGecko market data keyed by coingecko_id.
 * Automatically merges DB fallback values so UI always displays crisp data.
 */
function get_market_data(): array
{
    $coins = get_listed_coins(true);
    if (!$coins) {
        return ['source' => 'empty', 'updated_at' => time(), 'coins' => []];
    }

    $ids = array_column($coins, 'coingecko_id');
    sort($ids);
    $cacheKey = 'markets_' . substr(sha1(implode(',', $ids)), 0, 12) . '.json';
    $file = cache_path($cacheKey);
    $ttl = (int)cfg('coingecko.price_cache_ttl', 60);

    $cached = null;
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['data'])) {
                $cached = $decoded;
            }
        }
    }

    $source = 'cache';
    $remoteMap = [];

    if ($cached && (time() - (int)($cached['fetched_at'] ?? 0)) < $ttl) {
        $remoteMap = $cached['data'];
    } else {
        $base = rtrim((string)cfg('coingecko.base_url', 'https://api.coingecko.com/api/v3'), '/');
        $url = $base . '/coins/markets?' . http_build_query([
            'vs_currency'             => 'inr',
            'ids'                     => implode(',', $ids),
            'order'                   => 'market_cap_desc',
            'sparkline'               => 'true',
            'price_change_percentage' => '24h',
        ]);
        $resp = coingecko_http_get($url);
        if ($resp !== null) {
            $rows = json_decode($resp, true);
            if (is_array($rows) && count($rows) > 0) {
                foreach ($rows as $row) {
                    if (!isset($row['id'])) {
                        continue;
                    }
                    $spark = $row['sparkline_in_7d']['price'] ?? [];
                    if (is_array($spark) && count($spark) > 24) {
                        // Downsample to ~20 clean points for crisp SVG sparklines
                        $step = max(1, (int)floor(count($spark) / 20));
                        $sampled = [];
                        for ($i = 0, $n = count($spark); $i < $n; $i += $step) {
                            $sampled[] = round((float)$spark[$i], 4);
                        }
                        $spark = $sampled;
                    }
                    $remoteMap[$row['id']] = [
                        'price_inr'  => (float)($row['current_price'] ?? 0),
                        'change_24h' => round((float)($row['price_change_percentage_24h'] ?? 0), 2),
                        'high_24h'   => (float)($row['high_24h'] ?? 0),
                        'low_24h'    => (float)($row['low_24h'] ?? 0),
                        'volume_24h' => (float)($row['total_volume'] ?? 0),
                        'market_cap' => (float)($row['market_cap'] ?? 0),
                        'sparkline'  => $spark,
                    ];
                }
                @file_put_contents(
                    $file,
                    json_encode(['fetched_at' => time(), 'data' => $remoteMap]),
                    LOCK_EX
                );
                $source = 'live';
            }
        }
        if (!$remoteMap && $cached) {
            $remoteMap = $cached['data'];
            $source = 'stale_cache';
        } elseif (!$remoteMap) {
            $source = 'fallback';
        }
    }

    $merged = [];
    foreach ($coins as $c) {
        $gid = $c['coingecko_id'];
        $live = $remoteMap[$gid] ?? null;
        $price = ($live && $live['price_inr'] > 0) ? (float)$live['price_inr'] : (float)$c['fallback_price_inr'];
        $chg = $live ? (float)$live['change_24h'] : (float)$c['fallback_change_24h'];
        $spark = ($live && !empty($live['sparkline'])) ? $live['sparkline'] : generate_fallback_sparkline($price, $chg, (int)$c['id']);

        $merged[] = [
            'id'           => (int)$c['id'],
            'coingecko_id' => $gid,
            'symbol'       => (string)$c['symbol'],
            'name'         => (string)$c['name'],
            'glyph'        => (string)$c['glyph'],
            'accent'       => (string)$c['accent'],
            'price_inr'    => $price,
            'change_24h'   => $chg,
            'high_24h'     => $live ? (float)$live['high_24h'] : round($price * 1.024, 2),
            'low_24h'      => $live ? (float)$live['low_24h'] : round($price * 0.974, 2),
            'volume_24h'   => $live ? (float)$live['volume_24h'] : 0.0,
            'market_cap'   => $live ? (float)$live['market_cap'] : 0.0,
            'sparkline'    => $spark,
        ];
    }

    return [
        'source'     => $source,
        'updated_at' => $source === 'live' ? time() : (int)($cached['fetched_at'] ?? time()),
        'coins'      => $merged,
    ];
}

function generate_fallback_sparkline(float $price, float $changePct, int $seed): array
{
    $pts = [];
    $start = $price / max(0.2, 1 + ($changePct / 100));
    for ($i = 0; $i < 16; $i++) {
        $t = $i / 15;
        $wave = sin($i * 0.9 + $seed) * 0.014;
        $pts[] = round($start + ($price - $start) * $t + ($price * $wave), 4);
    }
    return $pts;
}

/**
 * Fetches historical market chart points [timestamp_ms, price_inr] cached on server.
 */
function get_coin_chart(string $coingeckoId, string $days = '7'): array
{
    $allowed = ['1', '7', '30', '90', '365'];
    if (!in_array($days, $allowed, true)) {
        $days = '7';
    }
    $gid = preg_replace('/[^a-z0-9-]/', '', strtolower($coingeckoId)) ?: 'usd-coin';
    $file = cache_path("chart_{$gid}_{$days}.json");
    $ttl = (int)cfg('coingecko.chart_cache_ttl', 300);

    $cached = null;
    if (is_file($file)) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded) && isset($decoded['prices'])) {
            $cached = $decoded;
            if ((time() - (int)($decoded['fetched_at'] ?? 0)) < $ttl) {
                return ['source' => 'cache', 'days' => $days, 'prices' => $decoded['prices']];
            }
        }
    }

    $base = rtrim((string)cfg('coingecko.base_url', 'https://api.coingecko.com/api/v3'), '/');
    $url = $base . '/coins/' . rawurlencode($gid) . '/market_chart?' . http_build_query([
        'vs_currency' => 'inr',
        'days'        => $days,
    ]);
    $resp = coingecko_http_get($url);
    if ($resp !== null) {
        $json = json_decode($resp, true);
        if (is_array($json) && !empty($json['prices']) && is_array($json['prices'])) {
            $prices = $json['prices'];
            // Downsample to max ~48 points for crisp smooth SVG rendering
            if (count($prices) > 48) {
                $step = (int)ceil(count($prices) / 48);
                $sampled = [];
                for ($i = 0, $n = count($prices); $i < $n; $i += $step) {
                    $sampled[] = [(int)$prices[$i][0], round((float)$prices[$i][1], 4)];
                }
                $last = end($prices);
                $sampled[] = [(int)$last[0], round((float)$last[1], 4)];
                $prices = $sampled;
            }
            @file_put_contents($file, json_encode(['fetched_at' => time(), 'prices' => $prices]), LOCK_EX);
            return ['source' => 'live', 'days' => $days, 'prices' => $prices];
        }
    }

    if ($cached) {
        return ['source' => 'stale_cache', 'days' => $days, 'prices' => $cached['prices']];
    }

    // Fallback synthetic series around DB/cached price
    $row = db_query('SELECT id, fallback_price_inr, fallback_change_24h FROM coins WHERE coingecko_id = ? LIMIT 1', [$gid])->fetch();
    $basePrice = $row ? (float)$row['fallback_price_inr'] : 1000.0;
    $chg = $row ? (float)$row['fallback_change_24h'] : 3.2;
    $spark = generate_fallback_sparkline($basePrice, $chg * ($days === '30' ? 2.1 : 1.0), (int)($row['id'] ?? 1));
    $nowMs = time() * 1000;
    $spanMs = ((int)$days) * 86400 * 1000;
    $prices = [];
    $cnt = count($spark);
    foreach ($spark as $i => $val) {
        $prices[] = [(int)($nowMs - $spanMs + ($spanMs * ($i / max(1, $cnt - 1)))), $val];
    }
    return ['source' => 'fallback', 'days' => $days, 'prices' => $prices];
}

function format_compact_inr(float $num): string
{
    if ($num <= 0) {
        return '—';
    }
    if ($num >= 1e12) {
        return '₹' . number_format($num / 1e12, 2) . 'L Cr';
    }
    if ($num >= 1e7) {
        return '₹' . number_format($num / 1e7, 0) . ' Cr';
    }
    if ($num >= 1e5) {
        return '₹' . number_format($num / 1e5, 2) . ' L';
    }
    return format_inr($num, 0);
}
