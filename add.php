<?php
/**
 * Add New Expense
 */
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$page_title = 'Add Expense';
$errors = [];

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
            INSERT INTO expenses (user_id, title, amount, category, date) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$current_user_id, $title, $amount, $category, $date])) {
            setFlash('success', 'Expense added successfully!');
            header('Location: ../includes/expenses.php');
            exit;
        } else {
            $errors[] = 'Failed to add expense. Please try again.';
        }
    }
}

require_once '../includes/header.php';
?>

<div class="form-page">
    <div class="page-header">
        <a href="../includes/expenses.php" class="back-link">← Back to Expenses</a>
        <h1>Add Expense</h1>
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
                    value="<?= escape($title ?? '') ?>"
                    placeholder="e.g., Grocery shopping"
                    required
                    autofocus
                >
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="amount">Amount (zł) *</label>
                    <input 
                        type="number" 
                        id="amount" 
                        name="amount" 
                        value="<?= escape($amount ?? '') ?>"
                        placeholder="0.00"
                        step="0.01"
                        min="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select category</option>
                        <?php foreach (getCategories() as $cat): ?>
                            <option value="<?= $cat ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>>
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
                    value="<?= escape($date ?? date('Y-m-d')) ?>"
                    required
                >
            </div>

            <div class="form-actions">
                <a href="../includes/expenses.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Add Expense</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
