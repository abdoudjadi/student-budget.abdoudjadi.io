<?php
/**
 * Export Expenses to CSV
 */
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

// Build same query as expenses.php
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT title, amount, category, date FROM expenses WHERE user_id = ?";
$params = [$current_user_id];

if ($category_filter && in_array($category_filter, getCategories())) {
    $sql .= " AND category = ?";
    $params[] = $category_filter;
}

if ($date_from) {
    $sql .= " AND date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $sql .= " AND date <= ?";
    $params[] = $date_to;
}

if ($search) {
    $sql .= " AND title LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Set headers for CSV download
$filename = 'expenses_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Output CSV
$output = fopen('php://output', 'w');
fputcsv($output, ['Title', 'Amount', 'Category', 'Date']);

foreach ($expenses as $expense) {
    fputcsv($output, [
        $expense['title'],
        $expense['amount'],
        $expense['category'],
        $expense['date']
    ]);
}

fclose($output);
exit;
