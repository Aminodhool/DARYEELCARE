<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT lr.id,
           lr.visit_id,
           lr.test_name,
           lr.result,
           lr.file_path,
           lr.created_at,
           v.diagnosis,
           up.full_name AS patient_name,
           ud.full_name AS doctor_name
    FROM lab_results lr
    LEFT JOIN visits v ON v.id = lr.visit_id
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
               OR lr.test_name LIKE :q3
               OR lr.result LIKE :q4
               OR v.diagnosis LIKE :q5";
    $like = '%' . $search . '%';
    $params = [
        ':q1' => $like,
        ':q2' => $like,
        ':q3' => $like,
        ':q4' => $like,
        ':q5' => $like,
    ];
}

$sql .= " ORDER BY lr.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Lab Results</h2>
        <a href="create.php" class="btn btn-primary">Add Lab Result</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Search patient, test, result..." value="<?= htmlspecialchars($search) ?>">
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
                <th>Visit</th>
                <th>Test Name</th>
                <th>Result</th>
                <th>File</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$results): ?>
                <tr>
                    <td colspan="9" class="text-center">No lab results found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($results as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['patient_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['doctor_name'] ?? '-') ?></td>
                        <td>#<?= (int)$row['visit_id'] ?><?= !empty($row['diagnosis']) ? ' — ' . htmlspecialchars($row['diagnosis']) : '' ?></td>
                        <td><?= htmlspecialchars($row['test_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['result'] ?? '-') ?></td>
                        <td>
                            <?php if (!empty($row['file_path'])): ?>
                                <a href="/daryeelcare/<?= htmlspecialchars(ltrim($row['file_path'], '/')) ?>" target="_blank">View File</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['created_at'] ?? '-') ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this lab result?');">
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