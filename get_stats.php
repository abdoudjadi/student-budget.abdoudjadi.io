<?php
/**
 * Get Statistics for Charts (JSON API)
 */
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$period = $_GET['period'] ?? 'month';
$current_month = date('Y-m');

// Category distribution
$sql = "
    SELECT category, SUM(amount) as total 
    FROM expenses 
    WHERE user_id = ?
";
$params = [$current_user_id];

if ($period === 'month') {
    $sql .= " AND DATE_FORMAT(date, '%Y-%m') = ?";
    $params[] = $current_month;
}

$sql .= " GROUP BY category ORDER BY total DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$category_stats = $stmt->fetchAll();

// Monthly trend (last 6 months)
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(date, '%Y-%m') as month, SUM(amount) as total
    FROM expenses
    WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date, '%Y-%m')
    ORDER BY month ASC
");
$stmt->execute([$current_user_id]);
$monthly_trend = $stmt->fetchAll();

// Prepare chart data
$categories = [];
$amounts = [];
$colors = [];
$total = 0;

foreach ($category_stats as $stat) {
    $categories[] = $stat['category'];
    $amounts[] = (float)$stat['total'];
    $colors[] = getCategoryColor($stat['category']);
    $total += $stat['total'];
}

// Calculate percentages
$percentages = [];
foreach ($amounts as $amount) {
    $percentages[] = $total > 0 ? round(($amount / $total) * 100, 1) : 0;
}

// Prepare trend data
$trend_months = [];
$trend_amounts = [];

foreach ($monthly_trend as $trend) {
    $trend_months[] = date('M Y', strtotime($trend['month'] . '-01'));
    $trend_amounts[] = (float)$trend['total'];
}

echo json_encode([
    'categories' => [
        'labels' => $categories,
        'amounts' => $amounts,
        'percentages' => $percentages,
        'colors' => $colors,
        'total' => $total
    ],
    'trend' => [
        'labels' => $trend_months,
        'amounts' => $trend_amounts
    ]
]);
