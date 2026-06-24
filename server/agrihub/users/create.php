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
    echo json_encode(['success' => false, 'message' => 'Only admins can create users']);
    exit();
}

$input    = json_decode(file_get_contents('php://input'), true);
$name     = trim($input['name']     ?? '');
$email    = trim($input['email']    ?? '');
$password = trim($input['password'] ?? '');
$role     = trim($input['role']     ?? 'farmer');
$phone    = trim($input['phone']    ?? '');

if (!$name || !$email || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name, email and password are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit();
}

$allowedRoles = ['farmer', 'trader', 'official', 'admin'];
if (!in_array($role, $allowedRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
    exit();
}

$conn = getConnection();

$check = $conn->prepare('SELECT id FROM users WHERE email = ?');
$check->bind_param('s', $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Email already exists']);
    $check->close();
    $conn->close();
    exit();
}
$check->close();

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $conn->prepare(
    'INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)'
);
$stmt->bind_param('sssss', $name, $email, $hash, $role, $phone);
$stmt->execute();
$id = $conn->insert_id;
$stmt->close();

$stmt2 = $conn->prepare(
    'SELECT id, name, email, role, phone, created_at,
            0 AS produce_count, 0 AS tx_count
     FROM users WHERE id = ?'
);
$stmt2->bind_param('i', $id);
$stmt2->execute();
$newUser = $stmt2->get_result()->fetch_assoc();
$stmt2->close();
$conn->close();

http_response_code(201);
echo json_encode(['success' => true, 'user' => $newUser]);
