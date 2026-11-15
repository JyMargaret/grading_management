<?php
// PostgreSQL on the Ubuntu VM (same settings as your working test_db.php)
$host = '192.168.56.101';
$db   = 'myappdb';
$user = 'myuser';
$pass = 'mypassword';
$port = '5432';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db;user=$user;password=$pass");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    die('Cannot connect to the database. Check that the VM is running and includes/db.php is correct.');
}