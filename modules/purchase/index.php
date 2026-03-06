<?php
$pageTitle = 'Purchase';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$totalPurch = $db->query("SELECT COALESCE(SUM(billamt), 0) as t FROM purchasem")->fetch()['t'];
$monthlyPurch = $db->query("SELECT COALESCE(SUM(billamt), 0) as t FROM purchasem WHERE MONTH(tdate) = MONTH(CURDATE()) AND YEAR(tdate) = YEAR(CURDATE())")->fetch()['t'];
$pendPO = $db->query("SELECT COUNT(*) as c FROM porderm WHERE status = 0")->fetch()['c'];
?>
<div class="page-header">
    <h1>Purchase Overview</h1>
    <div class="btn-group">
        <a href="invoice.php" class="btn btn-primary">Purchase Invoices</a>
        <a href="order.php" class="btn btn-success">Purchase Orders</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card danger"><h3>Total Purchases</h3><div class="value"><?= formatCurrency($totalPurch) ?></div></div>
    <div class="stat-card info"><h3>This Month</h3><div class="value"><?= formatCurrency($monthlyPurch) ?></div></div>
    <div class="stat-card warning"><h3>Pending POs</h3><div class="value"><?= $pendPO ?></div></div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
