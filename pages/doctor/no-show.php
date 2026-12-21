<?php
// pages/doctor/no-show.php — PART B · TASK 3 (your task)
// UPDATE: mark an appointment as no_show.
//
// What this file must do:
//   1. Only an appointment of THIS doctor that is still booked.
//   2. UPDATE appointments SET status = 'no_show' WHERE id = ?
//   3. flash() a message and go back to Today.
//
// Example to follow: pages/admin/departments/toggle.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/doctor/today.php');
}
check_csrf();

// Write your code here.


redirect('/pages/doctor/today.php');
