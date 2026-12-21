<?php
// pages/doctor/history.php — PART B · TASK 3 (your task)
// READ: the past visits of one patient (history.php?patient=...).
//
// What this page must do:
//   1. Only for a patient who has an appointment with THIS doctor.
//   2. Show date, diagnosis and prescription of each visit.
//
// Example to follow: pages/admin/doctors/index.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Patient history</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 3</span>
    <p>This page is waiting for you. Open <code>pages/doctor/history.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
