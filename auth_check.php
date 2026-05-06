<?php
/**
 * Authentication Check
 * Include this at the top of protected pages
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /student_budget/auth/login.php');
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];
