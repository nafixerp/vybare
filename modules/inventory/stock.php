<?php
$pageTitle = 'Stock View';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$placeFilter = $_GET['place'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (s.code LIKE ? OR i.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($placeFilter) { $where .= " AND s.place = ?"; $params[] = $placeFilter; }

$query = "SELECT s.code, i.name as itemname, s.color, s.size, s.place, p.name as placename,
                 s.opstock, s.stock, s.mrp, s.prate, s.cost, s.wsrate, s.barcode, s.reorderlevel
          FROM itemsstk s
          LEFT JOIN items i ON s.code = i.code
          LEFT JOIN places p ON s.place = p.code
          WHERE $where
          ORDER BY i.name, s.color, s.size";

$result = paginate($db, $query, $params, $page);
$places = $db->query("SELECT code, name FROM places ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Stock View</h1>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search items..." value="<?= sanitize($search) ?>">
        <select name="place" class="form-control">
            <option value="">All Places/Godowns</option>
            <?php foreach ($places as $p): ?>
                <option value="<?= sanitize($p['code']) ?>" <?= $placeFilter === $p['code'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Item</th><th>Color</th><th>Size</th><th>Place</th>
                        <th class="text-right">Op. Stock</th><th class="text-right">Cur. Stock</th>
                        <th class="text-right">MRP</th><th class="text-right">Cost</th><th>Barcode</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $row): ?>
                    <tr class="<?= ($row['reorderlevel'] > 0 && $row['stock'] <= $row['reorderlevel']) ? 'style=background:#fff3cd' : '' ?>">
                        <td><?= sanitize($row['itemname'] ?? $row['code']) ?></td>
                        <td><?= sanitize($row['color']) ?></td>
                        <td><?= sanitize($row['size']) ?></td>
                        <td><?= sanitize($row['placename'] ?? $row['place']) ?></td>
                        <td class="text-right"><?= number_format($row['opstock'] ?? 0, 2) ?></td>
                        <td class="text-right"><?= number_format($row['stock'] ?? 0, 2) ?></td>
                        <td class="text-right"><?= formatCurrency($row['mrp'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($row['cost'] ?? 0) ?></td>
                        <td><?= sanitize($row['barcode'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&place=<?= urlencode($placeFilter) ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
