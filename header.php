<?php
$page_title = $page_title ?? 'Student Budget';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape($page_title) ?> | Student Budget</title>
    <link rel="stylesheet" href="/student_budget/assets/css/style.css">
    <script src="[cdn.jsdelivr.net](https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js)"></script>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>💰 Budget</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="/student_budget/index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="/student_budget/includes/expenses.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'expenses.php' ? 'active' : '' ?>">
                    <span class="nav-icon">💸</span> Expenses
                </a>
                <a href="/student_budget/includes/income.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'income.php' ? 'active' : '' ?>">
                    <span class="nav-icon">💵</span> Income
                </a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <span>👤 <?= escape($current_username) ?></span>
                </div>
                <a href="/student_budget/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <?php if ($flash = getFlash()): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= escape($flash['message']) ?>
                </div>
            <?php endif; ?>
