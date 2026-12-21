<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT v.id,
           v.appointment_id,
           v.diagnosis,
           v.prescription,
           v.notes,
           v.created_at,
           up.full_name AS patient_name,
           ud.full_name AS doctor_name,
           a.appointment_date,
           a.appointment_time
    FROM visits v
    LEFT JOIN appointments a ON a.id = v.appointment_id
    LEFT JOIN patients p ON p.id = a.patient_id
    LEFT JOIN users up ON up.id = p.user_id
    LEFT JOIN doctors d ON d.id = a.doctor_id
    LEFT JOIN users ud ON ud.id = d.user_id
";

$params = [];
if ($search !== '') {
    $sql .= " WHERE up.full_name LIKE :q1
               OR ud.full_name LIKE :q2
               OR v.diagnosis LIKE :q3
               OR v.prescription LIKE :q4
               OR v.notes LIKE :q5";
    $like = '%' . $search . '%';
    $params = [
        ':q1' => $like,
        ':q2' => $like,
        ':q3' => $like,
        ':q4' => $like,
        ':q5' => $like,
    ];
}

$sql .= " ORDER BY v.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$visits = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Visits</h2>
        <a href="create.php" class="btn btn-primary">Record Visit</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Search patient, doctor, diagnosis..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary">Search</button>
        </div>
        <?php if ($search !== ''): ?>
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
                <th>Appointment</th>
                <th>Diagnosis</th>
                <th>Prescription</th>
                <th>Notes</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$visits): ?>
                <tr>
                    <td colspan="9" class="text-center">No visits recorded yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($visits as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['patient_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['doctor_name'] ?? '-') ?></td>
                        <td>
                            <?php if (!empty($row['appointment_date'])): ?>
                                #<?= (int)$row['appointment_id'] ?> (<?= htmlspecialchars($row['appointment_date'] . ' ' . substr((string)$row['appointment_time'], 0, 5)) ?>)
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['diagnosis'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['prescription'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['notes'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['created_at'] ?? '-') ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this visit record?');">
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