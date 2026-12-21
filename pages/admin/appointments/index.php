<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];

$sql = "
    SELECT a.id,
           a.patient_id,
           a.doctor_id,
           a.appointment_date,
           a.appointment_time,
           a.status,
           a.reason,
           up.full_name AS patient_name,
           ud.full_name AS doctor_name,
           d.specialization
    FROM appointments a
    LEFT JOIN patients p ON p.id = a.patient_id
    LEFT JOIN users up ON up.id = p.user_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users ud ON ud.id = d.user_id
";

$params = [];
if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " WHERE a.status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Appointments</h2>
        <a href="create.php" class="btn btn-primary">Book Appointment</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                        <?= ucfirst($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($statusFilter !== ''): ?>
            <div class="col-auto">
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        <?php endif; ?>
    </form>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>#</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Specialization</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Reason</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$appointments): ?>
                <tr>
                    <td colspan="9" class="text-center">No appointments found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($appointments as $row): ?>
                    <?php
                    $badge = match ($row['status'] ?? '') {
                        'confirmed' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default     => 'warning',
                    };
                    ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['patient_name'] ?? ('Patient #' . (int)$row['patient_id'])) ?></td>
                        <td><?= htmlspecialchars($row['doctor_name'] ?? ('Doctor #' . (int)$row['doctor_id'])) ?></td>
                        <td><?= htmlspecialchars($row['specialization'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                        <td><?= htmlspecialchars(substr((string)$row['appointment_time'], 0, 5)) ?></td>
                        <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst((string)$row['status'])) ?></span></td>
                        <td><?= htmlspecialchars($row['reason'] ?? '-') ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this appointment?');">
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