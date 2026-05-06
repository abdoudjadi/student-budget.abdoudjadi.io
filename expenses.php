<?php
/**
 * Expenses List Page
 */
require_once 'auth_check.php';
require_once '../config/db.php';
require_once 'functions.php';

$page_title = 'Expenses';

// Filter parameters
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = trim($_GET['search'] ?? '');

// Build query
$sql = "SELECT * FROM expenses WHERE user_id = ?";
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

$sql .= " ORDER BY date DESC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Calculate totals for filtered results
$filtered_total = array_sum(array_column($expenses, 'amount'));

require_once 'header.php';
?>

<div class="expenses-page">
    <div class="page-header">
        <div>
            <h1>Expenses</h1>
            <p class="subtitle">Track and manage your spending</p>
        </div>
        <a href="../expenses/add.php" class="btn btn-primary">+ Add Expense</a>
    </div>

    <!-- Filters -->
    <div class="filters-card">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" value="<?= escape($search) ?>" placeholder="Search expenses...">
            </div>
            
            <div class="filter-group">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach (getCategories() as $cat): ?>
                        <option value="<?= $cat ?>" <?= $category_filter === $cat ? 'selected' : '' ?>>
                            <?= $cat ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="date_from">From</label>
                <input type="date" id="date_from" name="date_from" value="<?= escape($date_from) ?>">
            </div>
            
            <div class="filter-group">
                <label for="date_to">To</label>
                <input type="date" id="date_to" name="date_to" value="<?= escape($date_to) ?>">
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="expenses.php" class="btn btn-outline">Clear</a>
            </div>
        </form>
    </div>

    <!-- Results Summary -->
    <div class="results-summary">
        <span><?= count($expenses) ?> expense(s) found</span>
        <span class="total-badge">Total: <?= formatMoney($filtered_total) ?></span>
    </div>

    <!-- Expenses Table -->
    <?php if (empty($expenses)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>No expenses found.</p>
            <a href="../expenses/add.php" class="btn btn-primary">Add Your First Expense</a>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $expense): ?>
                        <tr>
                            <td><?= date('M j, Y', strtotime($expense['date'])) ?></td>
                            <td><?= escape($expense['title']) ?></td>
                            <td>
                                <span class="category-badge" style="background: <?= getCategoryColor($expense['category']) ?>">
                                    <?= escape($expense['category']) ?>
                                </span>
                            </td>
                            <td class="amount-cell"><?= formatMoney($expense['amount']) ?></td>
                            <td class="actions-cell">
                                <a href="../expenses/edit.php?id=<?= $expense['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                <button 
                                    type="button" 
                                    class="btn btn-sm btn-danger" 
                                    onclick="confirmDelete(<?= $expense['id'] ?>, '<?= escape(addslashes($expense['title'])) ?>')"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Export Button -->
        <div class="export-section">
            <a href="expenses/export.php?<?= http_build_query($_GET) ?>" class="btn btn-outline">
                📥 Export to CSV
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3>Delete Expense</h3>
        <p>Are you sure you want to delete "<span id="deleteTitle"></span>"?</p>
        <div class="modal-actions">
            <button onclick="closeModal()" class="btn btn-outline">Cancel</button>
            <form id="deleteForm" method="POST" action="../expenses/delete.php" style="display:inline;">
                <input type="hidden" name="id" id="deleteId">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, title) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteTitle').textContent = title;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Close modal on outside click
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php require_once 'footer.php'; ?>
