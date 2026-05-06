<?php
/**
 * User Logout
 */
session_start();
session_destroy();
header('Location: /student_budget/auth/login.php');
exit;
