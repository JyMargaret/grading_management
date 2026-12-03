<?php
$host = '172.17.176.1';
$db   = 'grading_management';
$user = 'grading_user';
$pass = 'PickAPassword123';
$port = '3306';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Cannot connect to the database. Check that the VM is running and includes/db.php is correct.');
}