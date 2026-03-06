<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$flash = getFlash();
$currentModule = basename(dirname($_SERVER['SCRIPT_NAME']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle ?? APP_NAME) ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<?php if (isLoggedIn()): ?>
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><?= APP_NAME ?></h2>
        <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    </div>
    <ul class="nav-menu">
        <li class="<?= $currentModule === 'dashboard' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/dashboard/index.php">📊 Dashboard</a>
        </li>
        <li class="<?= $currentModule === 'accounts' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/accounts/index.php">📒 Accounts</a>
            <ul class="submenu">
                <li><a href="<?= BASE_URL ?>modules/accounts/chart.php">Chart of Accounts</a></li>
                <li><a href="<?= BASE_URL ?>modules/accounts/daybook.php">Day Book</a></li>
                <li><a href="<?= BASE_URL ?>modules/accounts/collection.php">Collection</a></li>
                <li><a href="<?= BASE_URL ?>modules/accounts/cdnote.php">Credit/Debit Notes</a></li>
            </ul>
        </li>
        <li class="<?= $currentModule === 'inventory' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/inventory/index.php">📦 Inventory</a>
            <ul class="submenu">
                <li><a href="<?= BASE_URL ?>modules/inventory/items.php">Items Master</a></li>
                <li><a href="<?= BASE_URL ?>modules/inventory/stock.php">Stock View</a></li>
                <li><a href="<?= BASE_URL ?>modules/inventory/transfer.php">Stock Transfer</a></li>
                <li><a href="<?= BASE_URL ?>modules/inventory/adjustment.php">Stock Adjustment</a></li>
            </ul>
        </li>
        <li class="<?= $currentModule === 'sales' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/sales/index.php">🛒 Sales</a>
            <ul class="submenu">
                <li><a href="<?= BASE_URL ?>modules/sales/invoice.php">Sales Invoice</a></li>
                <li><a href="<?= BASE_URL ?>modules/sales/order.php">Sales Orders</a></li>
                <li><a href="<?= BASE_URL ?>modules/sales/quotation.php">Quotations</a></li>
                <li><a href="<?= BASE_URL ?>modules/sales/return.php">Sales Returns</a></li>
            </ul>
        </li>
        <li class="<?= $currentModule === 'purchase' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/purchase/index.php">🏷️ Purchase</a>
            <ul class="submenu">
                <li><a href="<?= BASE_URL ?>modules/purchase/invoice.php">Purchase Invoice</a></li>
                <li><a href="<?= BASE_URL ?>modules/purchase/order.php">Purchase Orders</a></li>
                <li><a href="<?= BASE_URL ?>modules/purchase/return.php">Purchase Returns</a></li>
            </ul>
        </li>
        <li class="<?= $currentModule === 'clients' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/clients/index.php">👥 Clients</a>
        </li>
        <li class="<?= $currentModule === 'hr' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/hr/index.php">👔 Staff / HR</a>
            <ul class="submenu">
                <li><a href="<?= BASE_URL ?>modules/hr/staff.php">Staff List</a></li>
                <li><a href="<?= BASE_URL ?>modules/hr/attendance.php">Attendance</a></li>
                <li><a href="<?= BASE_URL ?>modules/hr/leave.php">Leave Management</a></li>
            </ul>
        </li>
        <li class="<?= $currentModule === 'reports' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/reports/index.php">📈 Reports</a>
        </li>
        <li class="<?= $currentModule === 'settings' ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/settings/index.php">⚙️ Settings</a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>modules/auth/logout.php">🚪 Logout</a>
        </li>
    </ul>
    <div class="sidebar-footer">
        <small>Logged in: <?= sanitize($_SESSION['user_name'] ?? '') ?></small>
    </div>
</nav>
<main class="content" id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= sanitize($flash['message']) ?></div>
    <?php endif; ?>
<?php endif; ?>
