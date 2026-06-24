<?php
require_once '../cors.php';
require_once '../config/database.php';
require_once '../config/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$user  = getAuthUser();
$input = json_decode(file_get_contents('php://input'), true);
$id    = intval($input['id'] ?? 0);
$conn  = getConnection();

if ($id === 0) {
    // Mark ALL as read for this user
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->bind_param('i', $user['sub']);
} else {
    // Mark a single notification as read
    $stmt = $conn->prepare(
        'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?'
    );
    $stmt->bind_param('ii', $id, $user['sub']);
}

$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Marked as read']);
