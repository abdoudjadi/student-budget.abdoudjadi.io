<?php
/**
 * Helper Functions
 */

// Sanitize output to prevent XSS
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Format currency
define('CURRENCY_SYMBOL', 'zł');

function formatMoney($amount) {
    return number_format($amount, 2) . ' ' . CURRENCY_SYMBOL;
}

// Get category color for charts
function getCategoryColor($category) {
    $colors = [
        'Food' => '#FF6384',
        'Transport' => '#36A2EB',
        'Rent' => '#FFCE56',
        'Study' => '#4BC0C0',
        'Entertainment' => '#9966FF',
        'Other' => '#FF9F40'
    ];
    return $colors[$category] ?? '#999999';
}

// Flash message system
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Get all categories
function getCategories() {
    return ['Food', 'Transport', 'Rent', 'Study', 'Entertainment', 'Other'];
}
