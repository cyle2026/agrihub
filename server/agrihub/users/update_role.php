<?php
require_once '../cors.php';
require_once '../config/database.php';
require_once '../config/jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$caller = getAuthUser();

if ($caller['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only admins can change roles']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$id    = intval($input['id']   ?? 0);
$role  = trim($input['role']   ?? '');

$allowedRoles = ['farmer', 'trader', 'official', 'admin'];
if (!$id || !in_array($role, $allowedRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Valid user ID and role are required']);
    exit();
}

// Prevent admin from demoting themselves
if ($id === $caller['sub']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'You cannot change your own role']);
    exit();
}

$conn = getConnection();
$stmt = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
$stmt->bind_param('si', $role, $id);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Role updated']);
