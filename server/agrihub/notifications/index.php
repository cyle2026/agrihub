<?php
require_once '../cors.php';
require_once '../config/database.php';
require_once '../config/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$user  = getAuthUser();
$limit = max(1, min(100, intval($_GET['limit'] ?? 30)));
$conn  = getConnection();

$stmt = $conn->prepare(
    'SELECT * FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC LIMIT ?'
);
$stmt->bind_param('ii', $user['sub'], $limit);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $row['is_read'] = (bool) $row['is_read'];
    $notifications[] = $row;
}
$stmt->close();

$countStmt = $conn->prepare(
    'SELECT COUNT(*) AS unread FROM notifications WHERE user_id = ? AND is_read = 0'
);
$countStmt->bind_param('i', $user['sub']);
$countStmt->execute();
$unread_count = (int) $countStmt->get_result()->fetch_assoc()['unread'];
$countStmt->close();
$conn->close();

echo json_encode([
    'success'       => true,
    'notifications' => $notifications,
    'unread_count'  => $unread_count,
]);
