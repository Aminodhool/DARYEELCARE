<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM visits WHERE id = ?");
$stmt->execute([$id]);
$visit = $stmt->fetch();

if (!$visit) {
    header('Location: index.php');
    exit;
}

$errors = [];

$diagnosis    = trim($_POST['diagnosis'] ?? (string)($visit['diagnosis'] ?? ''));
$prescription = trim($_POST['prescription'] ?? (string)($visit['prescription'] ?? ''));
$notes        = trim($_POST['notes'] ?? (string)($visit['notes'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($diagnosis === '') {
        $errors[] = 'Diagnosis is required.';
    }

    if (!$errors) {
        $upd = $pdo->prepare("
            UPDATE visits
            SET diagnosis = :diagnosis,
                prescription = :prescription,
                notes = :notes
            WHERE id = :id
        ");
        $upd->execute([
            ':diagnosis'    => $diagnosis,
            ':prescription' => $prescription !== '' ? $prescription : null,
            ':notes'        => $notes !== '' ? $notes : null,
            ':id'           => $id,
        ]);

        $_SESSION['flash'] = 'Visit updated successfully.';
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Edit Visit #<?= (int)$id ?></h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')): ?>
            <?= csrf_field() ?>
        <?php endif; ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="mb-3">
            <label class="form-label">Diagnosis</label>
            <input type="text" name="diagnosis" class="form-control" value="<?= htmlspecialchars($diagnosis) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Prescription</label>
            <textarea name="prescription" rows="2" class="form-control"><?= htmlspecialchars($prescription) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="3" class="form-control"><?= htmlspecialchars($notes) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Update Visit</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>