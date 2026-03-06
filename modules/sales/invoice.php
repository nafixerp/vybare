<?php
$pageTitle = 'Sales Invoices';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (s.docno LIKE ? OR s.cname LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($dateFrom) { $where .= " AND s.tdate >= ?"; $params[] = $dateFrom; }
if ($dateTo) { $where .= " AND s.tdate <= ?"; $params[] = $dateTo; }

$query = "SELECT s.slno, s.tdate, s.docno, s.ccode, s.cname, s.billamt, s.discount,
                 s.tax, s.netamt, s.smcode, s.status, s.sgst, s.cgst, s.igst,
                 sm.name as smanname
          FROM salesm s
          LEFT JOIN sman sm ON s.smcode = sm.code
          WHERE $where
          ORDER BY s.slno DESC";

$result = paginate($db, $query, $params, $page);

// Handle new invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $maxSlno = $db->query("SELECT COALESCE(MAX(slno), 0) + 1 as next FROM salesm")->fetch()['next'];

    $stmt = $db->prepare("INSERT INTO salesm (slno, tdate, docno, ccode, cname, billamt, discount, tax,
                          netamt, smcode, status, control, sgst, cgst, igst)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?)");
    $stmt->execute([
        $maxSlno, $_POST['tdate'], $_POST['docno'], $_POST['ccode'], $_POST['cname'],
        $_POST['billamt'], $_POST['discount'] ?? 0, $_POST['tax'] ?? 0,
        $_POST['netamt'], $_POST['smcode'] ?? '', $_POST['sgst'] ?? 0, $_POST['cgst'] ?? 0, $_POST['igst'] ?? 0
    ]);

    // Insert detail rows
    $codes = $_POST['item_code'] ?? [];
    for ($i = 0; $i < count($codes); $i++) {
        if (empty($codes[$i])) continue;
        $db->prepare("INSERT INTO salesd (slno, code, qty, rate, amount, color, size, unit, discperc, discamt, control, sno)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)")
           ->execute([
               $maxSlno, $codes[$i], $_POST['item_qty'][$i] ?? 0, $_POST['item_rate'][$i] ?? 0,
               $_POST['item_amount'][$i] ?? 0, $_POST['item_color'][$i] ?? '', $_POST['item_size'][$i] ?? '',
               $_POST['item_unit'][$i] ?? '', $_POST['item_discperc'][$i] ?? 0, $_POST['item_discamt'][$i] ?? 0, $i + 1
           ]);
    }
    setFlash('success', 'Sales invoice created.');
    redirect('modules/sales/invoice.php');
}

$clients = $db->query("SELECT code, name FROM clients ORDER BY name")->fetchAll();
$salesmen = $db->query("SELECT code, name FROM sman ORDER BY name")->fetchAll();
$items = $db->query("SELECT code, name FROM items WHERE blocked != 'Y' ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Sales Invoices</h1>
    <button class="btn btn-primary" onclick="openModal('newInvoice')">+ New Invoice</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search doc/customer..." value="<?= sanitize($search) ?>">
        <input type="date" name="from" class="form-control" value="<?= $dateFrom ?>">
        <input type="date" name="to" class="form-control" value="<?= $dateTo ?>">
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Doc No</th><th>Date</th><th>Customer</th><th>Salesman</th>
                        <th class="text-right">Bill Amt</th><th class="text-right">Tax</th>
                        <th class="text-right">Net Amt</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $s): ?>
                    <tr>
                        <td><?= sanitize($s['docno']) ?></td>
                        <td><?= formatDate($s['tdate']) ?></td>
                        <td><?= sanitize($s['cname']) ?></td>
                        <td><?= sanitize($s['smanname'] ?? '') ?></td>
                        <td class="text-right"><?= formatCurrency($s['billamt'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency(($s['sgst'] ?? 0) + ($s['cgst'] ?? 0) + ($s['igst'] ?? 0)) ?></td>
                        <td class="text-right"><?= formatCurrency($s['netamt'] ?: $s['billamt']) ?></td>
                        <td>
                            <a href="view.php?id=<?= $s['slno'] ?>" class="btn btn-sm btn-primary">View</a>
                        </td>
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

<!-- New Invoice Modal -->
<div class="modal-overlay" id="newInvoice">
    <div class="modal" style="max-width:900px">
        <div class="modal-header"><h3>New Sales Invoice</h3><button class="modal-close" onclick="closeModal('newInvoice')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Date</label><input type="date" name="tdate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Doc No</label><input type="text" name="docno" class="form-control" maxlength="10" required></div>
                    <div class="form-group"><label>Salesman</label>
                        <select name="smcode" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($salesmen as $sm): ?><option value="<?= sanitize($sm['code']) ?>"><?= sanitize($sm['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Customer</label>
                        <select name="ccode" class="form-control" required id="ccode" onchange="document.getElementById('cname').value=this.options[this.selectedIndex].text">
                            <option value="">Select Customer</option>
                            <?php foreach ($clients as $c): ?><option value="<?= sanitize($c['code']) ?>"><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Customer Name</label>
                        <input type="text" name="cname" id="cname" class="form-control" maxlength="40">
                    </div>
                </div>

                <h4>Items</h4>
                <div class="table-responsive">
                    <table class="detail-table" id="salesItems">
                        <thead><tr><th>Item</th><th>Color</th><th>Size</th><th>Qty</th><th>Rate</th><th>Disc%</th><th>Amount</th><th></th></tr></thead>
                        <tbody>
                            <tr>
                                <td><select name="item_code[]"><option value="">Select</option>
                                    <?php foreach ($items as $it): ?><option value="<?= sanitize($it['code']) ?>"><?= sanitize($it['name']) ?></option><?php endforeach; ?>
                                </select></td>
                                <td><input type="text" name="item_color[]" maxlength="15"></td>
                                <td><input type="text" name="item_size[]" maxlength="15"></td>
                                <td><input type="number" name="item_qty[]" class="qty" step="0.001" onchange="recalculate('salesItems')"></td>
                                <td><input type="number" name="item_rate[]" class="rate" step="0.01" onchange="recalculate('salesItems')"></td>
                                <td><input type="number" name="item_discperc[]" class="disc-perc" step="0.01" onchange="recalculate('salesItems')"></td>
                                <td><input type="number" name="item_amount[]" class="amount" step="0.01" readonly>
                                    <input type="hidden" name="item_discamt[]" value="0">
                                    <input type="hidden" name="item_unit[]" value=""></td>
                                <td><button type="button" class="btn btn-sm btn-danger" onclick="removeDetailRow(this,'salesItems')">×</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-sm btn-success" onclick="addDetailRow('salesItems')">+ Add Row</button>

                <div class="form-row" style="margin-top:15px">
                    <div class="form-group"><label>Discount</label><input type="number" name="discount" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>SGST</label><input type="number" name="sgst" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>CGST</label><input type="number" name="cgst" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>IGST</label><input type="number" name="igst" class="form-control" step="0.01" value="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Tax</label><input type="number" name="tax" class="form-control" step="0.01" value="0"></div>
                    <div class="form-group"><label>Bill Amount</label><input type="number" name="billamt" id="grand-total-input" class="form-control" step="0.01" required></div>
                    <div class="form-group"><label>Net Amount</label><input type="number" name="netamt" class="form-control" step="0.01" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <span style="float:left;font-size:1.2rem;font-weight:bold">Total: <span id="grand-total">0.00</span></span>
                <button type="button" class="btn" onclick="closeModal('newInvoice')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Invoice</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
