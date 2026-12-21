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

$stmt = $pdo->query("
    SELECT s.id, s.doctor_id, s.day_of_week, s.start_time, s.end_time, s.slot_minutes,
           u.full_name AS doctor_name
    FROM doctor_schedules s
    INNER JOIN doctors d ON d.id = s.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name ASC, s.day_of_week ASC
");
$schedules = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Doctor Schedules</h2>
        <a href="create.php" class="btn btn-primary">Add Schedule</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>#</th>
                <th>Doctor</th>
                <th>Day</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Slot (mins)</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$schedules): ?>
                <tr>
                    <td colspan="7" class="text-center">No schedules found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($schedules as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['doctor_name'] ?? ('Doctor #' . (int)$row['doctor_id'])) ?></td>
                        <td><?= htmlspecialchars($days[(int)$row['day_of_week']] ?? (string)$row['day_of_week']) ?></td>
                        <td><?= htmlspecialchars($row['start_time']) ?></td>
                        <td><?= htmlspecialchars($row['end_time']) ?></td>
                        <td><?= (int)$row['slot_minutes'] ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this schedule?');">
                                <?php if (function_exists('csrf_field')): ?>
                                    <?= csrf_field() ?>
                                <?php endif; ?>
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>