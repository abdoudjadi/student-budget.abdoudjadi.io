<?php
/**
 * Dashboard - Main Page
 */
require_once 'includes/auth_check.php';
require_once 'config/db.php';
require_once 'includes/functions.php';

$page_title = 'Dashboard';

// Get current month stats
$current_month = date('Y-m');

// Total expenses this month
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM expenses 
    WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?
");
$stmt->execute([$current_user_id, $current_month]);
$monthly_expenses = $stmt->fetch()['total'];

// Total income this month
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM income 
    WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?
");
$stmt->execute([$current_user_id, $current_month]);
$monthly_income = $stmt->fetch()['total'];

// Total all-time stats
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = ?");
$stmt->execute([$current_user_id]);
$total_expenses = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE user_id = ?");
$stmt->execute([$current_user_id]);
$total_income = $stmt->fetch()['total'];

$balance = $total_income - $total_expenses;
$monthly_balance = $monthly_income - $monthly_expenses;

// ===============================
// Economic Insights and Alerts
// ===============================

$insights = [];

// Convert values to float
$monthly_income = (float) $monthly_income;
$monthly_expenses = (float) $monthly_expenses;
$total_income = (float) $total_income;
$total_expenses = (float) $total_expenses;
$balance = (float) $balance;
$monthly_balance = (float) $monthly_balance;

// Savings rate
$savings_rate = 0;

if ($monthly_income > 0) {
    $savings_rate = round(($monthly_balance / $monthly_income) * 100, 1);
}

// Spending rate
$spending_rate = 0;

if ($monthly_income > 0) {
    $spending_rate = round(($monthly_expenses / $monthly_income) * 100, 1);
}

// 1. No income alert
if ($monthly_income <= 0 && $monthly_expenses > 0) {
    $insights[] = [
        'type' => 'warning',
        'icon' => '⚠️',
        'title' => 'No income recorded this month',
        'message' => 'You have expenses this month but no income recorded. Add income to calculate your real monthly balance.'
    ];
}

// 2. Overspending alert
if ($monthly_income > 0 && $monthly_expenses > $monthly_income) {
    $overspent = $monthly_expenses - $monthly_income;

    $insights[] = [
        'type' => 'danger',
        'icon' => '🚨',
        'title' => 'Overspending detected',
        'message' => 'Your expenses are higher than your income by ' . formatMoney($overspent) . ' this month.'
    ];
}

// 3. High spending warning
if ($monthly_income > 0 && $spending_rate >= 80 && $monthly_expenses <= $monthly_income) {
    $insights[] = [
        'type' => 'warning',
        'icon' => '📌',
        'title' => 'High spending level',
        'message' => 'You have already used ' . $spending_rate . '% of your monthly income.'
    ];
}

// 4. Positive savings insight
if ($monthly_income > 0 && $savings_rate >= 20) {
    $insights[] = [
        'type' => 'success',
        'icon' => '✅',
        'title' => 'Healthy saving rate',
        'message' => 'You are saving around ' . $savings_rate . '% of your income this month. Good financial discipline.'
    ];
}

// 5. Low savings insight
if ($monthly_income > 0 && $savings_rate > 0 && $savings_rate < 10) {
    $insights[] = [
        'type' => 'warning',
        'icon' => '💡',
        'title' => 'Low saving rate',
        'message' => 'Your current saving rate is only ' . $savings_rate . '%. Try reducing flexible expenses like entertainment or transport.'
    ];
}

// 6. Negative balance alert
if ($balance < 0) {
    $insights[] = [
        'type' => 'danger',
        'icon' => '📉',
        'title' => 'Negative total balance',
        'message' => 'Your total expenses are greater than your total income. Your current balance is ' . formatMoney($balance) . '.'
    ];
}

// 7. Highest spending category this month
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) AS total
    FROM expenses
    WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?
    GROUP BY category
    ORDER BY total DESC
    LIMIT 1
");
$stmt->execute([$current_user_id, $current_month]);
$top_category = $stmt->fetch();

if ($top_category && $monthly_expenses > 0) {
    $category_percentage = round(($top_category['total'] / $monthly_expenses) * 100, 1);

    $insights[] = [
        'type' => 'info',
        'icon' => '🥇',
        'title' => 'Top spending category',
        'message' => $top_category['category'] . ' is your biggest category this month, making up ' . $category_percentage . '% of your spending.'
    ];
}

if ($top_category) {
    $recommendations = [
        'Food' => 'Try planning meals weekly or cooking at home more often to reduce food costs.',
        'Transport' => 'Consider student discounts, walking, biking, or monthly transport passes.',
        'Rent' => 'Rent is usually fixed, but you can reduce utility usage or shared housing costs.',
        'Study' => 'Look for second-hand books, online materials, or library resources.',
        'Entertainment' => 'Set a weekly entertainment limit to avoid small purchases building up.',
        'Other' => 'Review your miscellaneous expenses and separate them into clearer categories.'
    ];

    $cat = $top_category['category'];

    if (isset($recommendations[$cat])) {
        $insights[] = [
            'type' => 'info',
            'icon' => '💬',
            'title' => 'Recommendation for ' . $cat,
            'message' => $recommendations[$cat]
        ];
    }
}


// 8. Daily average spending this month
$days_passed = (int) date('j');
$daily_average = 0;

if ($days_passed > 0 && $monthly_expenses > 0) {
    $daily_average = $monthly_expenses / $days_passed;

    $insights[] = [
        'type' => 'info',
        'icon' => '📆',
        'title' => 'Daily spending average',
        'message' => 'You are spending about ' . formatMoney($daily_average) . ' per day this month.'
    ];
}

// 9. Projected month-end spending
$days_in_month = (int) date('t');
$projected_monthly_spending = $daily_average * $days_in_month;

if ($monthly_expenses > 0 && $daily_average > 0) {
    $insights[] = [
        'type' => 'info',
        'icon' => '🔮',
        'title' => 'Projected month-end spending',
        'message' => 'At your current pace, you may spend about ' . formatMoney($projected_monthly_spending) . ' by the end of this month.'
    ];
}

// 10. Budget safety check
if ($monthly_income > 0 && $projected_monthly_spending > $monthly_income) {
    $projected_gap = $projected_monthly_spending - $monthly_income;

    $insights[] = [
        'type' => 'danger',
        'icon' => '⛔',
        'title' => 'Projected budget risk',
        'message' => 'Based on your daily average, you may exceed your monthly income by around ' . formatMoney($projected_gap) . '.'
    ];
}

// 11. No activity insight
if ($monthly_income <= 0 && $monthly_expenses <= 0) {
    $insights[] = [
        'type' => 'info',
        'icon' => '📝',
        'title' => 'No financial activity yet',
        'message' => 'Add your income and expenses to unlock personalized budget insights.'
    ];
}

// ===============================
// Financial Health Score
// ===============================

$financial_score = 100;

if ($monthly_income <= 0 && $monthly_expenses > 0) {
    $financial_score -= 35;
}

if ($monthly_income > 0 && $monthly_expenses > $monthly_income) {
    $financial_score -= 40;
}

if ($spending_rate >= 90) {
    $financial_score -= 25;
} elseif ($spending_rate >= 80) {
    $financial_score -= 15;
} elseif ($spending_rate >= 60) {
    $financial_score -= 5;
}

if ($monthly_income > 0 && $savings_rate >= 20) {
    $financial_score += 10;
} elseif ($monthly_income > 0 && $savings_rate < 5) {
    $financial_score -= 10;
}

if ($balance < 0) {
    $financial_score -= 20;
}

$financial_score = max(0, min(100, $financial_score));

if ($financial_score >= 80) {
    $score_type = 'success';
    $score_message = 'Your financial health looks strong. You are keeping expenses under control.';
} elseif ($financial_score >= 50) {
    $score_type = 'warning';
    $score_message = 'Your financial health is moderate. Watch your spending and try to improve your savings rate.';
} else {
    $score_type = 'danger';
    $score_message = 'Your financial health needs attention. Your budget may be under pressure.';
}


// ===============================
// Safe Daily Spending Limit
// ===============================

$remaining_days = (int) date('t') - (int) date('j') + 1;

if ($monthly_income > 0 && $remaining_days > 0) {
    $remaining_money_this_month = $monthly_income - $monthly_expenses;
    $safe_daily_limit = $remaining_money_this_month / $remaining_days;

    if ($safe_daily_limit > 0) {
        $insights[] = [
            'type' => 'info',
            'icon' => '🎯',
            'title' => 'Safe daily spending limit',
            'message' => 'To stay within this month’s income, you can spend about ' . formatMoney($safe_daily_limit) . ' per day for the rest of the month.'
        ];
    } else {
        $insights[] = [
            'type' => 'danger',
            'icon' => '🎯',
            'title' => 'No safe daily spending left',
            'message' => 'You have already used more than your monthly income. Try to pause non-essential spending.'
        ];
    }
}


// ===============================
// Category Budget Alerts
// ===============================

$category_budgets = [
    'Food' => 800,
    'Transport' => 300,
    'Rent' => 1500,
    'Study' => 400,
    'Entertainment' => 300,
    'Other' => 500
];

$stmt = $pdo->prepare("
    SELECT category, SUM(amount) AS total
    FROM expenses
    WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?
    GROUP BY category
");
$stmt->execute([$current_user_id, $current_month]);
$category_monthly_totals = $stmt->fetchAll();

foreach ($category_monthly_totals as $cat_total) {
    $cat = $cat_total['category'];
    $spent = (float) $cat_total['total'];

    if (isset($category_budgets[$cat])) {
        $limit = $category_budgets[$cat];
        $used_percentage = round(($spent / $limit) * 100, 1);

        if ($used_percentage >= 100) {
            $insights[] = [
                'type' => 'danger',
                'icon' => '🔥',
                'title' => $cat . ' budget exceeded',
                'message' => 'You spent ' . formatMoney($spent) . ' out of your ' . formatMoney($limit) . ' monthly ' . $cat . ' budget.'
            ];
        } elseif ($used_percentage >= 80) {
            $insights[] = [
                'type' => 'warning',
                'icon' => '⚠️',
                'title' => $cat . ' budget almost used',
                'message' => 'You have used ' . $used_percentage . '% of your monthly ' . $cat . ' budget.'
            ];
        }
    }
}


// Recent expenses
$stmt = $pdo->prepare("
    SELECT * FROM expenses 
    WHERE user_id = ? 
    ORDER BY date DESC, created_at DESC 
    LIMIT 5
");
$stmt->execute([$current_user_id]);
$recent_expenses = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="dashboard">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p class="subtitle">Welcome back, <?= escape($current_username) ?>! Here's your financial overview.</p>
    </div>

    <!-- Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card stat-income">
            <div class="stat-icon">💵</div>
            <div class="stat-content">
                <span class="stat-label">Total Income</span>
                <span class="stat-value"><?= formatMoney($total_income) ?></span>
            </div>
        </div>

        <div class="stat-card stat-expense">
            <div class="stat-icon">💸</div>
            <div class="stat-content">
                <span class="stat-label">Total Expenses</span>
                <span class="stat-value"><?= formatMoney($total_expenses) ?></span>
            </div>
        </div>

        <div class="stat-card <?= $balance >= 0 ? 'stat-positive' : 'stat-negative' ?>">
            <div class="stat-icon"><?= $balance >= 0 ? '📈' : '📉' ?></div>
            <div class="stat-content">
                <span class="stat-label">Balance</span>
                <span class="stat-value"><?= formatMoney($balance) ?></span>
            </div>
        </div>

        <div class="stat-card stat-month">
            <div class="stat-icon">📅</div>
            <div class="stat-content">
                <span class="stat-label">This Month</span>
                <span class="stat-value"><?= formatMoney($monthly_expenses) ?></span>
            </div>
        </div>

        <div class="stat-card stat-positive">
            <div class="stat-icon">🏦</div>
            <div class="stat-content">
                <span class="stat-label">Savings Rate</span>
                <span class="stat-value"><?= $monthly_income > 0 ? $savings_rate . '%' : '0%' ?></span>
            </div>
        </div>

        <div class="stat-card stat-expense">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
                <span class="stat-label">Spending Rate</span>
                <span class="stat-value"><?= $monthly_income > 0 ? $spending_rate . '%' : '0%' ?></span>
            </div>
        </div>

        <div
            class="stat-card <?= $financial_score >= 80 ? 'stat-positive' : ($financial_score >= 50 ? 'stat-month' : 'stat-negative') ?>">
            <div class="stat-icon">🧠</div>
            <div class="stat-content">
                <span class="stat-label">Financial Score</span>
                <span class="stat-value"><?= $financial_score ?>/100</span>
            </div>
        </div>


    </div>

    <!-- Economic Insights and Alerts -->
    <div class="insights-section">
        <div class="insights-header">
            <div>
                <h3>Economic Insights & Alerts</h3>
                <p>Personalized analysis based on your income and expenses this month.</p>
            </div>
        </div>

        <div class="financial-score-card">
            <div class="financial-score-header">
                <div>
                    <h4>Financial Health Score</h4>
                    <p><?= escape($score_message) ?></p>
                </div>

                <strong class="score-number score-text-<?= escape($score_type) ?>">
                    <?= $financial_score ?>/100
                </strong>
            </div>

            <div class="score-bar">
                <div class="score-fill score-<?= escape($score_type) ?>" style="width: <?= $financial_score ?>%;"></div>
            </div>
        </div>

        <div class="insights-grid">
            <?php foreach ($insights as $insight): ?>
                <div class="insight-card insight-<?= escape($insight['type']) ?>">
                    <div class="insight-icon">
                        <?= $insight['icon'] ?>
                    </div>

                    <div class="insight-content">
                        <h4><?= escape($insight['title']) ?></h4>
                        <p><?= escape($insight['message']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>




    <!-- Charts Section -->
    <div class="charts-grid">
        <!-- Category Distribution Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>Spending by Category</h3>
                <select id="chartPeriod" class="chart-period-select">
                    <option value="month">This Month</option>
                    <option value="all">All Time</option>
                </select>
            </div>
            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
            <div id="chartLegend" class="chart-legend"></div>
        </div>

        <!-- Monthly Trend Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>Monthly Spending Trend</h3>
            </div>
            <div class="chart-container chart-container-bar">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="recent-section">
        <div class="section-header">
            <h3>Recent Expenses</h3>
            <a href="includes/expenses.php" class="btn btn-sm btn-outline">View All</a>
        </div>

        <?php if (empty($recent_expenses)): ?>
            <div class="empty-state">
                <p>No expenses recorded yet.</p>
                <a href="expenses/add.php" class="btn btn-primary">Add Your First Expense</a>
            </div>
        <?php else: ?>
            <div class="transactions-list">
                <?php foreach ($recent_expenses as $expense): ?>
                    <div class="transaction-item">
                        <div class="transaction-category" style="background: <?= getCategoryColor($expense['category']) ?>">
                            <?= substr($expense['category'], 0, 1) ?>
                        </div>
                        <div class="transaction-details">
                            <span class="transaction-title"><?= escape($expense['title']) ?></span>
                            <span class="transaction-meta"><?= escape($expense['category']) ?> •
                                <?= date('M j, Y', strtotime($expense['date'])) ?></span>
                        </div>
                        <div class="transaction-amount">
                            -<?= formatMoney($expense['amount']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Add Button -->
<a href="expenses/add.php" class="fab" title="Add Expense">+</a>

<script>
    // Pass user ID to JavaScript for API calls
    const userId = <?= $current_user_id ?>;
</script>

<?php require_once 'includes/footer.php'; ?>