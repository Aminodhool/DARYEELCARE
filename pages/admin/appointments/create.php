<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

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

$patient_id       = (int)($_POST['patient_id'] ?? 0);
$doctor_id        = (int)($_POST['doctor_id'] ?? 0);
$appointment_date = trim($_POST['appointment_date'] ?? date('Y-m-d'));
$appointment_time = trim($_POST['appointment_time'] ?? '09:00');
$status           = $_POST['status'] ?? 'pending';
$reason           = trim($_POST['reason'] ?? '');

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
    if ($appointment_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointment_date)) {
        $errors[] = 'Please enter a valid date.';
    }
    if ($appointment_time === '') {
        $errors[] = 'Please enter a valid time.';
    }
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'pending';
    }

    if (!$errors) {
        // 1) Hubi jadwalka dhakhtarka (1=Mon .. 7=Sun)
        $dayOfWeek = (int)(new DateTime($appointment_date))->format('N');
        $timeNormalized = strlen($appointment_time) === 5 ? $appointment_time . ':00' : $appointment_time;

        $schedStmt = $pdo->prepare("
            SELECT start_time, end_time
            FROM doctor_schedules
            WHERE doctor_id = :doctor_id AND day_of_week = :day_of_week
            LIMIT 1
        ");
        $schedStmt->execute([
            ':doctor_id'   => $doctor_id,
            ':day_of_week' => $dayOfWeek,
        ]);
        $schedule = $schedStmt->fetch();

        if (!$schedule) {
            $errors[] = 'Selected doctor has no schedule on this day of the week.';
        } elseif ($timeNormalized < $schedule['start_time'] || $timeNormalized >= $schedule['end_time']) {
            $errors[] = 'Selected time is outside the doctor schedule (' . substr($schedule['start_time'], 0, 5) . ' - ' . substr($schedule['end_time'], 0, 5) . ').';
        }

        // 2) Hubi inaysan jirin ballan kale oo isku wakhti ah
        if (!$errors) {
            $conflictStmt = $pdo->prepare("
                SELECT id FROM appointments
                WHERE doctor_id = :doctor_id
                  AND appointment_date = :appointment_date
                  AND appointment_time = :appointment_time
                  AND status != 'cancelled'
                LIMIT 1
            ");
            $conflictStmt->execute([
                ':doctor_id'        => $doctor_id,
                ':appointment_date' => $appointment_date,
                ':appointment_time' => $timeNormalized,
            ]);
            if ($conflictStmt->fetch()) {
                $errors[] = 'This doctor already has an active appointment at that date and time.';
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, reason)
            VALUES (:patient_id, :doctor_id, :appointment_date, :appointment_time, :status, :reason)
        ");
        $stmt->execute([
            ':patient_id'       => $patient_id,
            ':doctor_id'        => $doctor_id,
            ':appointment_date' => $appointment_date,
            ':appointment_time' => $timeNormalized,
            ':status'           => $status,
            ':reason'           => $reason !== '' ? $reason : null,
        ]);

        $_SESSION['flash'] = 'Appointment booked successfully.';
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Book Appointment</h2>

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
            <label class="form-label">Patient</label>
            <select name="patient_id" class="form-select" required>
                <option value="">-- Select Patient --</option>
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
                <option value="">-- Select Doctor --</option>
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

        <button type="submit" class="btn btn-primary">Save Appointment</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>