<?php
// pages/patient/book.php — PART B · TASK 2 (your task)
// CREATE: the patient books a free time.
//
// What this page must do:
//   1. Part 1 (GET form): choose a department, a doctor and a date, then "Show free times".
//   2. Part 2 (POST form): the free times as radio buttons, and the reason.
//   3. Check BR-1 (doctor works that day, time inside his hours) and BR-3 (future, at most 30 days).
//   4. INSERT INTO appointments. MySQL refuses a taken time (BR-2).
//   5. The patient id: SELECT id FROM patients WHERE user_id = ?
//
// Example to follow: pages/admin/doctors/create.php and the hint in the task sheet
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Write your PHP logic here (read input, validate, query the database).


$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Book an appointment</h1>
</div>
<div class="card todo-card">
    <span class="todo-tag">Part B · Task 2</span>
    <p>This page is waiting for you. Open <code>pages/patient/book.php</code> in VS Code and build it.</p>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
