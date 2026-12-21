<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$appointments = $pdo->query("
    SELECT a.id,
           a.appointment_date,
           a.appointment_time,
           up.full_name AS patient_name,
           ud.full_name AS doctor_name
    FROM appointments a
    INNER JOIN patients p ON p.id = a.patient_id
    INNER JOIN users up ON up.id = p.user_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users ud ON ud.id = d.user_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
")->fetchAll();

$errors = [];

$appointment_id = (int)($_POST['appointment_id'] ?? 0);
$diagnosis      = trim($_POST['diagnosis'] ?? '');
$prescription   = trim($_POST['prescription'] ?? '');
$notes          = trim($_POST['notes'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($appointment_id <= 0) {
        $errors[] = 'Please select an appointment.';
    }
    if ($diagnosis === '') {
        $errors[] = 'Diagnosis is required.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO visits (appointment_id, diagnosis, prescription, notes)
                VALUES (:appointment_id, :diagnosis, :prescription, :notes)
            ");
            $stmt->execute([
                ':appointment_id' => $appointment_id,
                ':diagnosis'      => $diagnosis,
                ':prescription'   => $prescription !== '' ? $prescription : null,
                ':notes'          => $notes !== '' ? $notes : null,
            ]);

            $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")
                ->execute([$appointment_id]);

            $pdo->commit();
            $_SESSION['flash'] = 'Visit recorded successfully.';
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to save visit. Check if this appointment already has a visit.';
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Record Visit</h2>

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
            <label class="form-label">Appointment</label>
            <select name="appointment_id" class="form-select" required>
                <option value="">-- Select Appointment --</option>
                <?php foreach ($appointments as $appt): ?>
                    <option value="<?= (int)$appt['id'] ?>" <?= $appointment_id === (int)$appt['id'] ? 'selected' : '' ?>>
                        #<?= (int)$appt['id'] ?> — <?= htmlspecialchars($appt['patient_name']) ?> with <?= htmlspecialchars($appt['doctor_name']) ?> (<?= htmlspecialchars($appt['appointment_date'] . ' ' . substr((string)$appt['appointment_time'], 0, 5)) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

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

        <button type="submit" class="btn btn-primary">Save Visit</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>