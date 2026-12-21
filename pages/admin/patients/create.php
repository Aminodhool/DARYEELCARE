<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$errors = [];

$full_name     = trim($_POST['full_name'] ?? '');
$phone         = trim($_POST['phone'] ?? '');
$email         = trim($_POST['email'] ?? '');
$password      = trim($_POST['password'] ?? '');
$gender        = trim($_POST['gender'] ?? 'Female');
$date_of_birth = trim($_POST['date_of_birth'] ?? '');
$address       = trim($_POST['address'] ?? '');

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
    if ($password === '' || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $gender = 'Female';
    }

    if (!$errors) {
        // Hubi in email ama phone aysan horay u jirin
        if ($email !== '') {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors[] = 'Email address is already registered.';
            }
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $userStmt = $pdo->prepare("
                INSERT INTO users (full_name, phone, email, password_hash, role)
                VALUES (:full_name, :phone, :email, :password_hash, 'patient')
            ");
            $userStmt->execute([
                ':full_name'     => $full_name,
                ':phone'         => $phone,
                ':email'         => $email !== '' ? $email : null,
                ':password_hash' => $passwordHash,
            ]);
            $userId = (int)$pdo->lastInsertId();

            $patStmt = $pdo->prepare("
                INSERT INTO patients (user_id, gender, date_of_birth, address)
                VALUES (:user_id, :gender, :date_of_birth, :address)
            ");
            $patStmt->execute([
                ':user_id'       => $userId,
                ':gender'        => $gender,
                ':date_of_birth' => $date_of_birth !== '' ? $date_of_birth : null,
                ':address'       => $address !== '' ? $address : null,
            ]);

            $pdo->commit();
            $_SESSION['flash'] = 'Patient added successfully.';
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to save patient. Please try again.';
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Add Patient</h2>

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
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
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

        <button type="submit" class="btn btn-primary">Save Patient</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>