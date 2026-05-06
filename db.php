<?php
/**
 * Database Connection Configuration
 * Uses PDO for secure database operations
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'student_budget');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP has no password

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Please ensure MySQL is running and the database exists.");
}
