<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method Not Allowed';
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$email = filter_var($email, FILTER_VALIDATE_EMAIL);
if (!$email) {
    header('Location: index.php?subscribed=0');
    exit;
}

$pdo = include __DIR__ . '/db.php';
try {
    $stmt = $pdo->prepare('INSERT INTO newsletter (email, created_at) VALUES (:email, NOW())');
    $stmt->execute([':email' => $email]);
} catch (PDOException $e) {
   
}

header('Location: index.php?subscribed=1');
exit;
