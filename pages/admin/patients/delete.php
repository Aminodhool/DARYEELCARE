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
    $stmt = $pdo->prepare('SELECT user_id FROM patients WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([$id]);
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'patient'")->execute([(int)$row['user_id']]);
            $pdo->commit();
            $_SESSION['flash'] = 'Patient deleted.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash'] = 'Cannot delete patient because they may have linked appointments.';
        }
    }
}

header('Location: index.php');
exit;