<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM lab_results WHERE id = ?");
$stmt->execute([$id]);
$lab = $stmt->fetch();

if (!$lab) {
    header('Location: index.php');
    exit;
}

$errors = [];

$test_name = trim($_POST['test_name'] ?? (string)($lab['test_name'] ?? ''));
$result    = trim($_POST['result'] ?? (string)($lab['result'] ?? ''));
$file_path = $lab['file_path'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($test_name === '') {
        $errors[] = 'Test name is required.';
    }
    if ($result === '') {
        $errors[] = 'Result is required.';
    }

    if (!empty($_FILES['lab_file']['name'])) {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['lab_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Allowed file types: PDF, JPG, JPEG, PNG.';
        } elseif ($_FILES['lab_file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed.';
        } else {
            $uploadDir = __DIR__ . '/../../../uploads/lab_results';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $fileName = 'lab_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['lab_file']['tmp_name'], $uploadDir . '/' . $fileName)) {
                $file_path = 'uploads/lab_results/' . $fileName;
            } else {
                $errors[] = 'Could not save uploaded file.';
            }
        }
    }

    if (!$errors) {
        $upd = $pdo->prepare("
            UPDATE lab_results
            SET test_name = :test_name,
                result = :result,
                file_path = :file_path
            WHERE id = :id
        ");
        $upd->execute([
            ':test_name' => $test_name,
            ':result'    => $result,
            ':file_path' => $file_path,
            ':id'        => $id,
        ]);

        $_SESSION['flash'] = 'Lab result updated successfully.';
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Edit Lab Result #<?= (int)$id ?></h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php if (function_exists('csrf_field')): ?>
            <?= csrf_field() ?>
        <?php endif; ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="mb-3">
            <label class="form-label">Test Name</label>
            <input type="text" name="test_name" class="form-control" value="<?= htmlspecialchars($test_name) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Result</label>
            <textarea name="result" rows="3" class="form-control" required><?= htmlspecialchars($result) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Replace Attachment (PDF, JPG, PNG — optional)</label>
            <input type="file" name="lab_file" class="form-control">
            <?php if (!empty($file_path)): ?>
                <small class="text-muted">Current: <?= htmlspecialchars($file_path) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Update Lab Result</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>