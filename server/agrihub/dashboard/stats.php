<?php
require_once '../cors.php';
require_once '../config/database.php';
require_once '../config/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

getAuthUser();

$conn  = getConnection();
$today = date('Y-m-d');

// ── Today's produce stats ────────────────────────────────────
$row = $conn->query(
    "SELECT COUNT(*) AS produce_today,
            COALESCE(SUM(quantity_kg), 0) AS produce_volume_today
     FROM produce
     WHERE DATE(created_at) = '$today'"
)->fetch_assoc();

$produce_today        = (int)   $row['produce_today'];
$produce_volume_today = (float) $row['produce_volume_today'];

// Yesterday produce
$yday = $conn->query(
    "SELECT COUNT(*) AS cnt FROM produce WHERE DATE(created_at) = DATE_SUB('$today', INTERVAL 1 DAY)"
)->fetch_assoc()['cnt'];
$produce_change = $yday > 0 ? round((($produce_today - $yday) / $yday) * 100) : null;

// ── Today's average price ────────────────────────────────────
$priceRow = $conn->query(
    "SELECT COALESCE(AVG(price_ugx), 0) AS avg_price_today FROM prices WHERE DATE(created_at) = '$today'"
)->fetch_assoc();
$avg_price_today = round((float) $priceRow['avg_price_today']);

$ydayPrice = (float) $conn->query(
    "SELECT COALESCE(AVG(price_ugx), 0) AS avg FROM prices WHERE DATE(created_at) = DATE_SUB('$today', INTERVAL 1 DAY)"
)->fetch_assoc()['avg'];
$avg_price_change = ($ydayPrice > 0 && $avg_price_today > 0)
    ? round((($avg_price_today - $ydayPrice) / $ydayPrice) * 100)
    : null;

// ── Today's transaction stats ────────────────────────────────
$txRow = $conn->query(
    "SELECT COUNT(*) AS tx_today, COALESCE(SUM(amount_ugx), 0) AS tx_value
     FROM transactions WHERE DATE(created_at) = '$today'"
)->fetch_assoc();
$transactions_today = (int)   $txRow['tx_today'];
$transactions_value = (float) $txRow['tx_value'];

$ydayTx = (int) $conn->query(
    "SELECT COUNT(*) AS cnt FROM transactions WHERE DATE(created_at) = DATE_SUB('$today', INTERVAL 1 DAY)"
)->fetch_assoc()['cnt'];
$transactions_change = $ydayTx > 0
    ? round((($transactions_today - $ydayTx) / $ydayTx) * 100)
    : null;

// ── Active traders today ─────────────────────────────────────
$traderRow = $conn->query(
    "SELECT COUNT(DISTINCT buyer_id) AS active_traders
     FROM transactions WHERE DATE(created_at) = '$today'"
)->fetch_assoc();
$active_traders = (int) $traderRow['active_traders'];

$ydayTraders = (int) $conn->query(
    "SELECT COUNT(DISTINCT buyer_id) AS cnt
     FROM transactions WHERE DATE(created_at) = DATE_SUB('$today', INTERVAL 1 DAY)"
)->fetch_assoc()['cnt'];
$traders_change = $ydayTraders > 0
    ? round((($active_traders - $ydayTraders) / $ydayTraders) * 100)
    : null;

// ── Recent activity (last 20 events) ────────────────────────
$activityResult = $conn->query(
    "SELECT 'produce' AS type, p.commodity AS detail, p.quantity_kg, NULL AS amount, p.created_at, u.name AS actor
     FROM produce p LEFT JOIN users u ON u.id = p.farmer_id
     UNION ALL
     SELECT 'price'   AS type, pr.commodity AS detail, NULL, pr.price_ugx, pr.created_at, u.name
     FROM prices pr LEFT JOIN users u ON u.id = pr.logged_by
     UNION ALL
     SELECT 'transaction' AS type, pd.commodity AS detail, t.quantity_kg, t.amount_ugx, t.created_at, u.name
     FROM transactions t
     LEFT JOIN produce pd ON pd.id = t.produce_id
     LEFT JOIN users   u  ON u.id  = t.recorded_by
     ORDER BY created_at DESC
     LIMIT 20"
);

$activity = [];
while ($r = $activityResult->fetch_assoc()) {
    $activity[] = $r;
}

// ── Today's commodity prices (latest per commodity) ──────────
$pricesResult = $conn->query(
    "SELECT commodity, price_ugx, unit
     FROM prices
     WHERE DATE(created_at) = '$today'
     GROUP BY commodity
     ORDER BY MAX(created_at) DESC
     LIMIT 10"
);
$commodity_prices = [];
while ($r = $pricesResult->fetch_assoc()) {
    $commodity_prices[] = $r;
}

$conn->close();

echo json_encode([
    'success' => true,
    'stats'   => [
        'produce_today'        => $produce_today,
        'produce_volume_today' => $produce_volume_today,
        'produce_change'       => $produce_change,
        'avg_price_today'      => $avg_price_today,
        'avg_price_change'     => $avg_price_change,
        'transactions_today'   => $transactions_today,
        'transactions_value'   => $transactions_value,
        'transactions_change'  => $transactions_change,
        'active_traders'       => $active_traders,
        'traders_change'       => $traders_change,
    ],
    'activity'         => $activity,
    'commodity_prices' => $commodity_prices,
]);
