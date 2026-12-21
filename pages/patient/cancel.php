<?php
// pages/patient/cancel.php — PART B · TASK 2 (your task)
// UPDATE: cancel one upcoming appointment with a reason.
//
// What this file must do:
//   1. Check that the appointment belongs to this patient and is still in the future (BR-4).
//   2. UPDATE appointments SET status = 'cancelled', cancel_reason = ?, slot_active = NULL (BR-6).
//   3. flash() a message and go back to My appointments.
//
// Example to follow: pages/admin/departments/toggle.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}
check_csrf();

// Write your code here.


redirect('/pages/patient/my-appointments.php');
