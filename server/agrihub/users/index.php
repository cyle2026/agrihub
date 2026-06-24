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

if (!in_array($user['role'], ['admin', 'official'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn   = getConnection();
$result = $conn->query(
    'SELECT u.id, u.name, u.email, u.role, u.phone, u.created_at,
            COUNT(DISTINCT p.id) AS produce_count,
            COUNT(DISTINCT t.id) AS tx_count
     FROM users u
     LEFT JOIN produce      p ON p.farmer_id = u.id
     LEFT JOIN transactions t ON t.buyer_id  = u.id OR t.seller_id = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC'
);

$users = [];
while ($row = $result->fetch_assoc()) {
    $row['produce_count'] = (int) $row['produce_count'];
    $row['tx_count']      = (int) $row['tx_count'];
    $users[] = $row;
}

$conn->close();
echo json_encode(['success' => true, 'users' => $users]);
