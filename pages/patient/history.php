<?php
// pages/patient/history.php — PART B · TASK 2 (your task)
// READ: the patient's past visits.
//
// What this page must do:
//   1. The visits of THIS patient: date, doctor, diagnosis and prescription (JOIN visits, appointments, doctors, users).
//   2. Task 5: also show the lab results of each visit, with a link to the file.
//
// Example to follow: pages/admin/doctors/index.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My history</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 2</span>
    <p>This page is waiting for you. Open <code>pages/patient/history.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
