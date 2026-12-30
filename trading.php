<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Atomic Paper-Trading Engine & Portfolio Calculator
 * All trades use virtual funds only (SELECT ... FOR UPDATE inside DB transaction).
 */

function get_user_watchlist_ids(int $userId): array
{
    $rows = db_query('SELECT coin_id FROM watchlist WHERE user_id = ?', [$userId])->fetchAll();
    return array_map(static fn($r) => (int)$r['coin_id'], $rows);
}

function get_portfolio_summary(int $userId, ?array $market = null): array
{
    $market = $market ?? get_market_data();
    $priceMap = [];
    foreach ($market['coins'] as $c) {
        $priceMap[(int)$c['id']] = $c;
    }

    $user = db_query('SELECT virtual_balance FROM users WHERE id = ? LIMIT 1', [$userId])->fetch();
    $cashBalance = (float)($user['virtual_balance'] ?? cfg('initial_balance', 100000.0));

    $rows = db_query(
        'SELECT h.coin_id, h.quantity, h.avg_buy_price_inr, c.symbol, c.name, c.glyph, c.accent, c.coingecko_id
         FROM holdings h
         JOIN coins c ON c.id = h.coin_id
         WHERE h.user_id = ? AND h.quantity > 0
         ORDER BY h.quantity * h.avg_buy_price_inr DESC',
        [$userId]
    )->fetchAll();

    $holdings = [];
    $holdingsValue = 0.0;
    $costBasis = 0.0;

    foreach ($rows as $r) {
        $cid = (int)$r['coin_id'];
        $qty = (float)$r['quantity'];
        $avg = (float)$r['avg_buy_price_inr'];
        $m = $priceMap[$cid] ?? null;
        $curPrice = $m ? (float)$m['price_inr'] : $avg;
        $change24h = $m ? (float)$m['change_24h'] : 0.0;
        $value = $qty * $curPrice;
        $basis = $qty * $avg;
        $pnl = $value - $basis;
        $pnlPct = $basis > 0 ? ($pnl / $basis) * 100 : 0.0;

        $holdingsValue += $value;
        $costBasis += $basis;

        $holdings[] = [
            'coin_id'        => $cid,
            'coingecko_id'   => (string)$r['coingecko_id'],
            'symbol'         => (string)$r['symbol'],
            'name'           => (string)$r['name'],
            'glyph'          => (string)$r['glyph'],
            'accent'         => (string)$r['accent'],
            'quantity'       => $qty,
            'avg_buy_price'  => $avg,
            'current_price'  => $curPrice,
            'change_24h'     => $change24h,
            'value_inr'      => $value,
            'cost_basis_inr' => $basis,
            'pnl_inr'        => $pnl,
            'pnl_pct'        => $pnlPct,
            'sparkline'      => $m['sparkline'] ?? [],
        ];
    }

    $realizedPnl = (float)(db_query(
        "SELECT COALESCE(SUM(realized_pnl_inr), 0) FROM transactions WHERE user_id = ? AND side = 'sell'",
        [$userId]
    )->fetchColumn() ?: 0);

    $vaultLocked = (float)(db_query(
        "SELECT COALESCE(SUM(principal_inr), 0) FROM vault_positions WHERE user_id = ? AND status = 'active'",
        [$userId]
    )->fetchColumn() ?: 0);

    $unrealizedPnl = $holdingsValue - $costBasis;
    $totalPortfolio = $cashBalance + $holdingsValue + $vaultLocked;
    $initial = (float)cfg('initial_balance', 100000.0);
    $totalPnl = $totalPortfolio - $initial;
    $totalPnlPct = $initial > 0 ? ($totalPnl / $initial) * 100 : 0.0;

    return [
        'cash_inr'         => $cashBalance,
        'holdings_inr'     => $holdingsValue,
        'vault_locked_inr' => $vaultLocked,
        'total_inr'        => $totalPortfolio,
        'cost_basis_inr'   => $costBasis,
        'unrealized_pnl'   => $unrealizedPnl,
        'realized_pnl'     => $realizedPnl,
        'total_pnl'        => $totalPnl,
        'total_pnl_pct'    => $totalPnlPct,
        'holdings'         => $holdings,
        'initial_balance'  => $initial,
    ];
}

/**
 * Executes a virtual buy or sell order atomically against live/cached server price.
 */
function execute_demo_trade(int $userId, int $coinId, string $side, float $amountInr): array
{
    if (!in_array($side, ['buy', 'sell'], true)) {
        return ['ok' => false, 'error' => 'Invalid order side.'];
    }
    if (!is_finite($amountInr) || $amountInr < 10.0) {
        return ['ok' => false, 'error' => 'Minimum demo order amount is ₹10.'];
    }
    if ($amountInr > 10000000.0) {
        return ['ok' => false, 'error' => 'Maximum single demo order is ₹1,00,00,000.'];
    }

    // Fetch authoritative server-side price
    $market = get_market_data();
    $coin = null;
    foreach ($market['coins'] as $c) {
        if ((int)$c['id'] === $coinId) {
            $coin = $c;
            break;
        }
    }
    if (!$coin || $coin['price_inr'] <= 0) {
        return ['ok' => false, 'error' => 'Selected coin is not currently available for trading.'];
    }

    $price = (float)$coin['price_inr'];
    $feeRate = (float)cfg('trade_fee_rate', 0.001);
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $userStmt = $pdo->prepare(db_prepare_sql('SELECT virtual_balance, is_blocked FROM users WHERE id = ? FOR UPDATE'));
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
        if (!$user || (int)$user['is_blocked'] === 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Account unavailable or blocked.'];
        }
        $balance = (float)$user['virtual_balance'];

        $hStmt = $pdo->prepare(db_prepare_sql('SELECT id, quantity, avg_buy_price_inr FROM holdings WHERE user_id = ? AND coin_id = ? FOR UPDATE'));
        $hStmt->execute([$userId, $coinId]);
        $holding = $hStmt->fetch();

        if ($side === 'buy') {
            $fee = round($amountInr * $feeRate, 2);
            $totalCost = round($amountInr + $fee, 2);
            if ($totalCost > $balance + 0.0001) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Insufficient virtual INR balance. Required: ' . format_inr($totalCost)];
            }
            $qty = round($amountInr / $price, 10);
            if ($qty <= 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Order amount is too small for this coin price.'];
            }

            $newBalance = round($balance - $totalCost, 2);
            $pdo->prepare('UPDATE users SET virtual_balance = ? WHERE id = ?')->execute([$newBalance, $userId]);

            if ($holding) {
                $oldQty = (float)$holding['quantity'];
                $oldAvg = (float)$holding['avg_buy_price_inr'];
                $newQty = $oldQty + $qty;
                $newAvg = (($oldQty * $oldAvg) + $amountInr) / $newQty;
                $pdo->prepare('UPDATE holdings SET quantity = ?, avg_buy_price_inr = ? WHERE id = ?')
                    ->execute([$newQty, round($newAvg, 4), (int)$holding['id']]);
            } else {
                $pdo->prepare('INSERT INTO holdings (user_id, coin_id, quantity, avg_buy_price_inr) VALUES (?, ?, ?, ?)')
                    ->execute([$userId, $coinId, $qty, round($price, 4)]);
            }

            $pdo->prepare(
                'INSERT INTO transactions (user_id, coin_id, side, quantity, price_inr, subtotal_inr, fee_inr, total_inr, realized_pnl_inr)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'
            )->execute([$userId, $coinId, 'buy', $qty, round($price, 4), round($amountInr, 2), $fee, $totalCost]);

            $txId = (int)$pdo->lastInsertId();
            $pdo->commit();
            return [
                'ok'           => true,
                'tx_id'        => $txId,
                'message'      => sprintf('Demo buy complete: %s %s for %s', format_qty($qty), $coin['symbol'], format_inr($totalCost)),
                'new_balance'  => $newBalance,
                'quantity'     => $qty,
                'price_inr'    => $price,
                'fee_inr'      => $fee,
                'total_inr'    => $totalCost,
                'realized_pnl' => 0.0,
            ];
        }

        // SELL side
        $heldQty = $holding ? (float)$holding['quantity'] : 0.0;
        $avgBuy  = $holding ? (float)$holding['avg_buy_price_inr'] : 0.0;
        $maxSellValue = $heldQty * $price;
        if ($heldQty <= 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'You do not hold any ' . $coin['symbol'] . ' to sell.'];
        }

        // Clamp tiny floating-point rounding ONLY when user clicks Max (~0.1% band), reject excessive amounts
        if ($amountInr > ($maxSellValue * 1.001)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Insufficient ' . $coin['symbol'] . ' balance. Available: ' . format_qty($heldQty) . ' ' . $coin['symbol'] . ' (~' . format_inr($maxSellValue, 2) . ')'];
        }
        $qty = $amountInr >= ($maxSellValue * 0.9999) ? $heldQty : round($amountInr / $price, 10);
        if ($qty > $heldQty) {
            $qty = $heldQty;
        }
        if ($qty <= 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Order amount is too small for this coin price.'];
        }

        $gross = round($qty * $price, 2);
        $fee = round($gross * $feeRate, 2);
        $netProceeds = round($gross - $fee, 2);
        $realizedPnl = round($netProceeds - ($qty * $avgBuy), 2);
        $newBalance = round($balance + $netProceeds, 2);
        $remainingQty = max(0.0, $heldQty - $qty);

        $pdo->prepare('UPDATE users SET virtual_balance = ? WHERE id = ?')->execute([$newBalance, $userId]);

        if ($remainingQty < 1e-9) {
            $pdo->prepare('DELETE FROM holdings WHERE id = ?')->execute([(int)$holding['id']]);
        } else {
            $pdo->prepare('UPDATE holdings SET quantity = ? WHERE id = ?')->execute([$remainingQty, (int)$holding['id']]);
        }

        $pdo->prepare(
            'INSERT INTO transactions (user_id, coin_id, side, quantity, price_inr, subtotal_inr, fee_inr, total_inr, realized_pnl_inr)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $coinId, 'sell', $qty, round($price, 4), $gross, $fee, $netProceeds, $realizedPnl]);

        $txId = (int)$pdo->lastInsertId();
        $pdo->commit();
        return [
            'ok'           => true,
            'tx_id'        => $txId,
            'message'      => sprintf('Demo sell complete: %s %s for %s', format_qty($qty), $coin['symbol'], format_inr($netProceeds)),
            'new_balance'  => $newBalance,
            'quantity'     => $qty,
            'price_inr'    => $price,
            'fee_inr'      => $fee,
            'total_inr'    => $netProceeds,
            'realized_pnl' => $realizedPnl,
        ];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Demo trade failed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'Trade could not be processed. Please try again.'];
    }
}

function build_sparkline_svg(array $points, bool $isGain, string $class = 'spark-svg'): string
{
    if (count($points) < 2) {
        $points = $isGain ? [10, 11, 10.8, 12, 12.6, 14] : [14, 13.2, 13.5, 11.8, 11.2, 9.5];
    }
    $min = min($points);
    $max = max($points);
    $range = ($max - $min) ?: 1.0;
    $w = 80;
    $h = 28;
    $pad = 3;
    $n = count($points);
    $coords = [];
    foreach (array_values($points) as $i => $p) {
        $x = round(($i / max(1, $n - 1)) * ($w - 4) + 2, 1);
        $y = round($h - $pad - ((($p - $min) / $range) * ($h - 2 * $pad)), 1);
        $coords[] = ($i === 0 ? 'M' : 'L') . $x . ',' . $y;
    }
    $color = $isGain ? '#22C55E' : '#EF4444';
    return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="' . e($class) . '" aria-hidden="true">'
        . '<path d="' . implode(' ', $coords) . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
}
