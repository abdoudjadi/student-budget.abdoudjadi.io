<?php
/**
 * Delete Expense
 */
require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../includes/expenses.php');
    exit;
}

$expense_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$expense_id) {
    setFlash('error', 'Invalid expense.');
    header('Location: ../includes/expenses.php');
    exit;
}

// Delete (only if belongs to current user)
$stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$expense_id, $current_user_id]);

if ($stmt->rowCount() > 0) {
    setFlash('success', 'Expense deleted successfully.');
} else {
    setFlash('error', 'Expense not found or already deleted.');
}

header('Location: ../includes/expenses.php');
exit;
