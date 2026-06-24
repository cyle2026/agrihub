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

$current_password = trim($input['current_password'] ?? '');
$new_password     = trim($input['new_password']     ?? '');

if (!$current_password || !$new_password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Current and new passwords are required']);
    exit();
}

if (strlen($new_password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters']);
    exit();
}

$conn = getConnection();

// Fetch current hash
$stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
$stmt->bind_param('i', $user['sub']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || !password_verify($current_password, $row['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
    $conn->close();
    exit();
}

$hash  = password_hash($new_password, PASSWORD_BCRYPT);
$stmt2 = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
$stmt2->bind_param('si', $hash, $user['sub']);
$stmt2->execute();
$stmt2->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
