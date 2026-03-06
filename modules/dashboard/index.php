<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$db = Database::getConnection();

// Sales summary
$salesTotal = $db->query("SELECT COALESCE(SUM(billamt), 0) as total FROM salesm WHERE status != 0")->fetch()['total'];
$salesCount = $db->query("SELECT COUNT(*) as cnt FROM salesm WHERE status != 0")->fetch()['cnt'];

// Purchase summary
$purchTotal = $db->query("SELECT COALESCE(SUM(billamt), 0) as total FROM purchasem WHERE status != 0")->fetch()['total'];
$purchCount = $db->query("SELECT COUNT(*) as cnt FROM purchasem WHERE status != 0")->fetch()['cnt'];

// Outstanding receivables (sundry debtors)
$receivables = $db->query("SELECT COALESCE(SUM(balance), 0) as total FROM clients WHERE ctype = 'D' OR balance > 0")->fetch()['total'];

// Outstanding payables (sundry creditors)
$payables = $db->query("SELECT COALESCE(SUM(ABS(balance)), 0) as total FROM clients WHERE ctype = 'C' OR balance < 0")->fetch()['total'];

// Client count
$clientCount = $db->query("SELECT COUNT(*) as cnt FROM clients")->fetch()['cnt'];

// Item count
$itemCount = $db->query("SELECT COUNT(*) as cnt FROM items")->fetch()['cnt'];

// Pending sales orders
$pendOrders = $db->query("SELECT COUNT(*) as cnt FROM sorderm WHERE status = 0")->fetch()['cnt'];

// Pending purchase orders
$pendPOrders = $db->query("SELECT COUNT(*) as cnt FROM porderm WHERE status = 0")->fetch()['cnt'];

// Recent sales
$recentSales = $db->query("SELECT s.slno, s.tdate, s.docno, s.cname, s.billamt, s.netamt
    FROM salesm s ORDER BY s.slno DESC LIMIT 10")->fetchAll();

// Recent purchases
$recentPurch = $db->query("SELECT p.slno, p.tdate, p.docno, p.name, p.billamt, p.netamt
    FROM purchasem p ORDER BY p.slno DESC LIMIT 10")->fetchAll();
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <span>Today: <?= date('d-M-Y') ?></span>
</div>

<div class="stats-grid">
    <div class="stat-card success">
        <h3>Total Sales</h3>
        <div class="value"><?= formatCurrency($salesTotal) ?></div>
        <div class="sub"><?= $salesCount ?> invoices</div>
    </div>
    <div class="stat-card danger">
        <h3>Total Purchases</h3>
        <div class="value"><?= formatCurrency($purchTotal) ?></div>
        <div class="sub"><?= $purchCount ?> invoices</div>
    </div>
    <div class="stat-card warning">
        <h3>Receivables</h3>
        <div class="value"><?= formatCurrency($receivables) ?></div>
        <div class="sub">Outstanding from clients</div>
    </div>
    <div class="stat-card info">
        <h3>Payables</h3>
        <div class="value"><?= formatCurrency($payables) ?></div>
        <div class="sub">Outstanding to suppliers</div>
    </div>
    <div class="stat-card">
        <h3>Pending Sales Orders</h3>
        <div class="value"><?= $pendOrders ?></div>
    </div>
    <div class="stat-card">
        <h3>Pending Purchase Orders</h3>
        <div class="value"><?= $pendPOrders ?></div>
    </div>
    <div class="stat-card info">
        <h3>Items</h3>
        <div class="value"><?= $itemCount ?></div>
    </div>
    <div class="stat-card success">
        <h3>Clients</h3>
        <div class="value"><?= $clientCount ?></div>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Recent Sales</div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Doc No</th>
                            <th>Customer</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td><?= formatDate($sale['tdate']) ?></td>
                            <td><a href="<?= BASE_URL ?>modules/sales/view.php?id=<?= $sale['slno'] ?>"><?= sanitize($sale['docno']) ?></a></td>
                            <td><?= sanitize($sale['cname']) ?></td>
                            <td class="text-right"><?= formatCurrency($sale['netamt'] ?: $sale['billamt']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentSales)): ?>
                        <tr><td colspan="4" class="text-center">No sales records found</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Recent Purchases</div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Doc No</th>
                            <th>Supplier</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentPurch as $purch): ?>
                        <tr>
                            <td><?= formatDate($purch['tdate']) ?></td>
                            <td><a href="<?= BASE_URL ?>modules/purchase/view.php?id=<?= $purch['slno'] ?>"><?= sanitize($purch['docno']) ?></a></td>
                            <td><?= sanitize($purch['name']) ?></td>
                            <td class="text-right"><?= formatCurrency($purch['netamt'] ?: $purch['billamt']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentPurch)): ?>
                        <tr><td colspan="4" class="text-center">No purchase records found</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
