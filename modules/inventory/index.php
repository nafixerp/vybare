<?php
$pageTitle = 'Inventory';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$totalItems = $db->query("SELECT COUNT(*) as cnt FROM items")->fetch()['cnt'];
$totalStock = $db->query("SELECT COALESCE(SUM(stock), 0) as total FROM itemsstk")->fetch()['total'];
$lowStock = $db->query("SELECT COUNT(*) as cnt FROM itemsstk WHERE stock <= reorderlevel AND reorderlevel > 0")->fetch()['cnt'];
$categories = $db->query("SELECT COUNT(*) as cnt FROM categorymain")->fetch()['cnt'];
?>
<div class="page-header">
    <h1>Inventory Overview</h1>
    <div class="btn-group">
        <a href="items.php" class="btn btn-primary">Items Master</a>
        <a href="stock.php" class="btn btn-success">Stock View</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><h3>Total Items</h3><div class="value"><?= $totalItems ?></div></div>
    <div class="stat-card success"><h3>Total Stock Qty</h3><div class="value"><?= number_format($totalStock, 2) ?></div></div>
    <div class="stat-card danger"><h3>Low Stock Items</h3><div class="value"><?= $lowStock ?></div></div>
    <div class="stat-card info"><h3>Categories</h3><div class="value"><?= $categories ?></div></div>
</div>

<?php if ($lowStock > 0): ?>
<div class="card">
    <div class="card-header">Low Stock Alerts</div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Item</th><th>Color</th><th>Size</th><th>Place</th><th class="text-right">Stock</th><th class="text-right">Reorder Level</th></tr></thead>
                <tbody>
                <?php
                $lowItems = $db->query("SELECT s.code, i.name, s.color, s.size, s.place, s.stock, s.reorderlevel
                    FROM itemsstk s LEFT JOIN items i ON s.code = i.code
                    WHERE s.stock <= s.reorderlevel AND s.reorderlevel > 0 LIMIT 20")->fetchAll();
                foreach ($lowItems as $item): ?>
                    <tr>
                        <td><?= sanitize($item['name'] ?? $item['code']) ?></td>
                        <td><?= sanitize($item['color']) ?></td>
                        <td><?= sanitize($item['size']) ?></td>
                        <td><?= sanitize($item['place']) ?></td>
                        <td class="text-right"><?= number_format($item['stock'], 2) ?></td>
                        <td class="text-right"><?= number_format($item['reorderlevel'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
