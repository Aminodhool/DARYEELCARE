<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.id, p.user_id, p.gender, p.date_of_birth, p.address,
           u.full_name, u.phone, u.email
    FROM patients p
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$patient = $stmt->fetch();

if (!$patient) {
    header('Location: index.php');
    exit;
}

$errors = [];

$full_name     = trim($_POST['full_name'] ?? $patient['full_name']);
$phone         = trim($_POST['phone'] ?? (string)($patient['phone'] ?? ''));
$email         = trim($_POST['email'] ?? (string)($patient['email'] ?? ''));
$gender        = trim($_POST['gender'] ?? (string)($patient['gender'] ?? 'Female'));
$date_of_birth = trim($_POST['date_of_birth'] ?? (string)($patient['date_of_birth'] ?? ''));
$address       = trim($_POST['address'] ?? (string)($patient['address'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    }
    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $gender = 'Female';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $userStmt = $pdo->prepare("
                UPDATE users
                SET full_name = :full_name, phone = :phone, email = :email
                WHERE id = :user_id
            ");
            $userStmt->execute([
                ':full_name' => $full_name,
                ':phone'     => $phone,
                ':email'     => $email !== '' ? $email : null,
                ':user_id'   => (int)$patient['user_id'],
            ]);

            $patStmt = $pdo->prepare("
                UPDATE patients
                SET gender = :gender, date_of_birth = :date_of_birth, address = :address
                WHERE id = :id
            ");
            $patStmt->execute([
                ':gender'        => $gender,
                ':date_of_birth' => $date_of_birth !== '' ? $date_of_birth : null,
                ':address'       => $address !== '' ? $address : null,
                ':id'            => $id,
            ]);

            $pdo->commit();
            $_SESSION['flash'] = 'Patient updated successfully.';
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to update patient.';
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Edit Patient</h2>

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
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($full_name) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email (Optional)</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
                <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($date_of_birth) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>">
        </div>

        <button type="submit" class="btn btn-primary">Update Patient</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>