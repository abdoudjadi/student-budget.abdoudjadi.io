<?php
/**
 * Income Management Page
 */
require_once 'auth_check.php';
require_once '../config/db.php';
require_once 'functions.php';

$page_title = 'Income';
$errors = [];

// Handle add income
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $amount = $_POST['amount'] ?? '';
        $date = $_POST['date'] ?? '';
        
        if (empty($title)) {
            $errors[] = 'Title is required.';
        }
        if (!is_numeric($amount) || $amount <= 0) {
            $errors[] = 'Please enter a valid amount.';
        }
        if (empty($date)) {
            $errors[] = 'Please enter a date.';
        }
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO income (user_id, title, amount, date) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$current_user_id, $title, $amount, $date])) {
                setFlash('success', 'Income added successfully!');
                header('Location: income.php');
                exit;
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM income WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $current_user_id]);
            setFlash('success', 'Income deleted.');
            header('Location: income.php');
            exit;
        }
    }
}

// Fetch income
$stmt = $pdo->prepare("SELECT * FROM income WHERE user_id = ? ORDER BY date DESC");
$stmt->execute([$current_user_id]);
$incomes = $stmt->fetchAll();

$total_income = array_sum(array_column($incomes, 'amount'));

require_once 'header.php';
?>

<div class="income-page">
    <div class="page-header">
        <div>
            <h1>Income</h1>
            <p class="subtitle">Track your earnings and financial inflows</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Add Income Form -->
    <div class="form-card">
        <h3>Add Income</h3>
        <form method="POST" class="inline-form">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label for="title">Source</label>
                <input type="text" id="title" name="title" placeholder="e.g., Part-time job" required>
            </div>
            
            <div class="form-group">
                <label for="amount">Amount (<?= CURRENCY_SYMBOL ?>)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Add Income</button>
        </form>
    </div>

    <!-- Income List -->
    <div class="results-summary">
        <span><?= count($incomes) ?> income record(s)</span>
        <span class="total-badge total-income">Total: <?= formatMoney($total_income) ?></span>
    </div>

    <?php if (empty($incomes)): ?>
        <div class="empty-state">
            <div class="empty-icon">💵</div>
            <p>No income recorded yet. Add your first income above!</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Source</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incomes as $income): ?>
                        <tr>
                            <td><?= date('M j, Y', strtotime($income['date'])) ?></td>
                            <td><?= escape($income['title']) ?></td>
                            <td class="amount-cell amount-positive">+<?= formatMoney($income['amount']) ?></td>
                            <td class="actions-cell">
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this income?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $income['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
