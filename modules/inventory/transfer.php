<?php
$pageTitle = 'Stock Transfer';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$page = max(1, intval($_GET['page'] ?? 1));

$query = "SELECT m.slno, m.docno, m.tdate, m.fromplace, m.toplace,
                 p1.name as fromname, p2.name as toname,
                 COUNT(d.code) as items, COALESCE(SUM(d.qty), 0) as totalqty
          FROM transferm m
          LEFT JOIN transferd d ON m.slno = d.slno
          LEFT JOIN places p1 ON m.fromplace = p1.code
          LEFT JOIN places p2 ON m.toplace = p2.code
          GROUP BY m.slno
          ORDER BY m.tdate DESC, m.slno DESC";

$result = paginate($db, $query, [], $page);
$places = $db->query("SELECT code, name FROM places ORDER BY name")->fetchAll();
$items = $db->query("SELECT code, name FROM items WHERE blocked != 'Y' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $maxSlno = $db->query("SELECT COALESCE(MAX(slno), 0) + 1 as next FROM transferm")->fetch()['next'];

    $db->prepare("INSERT INTO transferm (slno, docno, tdate, fromplace, toplace, control)
                  VALUES (?, ?, ?, ?, ?, 1)")
       ->execute([$maxSlno, $_POST['docno'], $_POST['tdate'], $_POST['fromplace'], $_POST['toplace']]);

    $codes = $_POST['item_code'] ?? [];
    for ($i = 0; $i < count($codes); $i++) {
        if (empty($codes[$i])) continue;
        $db->prepare("INSERT INTO transferd (slno, code, qty, color, size, unit, control)
                      VALUES (?, ?, ?, ?, ?, ?, 1)")
           ->execute([$maxSlno, $codes[$i], $_POST['item_qty'][$i] ?? 0,
                      $_POST['item_color'][$i] ?? '', $_POST['item_size'][$i] ?? '', $_POST['item_unit'][$i] ?? '']);
    }
    setFlash('success', 'Stock transfer created.');
    redirect('modules/inventory/transfer.php');
}
?>
<div class="page-header">
    <h1>Stock Transfers</h1>
    <button class="btn btn-primary" onclick="openModal('addTransfer')">+ New Transfer</button>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doc No</th><th>Date</th><th>From</th><th>To</th>
                    <th class="text-right">Items</th><th class="text-right">Total Qty</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $row): ?>
                    <tr>
                        <td><?= sanitize($row['docno']) ?></td>
                        <td><?= formatDate($row['tdate']) ?></td>
                        <td><?= sanitize($row['fromname'] ?? $row['fromplace']) ?></td>
                        <td><?= sanitize($row['toname'] ?? $row['toplace']) ?></td>
                        <td class="text-right"><?= $row['items'] ?></td>
                        <td class="text-right"><?= number_format($row['totalqty'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Transfer Modal -->
<div class="modal-overlay" id="addTransfer">
    <div class="modal">
        <div class="modal-header"><h3>New Stock Transfer</h3><button class="modal-close" onclick="closeModal('addTransfer')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Date</label><input type="date" name="tdate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Doc No</label><input type="text" name="docno" class="form-control" maxlength="10"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>From Place</label>
                        <select name="fromplace" class="form-control" required>
                            <?php foreach ($places as $p): ?><option value="<?= sanitize($p['code']) ?>"><?= sanitize($p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>To Place</label>
                        <select name="toplace" class="form-control" required>
                            <?php foreach ($places as $p): ?><option value="<?= sanitize($p['code']) ?>"><?= sanitize($p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <h4>Items</h4>
                <table class="detail-table" id="transferItems" style="width:100%">
                    <thead><tr><th>Item</th><th>Color</th><th>Size</th><th>Qty</th><th>Unit</th><th></th></tr></thead>
                    <tbody>
                        <tr>
                            <td><select name="item_code[]" class="form-control">
                                <option value="">Select</option>
                                <?php foreach ($items as $it): ?><option value="<?= sanitize($it['code']) ?>"><?= sanitize($it['name']) ?></option><?php endforeach; ?>
                            </select></td>
                            <td><input type="text" name="item_color[]" maxlength="15"></td>
                            <td><input type="text" name="item_size[]" maxlength="15"></td>
                            <td><input type="number" name="item_qty[]" step="0.001"></td>
                            <td><input type="text" name="item_unit[]" maxlength="10"></td>
                            <td><button type="button" class="btn btn-sm btn-danger" onclick="removeDetailRow(this,'transferItems')">×</button></td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-success" onclick="addDetailRow('transferItems')">+ Add Row</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addTransfer')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Transfer</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
