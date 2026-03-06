<?php
$pageTitle = 'Purchase Invoices';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (p.docno LIKE ? OR p.billno LIKE ? OR p.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($dateFrom) { $where .= " AND p.tdate >= ?"; $params[] = $dateFrom; }
if ($dateTo) { $where .= " AND p.tdate <= ?"; $params[] = $dateTo; }

$query = "SELECT p.slno, p.tdate, p.billno, p.docno, p.name, p.billamt, p.netamt,
                 p.taxamt, p.sgst, p.cgst, p.igst, p.scode, p.status
          FROM purchasem p WHERE $where ORDER BY p.slno DESC";

$result = paginate($db, $query, $params, $page);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $stmt = $db->prepare("INSERT INTO purchasem (tdate, billno, docno, name, billamt, netamt, scode, status, control,
                          sgst, cgst, igst, taxamt) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['tdate'], $_POST['billno'], $_POST['docno'], $_POST['name'],
        $_POST['billamt'], $_POST['netamt'], $_POST['scode'],
        $_POST['sgst'] ?? 0, $_POST['cgst'] ?? 0, $_POST['igst'] ?? 0, $_POST['taxamt'] ?? 0
    ]);
    $newSlno = $db->lastInsertId();

    $codes = $_POST['item_code'] ?? [];
    for ($i = 0; $i < count($codes); $i++) {
        if (empty($codes[$i])) continue;
        $db->prepare("INSERT INTO purchased (slno, code, qty, rate, amount, color, size, unit, place, discperc, control, sno)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)")
           ->execute([$newSlno, $codes[$i], $_POST['item_qty'][$i] ?? 0, $_POST['item_rate'][$i] ?? 0,
                      $_POST['item_amount'][$i] ?? 0, $_POST['item_color'][$i] ?? '', $_POST['item_size'][$i] ?? '',
                      $_POST['item_unit'][$i] ?? '', $_POST['item_place'][$i] ?? '', $_POST['item_discperc'][$i] ?? 0, $i + 1]);
    }
    setFlash('success', 'Purchase invoice created.');
    redirect('modules/purchase/invoice.php');
}

$clients = $db->query("SELECT code, name FROM clients ORDER BY name")->fetchAll();
$items = $db->query("SELECT code, name FROM items WHERE blocked != 'Y' ORDER BY name")->fetchAll();
$places = $db->query("SELECT code, name FROM places ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Purchase Invoices</h1>
    <button class="btn btn-primary" onclick="openModal('newPurchase')">+ New Invoice</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= sanitize($search) ?>">
        <input type="date" name="from" class="form-control" value="<?= $dateFrom ?>">
        <input type="date" name="to" class="form-control" value="<?= $dateTo ?>">
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doc No</th><th>Bill No</th><th>Date</th><th>Supplier</th>
                    <th class="text-right">Bill Amt</th><th class="text-right">Tax</th><th class="text-right">Net Amt</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $p): ?>
                    <tr>
                        <td><?= sanitize($p['docno']) ?></td>
                        <td><?= sanitize($p['billno']) ?></td>
                        <td><?= formatDate($p['tdate']) ?></td>
                        <td><?= sanitize($p['name']) ?></td>
                        <td class="text-right"><?= formatCurrency($p['billamt'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency(($p['sgst'] ?? 0) + ($p['cgst'] ?? 0) + ($p['igst'] ?? 0)) ?></td>
                        <td class="text-right"><?= formatCurrency($p['netamt'] ?: $p['billamt']) ?></td>
                        <td><a href="view.php?id=<?= $p['slno'] ?>" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&from=<?= $dateFrom ?>&to=<?= $dateTo ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Purchase Modal -->
<div class="modal-overlay" id="newPurchase">
    <div class="modal" style="max-width:900px">
        <div class="modal-header"><h3>New Purchase Invoice</h3><button class="modal-close" onclick="closeModal('newPurchase')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Date</label><input type="date" name="tdate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Doc No</label><input type="text" name="docno" class="form-control" maxlength="10"></div>
                    <div class="form-group"><label>Supplier Bill No</label><input type="text" name="billno" class="form-control" maxlength="50" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Supplier</label>
                        <select name="scode" class="form-control" required onchange="document.getElementById('pname').value=this.options[this.selectedIndex].text">
                            <option value="">Select</option>
                            <?php foreach ($clients as $c): ?><option value="<?= sanitize($c['code']) ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Supplier Name</label><input type="text" name="name" id="pname" class="form-control" maxlength="30"></div>
                </div>

                <h4>Items</h4>
                <div class="table-responsive">
                    <table class="detail-table" id="purchItems">
                        <thead><tr><th>Item</th><th>Color</th><th>Size</th><th>Qty</th><th>Rate</th><th>Disc%</th><th>Amount</th><th></th></tr></thead>
                        <tbody>
                            <tr>
                                <td><select name="item_code[]"><option value="">Select</option>
                                    <?php foreach ($items as $it): ?><option value="<?= sanitize($it['code']) ?>"><?= sanitize($it['name']) ?></option><?php endforeach; ?>
                                </select></td>
                                <td><input type="text" name="item_color[]" maxlength="15"></td>
                                <td><input type="text" name="item_size[]" maxlength="15"></td>
                                <td><input type="number" name="item_qty[]" class="qty" step="0.001" onchange="recalculate('purchItems')"></td>
                                <td><input type="number" name="item_rate[]" class="rate" step="0.0001" onchange="recalculate('purchItems')"></td>
                                <td><input type="number" name="item_discperc[]" class="disc-perc" step="0.01" onchange="recalculate('purchItems')"></td>
                                <td><input type="number" name="item_amount[]" class="amount" step="0.01" readonly>
                                    <input type="hidden" name="item_unit[]" value="">
                                    <input type="hidden" name="item_place[]" value=""></td>
                                <td><button type="button" class="btn btn-sm btn-danger" onclick="removeDetailRow(this,'purchItems')">×</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-sm btn-success" onclick="addDetailRow('purchItems')">+ Add Row</button>

                <div class="form-row" style="margin-top:15px">
                    <div class="form-group"><label>SGST</label><input type="number" name="sgst" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>CGST</label><input type="number" name="cgst" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>IGST</label><input type="number" name="igst" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>Tax Amt</label><input type="number" name="taxamt" class="form-control" step="0.01" value="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Bill Amount</label><input type="number" name="billamt" class="form-control" step="0.01" required></div>
                    <div class="form-group"><label>Net Amount</label><input type="number" name="netamt" class="form-control" step="0.01" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('newPurchase')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Invoice</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
