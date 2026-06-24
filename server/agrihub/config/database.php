<?php
define('DB_HOST', 'sql306.infinityfree.com');
define('DB_USER', 'if0_42263686');
define('DB_PASS', 'q2qBbpzk3AtT');
define('DB_NAME', 'if0_42263686_agrihub_database');

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed',
        ]);
        exit();
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
