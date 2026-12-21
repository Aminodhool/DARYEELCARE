<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday',
];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ?");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    header('Location: index.php');
    exit;
}

$doctors = $pdo->query("
    SELECT d.id, u.full_name AS name
    FROM doctors d
    INNER JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name ASC
")->fetchAll();

$errors = [];
$doctor_id    = (int)($_POST['doctor_id'] ?? $schedule['doctor_id']);
$day_of_week  = (int)($_POST['day_of_week'] ?? $schedule['day_of_week']);
$start_time   = trim($_POST['start_time'] ?? substr($schedule['start_time'], 0, 5));
$end_time     = trim($_POST['end_time'] ?? substr($schedule['end_time'], 0, 5));
$slot_minutes = (int)($_POST['slot_minutes'] ?? $schedule['slot_minutes']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    if ($doctor_id <= 0) {
        $errors[] = 'Please select a doctor.';
    }
    if (!isset($days[$day_of_week])) {
        $errors[] = 'Invalid day of week.';
    }
    if ($start_time === '' || $end_time === '' || $start_time >= $end_time) {
        $errors[] = 'End time must be later than start time.';
    }
    if ($slot_minutes < 5 || $slot_minutes > 240) {
        $errors[] = 'Slot minutes must be between 5 and 240.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                UPDATE doctor_schedules
                SET doctor_id = :doctor_id,
                    day_of_week = :day_of_week,
                    start_time = :start_time,
                    end_time = :end_time,
                    slot_minutes = :slot_minutes
                WHERE id = :id
            ");
            $stmt->execute([
                ':doctor_id'    => $doctor_id,
                ':day_of_week'  => $day_of_week,
                ':start_time'   => $start_time,
                ':end_time'     => $end_time,
                ':slot_minutes' => $slot_minutes,
                ':id'           => $id,
            ]);

            $_SESSION['flash'] = 'Schedule updated successfully.';
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'This doctor already has a schedule for that day.';
            } else {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <h2>Edit Doctor Schedule</h2>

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
            <label class="form-label">Doctor</label>
            <select name="doctor_id" class="form-select" required>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?= (int)$doc['id'] ?>" <?= $doctor_id === (int)$doc['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($doc['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Day of Week</label>
            <select name="day_of_week" class="form-select" required>
                <?php foreach ($days as $num => $label): ?>
                    <option value="<?= $num ?>" <?= $day_of_week === $num ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Start Time</label>
            <input type="time" name="start_time" class="form-control" value="<?= htmlspecialchars($start_time) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">End Time</label>
            <input type="time" name="end_time" class="form-control" value="<?= htmlspecialchars($end_time) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Slot Minutes</label>
            <input type="number" name="slot_minutes" class="form-control" value="<?= (int)$slot_minutes ?>" min="5" max="240" required>
        </div>

        <button type="submit" class="btn btn-primary">Update</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>