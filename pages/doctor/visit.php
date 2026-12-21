<?php
// pages/doctor/visit.php — PART B · TASK 3 (your task)
// CREATE: record the visit of one appointment (visit.php?appointment=...).
//
// What this page must do:
//   1. Only for a booked appointment of THIS doctor, and only once (BR-5).
//   2. A form: diagnosis, prescription, notes.
//   3. In ONE transaction: INSERT INTO visits, and UPDATE the appointment to completed.
//
// Example to follow: pages/admin/doctors/create.php (transaction)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'Record a visit';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Record a visit</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 3</span>
    <p>This page is waiting for you. Open <code>pages/doctor/visit.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
