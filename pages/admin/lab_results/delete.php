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
    $stmt = $pdo->prepare("SELECT file_path FROM lab_results WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $del = $pdo->prepare("DELETE FROM lab_results WHERE id = ?");
    $del->execute([$id]);

    if (!empty($row['file_path'])) {
        $fullPath = __DIR__ . '/../../../' . ltrim($row['file_path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    $_SESSION['flash'] = 'Lab result deleted.';
}

header('Location: index.php');
exit;