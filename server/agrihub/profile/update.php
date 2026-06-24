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
$name  = trim($input['name']  ?? '');
$phone = trim($input['phone'] ?? '');

if (!$name) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name is required']);
    exit();
}

$conn = getConnection();
$stmt = $conn->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
$stmt->bind_param('ssi', $name, $phone, $user['sub']);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
