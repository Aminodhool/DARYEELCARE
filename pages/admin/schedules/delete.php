<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (function_exists('check_csrf')) {
    check_csrf();
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?');
    $stmt->execute([$id]);
    $_SESSION['flash'] = 'Schedule deleted.';
}

header('Location: index.php');
exit;