<?php
require_once '../cors.php';
require_once '../config/database.php';
require_once '../config/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$user = getAuthUser();
$id   = $user['sub'];
$conn = getConnection();

// Produce stats
$pRow = $conn->query(
    "SELECT COUNT(*) AS produce_registered, COALESCE(SUM(quantity_kg), 0) AS produce_volume
     FROM produce WHERE farmer_id = $id"
)->fetch_assoc();

// Sales (as seller in transactions)
$sRow = $conn->query(
    "SELECT COUNT(*) AS sales, COALESCE(SUM(amount_ugx), 0) AS sales_value
     FROM transactions WHERE seller_id = $id"
)->fetch_assoc();

// Purchases (as buyer in transactions)
$bRow = $conn->query(
    "SELECT COUNT(*) AS purchases, COALESCE(SUM(amount_ugx), 0) AS purchase_value
     FROM transactions WHERE buyer_id = $id"
)->fetch_assoc();

// Prices logged
$prRow = $conn->query(
    "SELECT COUNT(*) AS prices_logged FROM prices WHERE logged_by = $id"
)->fetch_assoc();

// Member since
$memberRow = $conn->query(
    "SELECT created_at AS member_since FROM users WHERE id = $id"
)->fetch_assoc();

$conn->close();

echo json_encode([
    'success' => true,
    'stats'   => [
        'produce_registered' => (int)   $pRow['produce_registered'],
        'produce_volume'     => (float) $pRow['produce_volume'],
        'sales'              => (int)   $sRow['sales'],
        'sales_value'        => (float) $sRow['sales_value'],
        'purchases'          => (int)   $bRow['purchases'],
        'purchase_value'     => (float) $bRow['purchase_value'],
        'prices_logged'      => (int)   $prRow['prices_logged'],
        'member_since'       => $memberRow['member_since'] ?? null,
    ],
]);
