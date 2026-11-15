<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id'])) audit($pdo, 'auth.logout');
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;