<?php
// pages/admin/dashboard.php - only a logged-in admin can open
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin'); // authorisation: check the role

$user = current_user();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic operations below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i><?= date('D, M j, Y') ?></span>
</section>

<div class="section section-head">
    <h2>Manage the clinic</h2>
</div>

<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b><span>Add and edit clinic sections</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-user"></i></span>
        <b>Doctors</b><span>Manage doctor profiles</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b><span>Manage working hours</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/patients/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Patients</b><span>View registered patients</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/appointments/index.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b>Appointments</b><span>Track and update bookings</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/visits/index.php">
        <span class="icon-box"><i class="icon ic-clipboard"></i></span>
        <b>Visits</b><span>View and manage patient visits</span>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/lab_results/index.php">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b>Lab Results</b><span>Manage lab tests and attachments</span>
    </a>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>