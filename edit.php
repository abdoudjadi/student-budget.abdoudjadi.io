<?php
/**
 * Edit Expense
 */
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$page_title = 'Edit Expense';
$errors = [];

// Get expense ID
$expense_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$expense_id) {
    header('Location: ../includes/expenses.php');
    exit;
}

// Fetch expense (ensure it belongs to current user)
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$expense_id, $current_user_id]);
$expense = $stmt->fetch();

if (!$expense) {
    setFlash('error', 'Expense not found.');
    header('Location: ../includes/expenses.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $amount = $_POST['amount'] ?? '';
    $category = $_POST['category'] ?? '';
    $date = $_POST['date'] ?? '';
    
    // Validation
    if (empty($title)) {
        $errors[] = 'Title is required.';
    } elseif (strlen($title) > 100) {
        $errors[] = 'Title must be 100 characters or less.';
    }
    
    if (!is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }
    
    if (!in_array($category, getCategories())) {
        $errors[] = 'Please select a valid category.';
    }
    
    if (empty($date) || !strtotime($date)) {
        $errors[] = 'Please enter a valid date.';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE expenses 
            SET title = ?, amount = ?, category = ?, date = ? 
            WHERE id = ? AND user_id = ?
        ");
        
        if ($stmt->execute([$title, $amount, $category, $date, $expense_id, $current_user_id])) {
            setFlash('success', 'Expense updated successfully!');
            header('Location: ../includes/expenses.php');
            exit;
        } else {
            $errors[] = 'Failed to update expense. Please try again.';
        }
    }
} else {
    // Pre-fill form with existing data
    $title = $expense['title'];
    $amount = $expense['amount'];
    $category = $expense['category'];
    $date = $expense['date'];
}

require_once '../includes/header.php';
?>

<div class="form-page">
    <div class="page-header">
        <a href="/student_budget/includes/expenses.php" class="back-link">← Back to Expenses</a>
        <h1>Edit Expense</h1>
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

    <div class="form-card">
        <form method="POST" class="expense-form">
            <div class="form-group">
                <label for="title">Title *</label>
                <input 
                    type="text" 
                    id="title" 
                    name="title" 
                    value="<?= escape($title) ?>"
                    required
                >
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="amount">Amount ($) *</label>
                    <input 
                        type="number" 
                        id="amount" 
                        name="amount" 
                        value="<?= escape($amount) ?>"
                        step="0.01"
                        min="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <?php foreach (getCategories() as $cat): ?>
                            <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                <?= $cat ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="date">Date *</label>
                <input 
                    type="date" 
                    id="date" 
                    name="date" 
                    value="<?= escape($date) ?>"
                    required
                >
            </div>

            <div class="form-actions">
                <a href="/student_budget/includes/expenses.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Expense</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
