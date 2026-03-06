<?php
$pageTitle = 'Sales';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$totalSales = $db->query("SELECT COALESCE(SUM(billamt), 0) as t FROM salesm")->fetch()['t'];
$monthlySales = $db->query("SELECT COALESCE(SUM(billamt), 0) as t FROM salesm WHERE MONTH(tdate) = MONTH(CURDATE()) AND YEAR(tdate) = YEAR(CURDATE())")->fetch()['t'];
$pendingOrders = $db->query("SELECT COUNT(*) as c FROM sorderm WHERE status = 0")->fetch()['c'];
$pendingQuotations = $db->query("SELECT COUNT(*) as c FROM quotnm WHERE status = 0")->fetch()['c'];
?>
<div class="page-header">
    <h1>Sales Overview</h1>
    <div class="btn-group">
        <a href="invoice.php" class="btn btn-primary">Sales Invoices</a>
        <a href="order.php" class="btn btn-success">Sales Orders</a>
        <a href="quotation.php" class="btn btn-warning">Quotations</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card success"><h3>Total Sales</h3><div class="value"><?= formatCurrency($totalSales) ?></div></div>
    <div class="stat-card info"><h3>This Month</h3><div class="value"><?= formatCurrency($monthlySales) ?></div></div>
    <div class="stat-card warning"><h3>Pending Orders</h3><div class="value"><?= $pendingOrders ?></div></div>
    <div class="stat-card"><h3>Open Quotations</h3><div class="value"><?= $pendingQuotations ?></div></div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
