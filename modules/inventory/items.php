<?php
$pageTitle = 'Items Master';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$catFilter = $_GET['category'] ?? '';
$compFilter = $_GET['company'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (i.code LIKE ? OR i.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catFilter) { $where .= " AND i.catmain = ?"; $params[] = $catFilter; }
if ($compFilter) { $where .= " AND i.company = ?"; $params[] = $compFilter; }

$query = "SELECT i.code, i.name, i.company, i.catmain, i.catsub, i.stockunit, i.blocked, i.vatcode,
                 cm.name as catname, co.name as compname,
                 COALESCE(SUM(s.stock), 0) as totalstock
          FROM items i
          LEFT JOIN categorymain cm ON i.catmain = cm.code
          LEFT JOIN company co ON i.company = co.code
          LEFT JOIN itemsstk s ON i.code = s.code
          WHERE $where
          GROUP BY i.code
          ORDER BY i.name";

$result = paginate($db, $query, $params, $page);
$categories = $db->query("SELECT code, name FROM categorymain ORDER BY name")->fetchAll();
$companies = $db->query("SELECT code, name FROM company ORDER BY name")->fetchAll();

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $stmt = $db->prepare("INSERT INTO items (code, name, company, catmain, catsub, stockunit, blocked)
                          VALUES (?, ?, ?, ?, ?, ?, 'N')");
    $stmt->execute([
        trim($_POST['code']), trim($_POST['name']), $_POST['company'],
        $_POST['catmain'], $_POST['catsub'] ?? '', $_POST['stockunit']
    ]);
    setFlash('success', 'Item created successfully.');
    redirect('modules/inventory/items.php');
}

if (isset($_GET['delete']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $db->prepare("DELETE FROM items WHERE code = ?")->execute([$_GET['delete']]);
    setFlash('success', 'Item deleted.');
    redirect('modules/inventory/items.php');
}

$units = $db->query("SELECT code, name FROM units ORDER BY name")->fetchAll();
$subcats = $db->query("SELECT code, name, mcode FROM categorysub ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Items Master</h1>
    <button class="btn btn-primary" onclick="openModal('addItem')">+ New Item</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search items..." value="<?= sanitize($search) ?>">
        <select name="category" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= sanitize($c['code']) ?>" <?= $catFilter === $c['code'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="company" class="form-control">
            <option value="">All Companies</option>
            <?php foreach ($companies as $c): ?>
                <option value="<?= sanitize($c['code']) ?>" <?= $compFilter === $c['code'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="itemsTable">
                <thead>
                    <tr><th>Code</th><th>Item Name</th><th>Category</th><th>Company</th>
                        <th>Unit</th><th class="text-right">Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $item): ?>
                    <tr>
                        <td><?= sanitize($item['code']) ?></td>
                        <td><?= sanitize($item['name']) ?></td>
                        <td><?= sanitize($item['catname'] ?? $item['catmain']) ?></td>
                        <td><?= sanitize($item['compname'] ?? $item['company']) ?></td>
                        <td><?= sanitize($item['stockunit']) ?></td>
                        <td class="text-right"><?= number_format($item['totalstock'], 2) ?></td>
                        <td><?= $item['blocked'] === 'Y' ? '<span style="color:red">Blocked</span>' : 'Active' ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="item_detail.php?code=<?= urlencode($item['code']) ?>" class="btn btn-sm btn-primary">View</a>
                                <a href="items.php?delete=<?= urlencode($item['code']) ?>&csrf=<?= csrfToken() ?>"
                                   class="btn btn-sm btn-danger" onclick="return confirmDelete()">Del</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($catFilter) ?>&company=<?= urlencode($compFilter) ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal-overlay" id="addItem">
    <div class="modal">
        <div class="modal-header"><h3>New Item</h3><button class="modal-close" onclick="closeModal('addItem')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Item Code</label><input type="text" name="code" class="form-control" required maxlength="10"></div>
                    <div class="form-group"><label>Item Name</label><input type="text" name="name" class="form-control" required maxlength="50"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Company</label>
                        <select name="company" class="form-control">
                            <option value="">Select</option>
                            <?php foreach ($companies as $c): ?><option value="<?= sanitize($c['code']) ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Category</label>
                        <select name="catmain" class="form-control">
                            <option value="">Select</option>
                            <?php foreach ($categories as $c): ?><option value="<?= sanitize($c['code']) ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Sub Category</label>
                        <select name="catsub" class="form-control">
                            <option value="">Select</option>
                            <?php foreach ($subcats as $c): ?><option value="<?= sanitize($c['code']) ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Stock Unit</label>
                        <select name="stockunit" class="form-control">
                            <?php foreach ($units as $u): ?><option value="<?= sanitize($u['code']) ?>"><?= sanitize($u['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addItem')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Item</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
