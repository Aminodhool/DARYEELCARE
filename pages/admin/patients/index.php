<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_role('admin');

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT p.id,
           p.user_id,
           p.gender,
           p.date_of_birth,
           p.address,
           u.full_name,
           u.phone,
           u.email
    FROM patients p
    INNER JOIN users u ON u.id = p.user_id
";

$params = [];
if ($search !== '') {
    $sql .= " WHERE u.full_name LIKE :q1
               OR u.phone LIKE :q2
               OR u.email LIKE :q3
               OR p.address LIKE :q4";
    $like = '%' . $search . '%';
    $params = [
        ':q1' => $like,
        ':q2' => $like,
        ':q3' => $like,
        ':q4' => $like,
    ];
}

$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Patients</h2>
        <a href="create.php" class="btn btn-primary">Add Patient</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Search name, phone, email..." value="<?= htmlspecialchars($search) ?>">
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
                <th>Full Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Gender</th>
                <th>Date of Birth</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$patients): ?>
                <tr>
                    <td colspan="8" class="text-center">No patients found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($patients as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['phone'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                        <td><?= htmlspecialchars(ucfirst((string)($row['gender'] ?? '-'))) ?></td>
                        <td><?= htmlspecialchars($row['date_of_birth'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['address'] ?? '-') ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this patient?');">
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