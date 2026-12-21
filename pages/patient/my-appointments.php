<?php
// pages/patient/my-appointments.php — PART B · TASK 2 (your task)
// READ: the patient's own appointments.
//
// What this page must do:
//   1. Upcoming and past appointments of THIS patient only, with doctor, date, time and status.
//   2. A Cancel button (POST form to cancel.php) on upcoming booked appointments.
//
// Example to follow: pages/admin/departments/index.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My appointments</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 2</span>
    <p>This page is waiting for you. Open <code>pages/patient/my-appointments.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
