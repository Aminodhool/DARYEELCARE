<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$visits = $pdo->query("
    SELECT v.id,
           v.diagnosis,
           up.full_name AS patient_name,
           ud.full_name AS doctor_name
    FROM visits v
    LEFT JOIN appointments a ON a.id = v.appointment_id
    LEFT JOIN patients p ON p.id = a.patient_id
    LEFT JOIN users up ON up.id = p.user_id
    LEFT JOIN doctors d ON d.id = a.doctor_id
    LEFT JOIN users ud ON ud.id = d.user_id
    ORDER BY v.id DESC
")->fetchAll();

$errors = [];

$visit_id  = (int)($_POST['visit_id'] ?? 0);
$test_name = trim($_POST['test_name'] ?? '');
$result    = trim($_POST['result'] ?? '');
$file_path = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($visit_id <= 0) {
        $errors[] = 'Please select a visit.';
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
        $stmt = $pdo->prepare("
            INSERT INTO lab_results (visit_id, test_name, result, file_path)
            VALUES (:visit_id, :test_name, :result, :file_path)
        ");
        $stmt->execute([
            ':visit_id'  => $visit_id,
            ':test_name' => $test_name,
            ':result'    => $result,
            ':file_path' => $file_path,
        ]);

        $_SESSION['flash'] = 'Lab result added successfully.';
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Add Lab Result</h2>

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

        <div class="mb-3">
            <label class="form-label">Visit</label>
            <select name="visit_id" class="form-select" required>
                <option value="">-- Select Visit --</option>
                <?php foreach ($visits as $v): ?>
                    <option value="<?= (int)$v['id'] ?>" <?= $visit_id === (int)$v['id'] ? 'selected' : '' ?>>
                        Visit #<?= (int)$v['id'] ?> — <?= htmlspecialchars($v['patient_name'] ?? 'Patient') ?> (<?= htmlspecialchars($v['diagnosis'] ?? '') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Test Name</label>
            <input type="text" name="test_name" class="form-control" value="<?= htmlspecialchars($test_name) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Result</label>
            <textarea name="result" rows="3" class="form-control" required><?= htmlspecialchars($result) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Attachment (PDF, JPG, PNG — optional)</label>
            <input type="file" name="lab_file" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Save Lab Result</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>