<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
$stmt->execute([$id]);
$appt = $stmt->fetch();

if (!$appt) {
    header('Location: index.php');
    exit;
}

$patients = $pdo->query("
    SELECT p.id, u.full_name AS name
    FROM patients p
    INNER JOIN users u ON u.id = p.user_id
    ORDER BY u.full_name ASC
")->fetchAll();

$doctors = $pdo->query("
    SELECT d.id, u.full_name AS name, d.specialization
    FROM doctors d
    INNER JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name ASC
")->fetchAll();

$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$errors = [];

$patient_id       = (int)($_POST['patient_id'] ?? $appt['patient_id']);
$doctor_id        = (int)($_POST['doctor_id'] ?? $appt['doctor_id']);
$appointment_date = trim($_POST['appointment_date'] ?? $appt['appointment_date']);
$appointment_time = trim($_POST['appointment_time'] ?? substr((string)$appt['appointment_time'], 0, 5));
$status           = $_POST['status'] ?? $appt['status'];
$reason           = trim($_POST['reason'] ?? (string)($appt['reason'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($patient_id <= 0) {
        $errors[] = 'Please select a patient.';
    }
    if ($doctor_id <= 0) {
        $errors[] = 'Please select a doctor.';
    }
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'pending';
    }

    $timeNormalized = strlen($appointment_time) === 5 ? $appointment_time . ':00' : $appointment_time;

    if (!$errors && $status !== 'cancelled') {
        $conflictStmt = $pdo->prepare("
            SELECT id FROM appointments
            WHERE doctor_id = :doctor_id
              AND appointment_date = :appointment_date
              AND appointment_time = :appointment_time
              AND status != 'cancelled'
              AND id != :id
            LIMIT 1
        ");
        $conflictStmt->execute([
            ':doctor_id'        => $doctor_id,
            ':appointment_date' => $appointment_date,
            ':appointment_time' => $timeNormalized,
            ':id'               => $id,
        ]);
        if ($conflictStmt->fetch()) {
            $errors[] = 'Conflict: another active appointment exists at that date and time.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            UPDATE appointments
            SET patient_id = :patient_id,
                doctor_id = :doctor_id,
                appointment_date = :appointment_date,
                appointment_time = :appointment_time,
                status = :status,
                reason = :reason
            WHERE id = :id
        ");
        $stmt->execute([
            ':patient_id'       => $patient_id,
            ':doctor_id'        => $doctor_id,
            ':appointment_date' => $appointment_date,
            ':appointment_time' => $timeNormalized,
            ':status'           => $status,
            ':reason'           => $reason !== '' ? $reason : null,
            ':id'               => $id,
        ]);

        $_SESSION['flash'] = 'Appointment updated successfully.';
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Edit Appointment</h2>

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
            <label class="form-label">Patient</label>
            <select name="patient_id" class="form-select" required>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= $patient_id === (int)$p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Doctor</label>
            <select name="doctor_id" class="form-select" required>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $doctor_id === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['name']) ?><?= !empty($d['specialization']) ? ' (' . htmlspecialchars($d['specialization']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" name="appointment_date" class="form-control" value="<?= htmlspecialchars($appointment_date) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Time</label>
            <input type="time" name="appointment_time" class="form-control" value="<?= htmlspecialchars(substr($appointment_time, 0, 5)) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Reason (Optional)</label>
            <textarea name="reason" class="form-control" rows="3"><?= htmlspecialchars($reason) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Update Appointment</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>