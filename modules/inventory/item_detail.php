<?php
$pageTitle = 'Item Detail';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$code = $_GET['code'] ?? '';
if (!$code) redirect('modules/inventory/items.php');

$item = $db->prepare("SELECT i.*, cm.name as catname, co.name as compname, cs.name as subcatname
    FROM items i
    LEFT JOIN categorymain cm ON i.catmain = cm.code
    LEFT JOIN company co ON i.company = co.code
    LEFT JOIN categorysub cs ON i.catsub = cs.code
    WHERE i.code = ?");
$item->execute([$code]);
$item = $item->fetch();
if (!$item) { setFlash('danger', 'Item not found.'); redirect('modules/inventory/items.php'); }

// Stock across places
$stocks = $db->prepare("SELECT s.*, p.name as placename FROM itemsstk s
    LEFT JOIN places p ON s.place = p.code WHERE s.code = ? ORDER BY p.name, s.color, s.size");
$stocks->execute([$code]);
$stocks = $stocks->fetchAll();

// Rates
$rates = $db->prepare("SELECT r.*, rt.name as ratetypename FROM itemrate r
    LEFT JOIN ratetype rt ON r.ratetype = rt.code WHERE r.code = ? ORDER BY r.color, r.size, r.ratetype");
$rates->execute([$code]);
$rates = $rates->fetchAll();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $stmt = $db->prepare("UPDATE items SET name = ?, company = ?, catmain = ?, catsub = ?,
                          stockunit = ?, blocked = ? WHERE code = ?");
    $stmt->execute([trim($_POST['name']), $_POST['company'], $_POST['catmain'],
                    $_POST['catsub'] ?? '', $_POST['stockunit'], $_POST['blocked'] ?? 'N', $code]);
    setFlash('success', 'Item updated.');
    redirect('modules/inventory/item_detail.php?code=' . urlencode($code));
}

$categories = $db->query("SELECT code, name FROM categorymain ORDER BY name")->fetchAll();
$companies = $db->query("SELECT code, name FROM company ORDER BY name")->fetchAll();
$units = $db->query("SELECT code, name FROM units ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Item: <?= sanitize($item['name']) ?> (<?= sanitize($code) ?>)</h1>
    <a href="items.php" class="btn btn-primary">Back to Items</a>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Item Details</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" value="<?= sanitize($item['name']) ?>"></div>
                <div class="form-row">
                    <div class="form-group"><label>Company</label>
                        <select name="company" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($companies as $c): ?>
                                <option value="<?= $c['code'] ?>" <?= $item['company'] === $c['code'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Category</label>
                        <select name="catmain" class="form-control">
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['code'] ?>" <?= $item['catmain'] === $c['code'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Stock Unit</label>
                        <select name="stockunit" class="form-control">
                            <?php foreach ($units as $u): ?>
                                <option value="<?= $u['code'] ?>" <?= $item['stockunit'] === $u['code'] ? 'selected' : '' ?>><?= sanitize($u['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Status</label>
                        <select name="blocked" class="form-control">
                            <option value="N" <?= $item['blocked'] !== 'Y' ? 'selected' : '' ?>>Active</option>
                            <option value="Y" <?= $item['blocked'] === 'Y' ? 'selected' : '' ?>>Blocked</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="catsub" value="<?= sanitize($item['catsub'] ?? '') ?>">
                <button type="submit" class="btn btn-primary">Update Item</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Item Rates</div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Color</th><th>Size</th><th>Rate Type</th><th class="text-right">Rate</th></tr></thead>
                    <tbody>
                    <?php foreach ($rates as $r): ?>
                        <tr>
                            <td><?= sanitize($r['color']) ?></td>
                            <td><?= sanitize($r['size']) ?></td>
                            <td><?= sanitize($r['ratetypename'] ?? $r['ratetype']) ?></td>
                            <td class="text-right"><?= formatCurrency($r['rate'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rates)): ?><tr><td colspan="4" class="text-center">No rates defined</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Stock by Location</div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Place</th><th>Color</th><th>Size</th><th class="text-right">Op. Stock</th>
                    <th class="text-right">Cur. Stock</th><th class="text-right">MRP</th><th class="text-right">Cost</th><th>Barcode</th></tr></thead>
                <tbody>
                <?php foreach ($stocks as $s): ?>
                    <tr>
                        <td><?= sanitize($s['placename'] ?? $s['place']) ?></td>
                        <td><?= sanitize($s['color']) ?></td>
                        <td><?= sanitize($s['size']) ?></td>
                        <td class="text-right"><?= number_format($s['opstock'] ?? 0, 2) ?></td>
                        <td class="text-right"><?= number_format($s['stock'] ?? 0, 2) ?></td>
                        <td class="text-right"><?= formatCurrency($s['mrp'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($s['cost'] ?? 0) ?></td>
                        <td><?= sanitize($s['barcode'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
