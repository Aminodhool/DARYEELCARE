<?php
// pages/doctor/today.php — PART B · TASK 3 (your task)
// READ: today's appointments of this doctor.
//
// What this page must do:
//   1. The doctor id: SELECT id FROM doctors WHERE user_id = ?
//   2. Today's appointments of THIS doctor only, sorted by time, with the patient's name and reason.
//   3. Links: Record visit (visit.php?appointment=...), History (history.php?patient=...), and a No-show button.
//
// Example to follow: pages/admin/doctors/index.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'Today\'s appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today's appointments</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 3</span>
    <p>This page is waiting for you. Open <code>pages/doctor/today.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
