<?php
$pageTitle = 'Day Book';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');
$page = max(1, intval($_GET['page'] ?? 1));

$query = "SELECT d.slno, d.tdate, d.accode, d.amount, d.control, d.opaccode,
                 dp.vchno, dp.particular, dp.chequeno, dp.docno,
                 a.name as acname, a2.name as opacname
          FROM daybook d
          LEFT JOIN daybookpart dp ON d.slno = dp.slno
          LEFT JOIN accountm a ON d.accode = a.accode
          LEFT JOIN accountm a2 ON d.opaccode = a2.accode
          WHERE d.tdate BETWEEN ? AND ?
          ORDER BY d.tdate DESC, d.slno DESC";

$result = paginate($db, $query, [$dateFrom, $dateTo], $page);

// Handle new entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $maxSlno = $db->query("SELECT COALESCE(MAX(slno), 0) + 1 as next FROM daybook")->fetch()['next'];

    $stmt = $db->prepare("INSERT INTO daybook (slno, tdate, accode, amount, control, opaccode) VALUES (?, ?, ?, ?, 1, ?)");
    $stmt->execute([$maxSlno, $_POST['tdate'], $_POST['accode'], $_POST['amount'], $_POST['opaccode']]);

    $stmt = $db->prepare("INSERT INTO daybookpart (slno, vchno, particular, chequeno, docno) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$maxSlno, $_POST['vchno'], $_POST['particular'], $_POST['chequeno'], $_POST['docno']]);

    setFlash('success', 'Day book entry created.');
    redirect('modules/accounts/daybook.php');
}

$accounts = $db->query("SELECT accode, name FROM accountm ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Day Book</h1>
    <button class="btn btn-primary" onclick="openModal('addEntry')">+ New Entry</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <div class="form-group">
            <label>From</label>
            <input type="date" name="from" class="form-control" value="<?= $dateFrom ?>">
        </div>
        <div class="form-group">
            <label>To</label>
            <input type="date" name="to" class="form-control" value="<?= $dateTo ?>">
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date</th><th>Vch No</th><th>Account</th><th>Opposite A/C</th>
                        <th>Particulars</th><th>Cheque No</th><th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $totalDebit = $totalCredit = 0;
                foreach ($result['data'] as $row):
                    $amt = $row['amount'] ?? 0;
                    if ($amt >= 0) $totalDebit += $amt; else $totalCredit += abs($amt);
                ?>
                    <tr>
                        <td><?= formatDate($row['tdate']) ?></td>
                        <td><?= sanitize($row['vchno'] ?? '') ?></td>
                        <td><?= sanitize($row['acname'] ?? $row['accode']) ?></td>
                        <td><?= sanitize($row['opacname'] ?? $row['opaccode'] ?? '') ?></td>
                        <td><?= sanitize($row['particular'] ?? '') ?></td>
                        <td><?= sanitize($row['chequeno'] ?? '') ?></td>
                        <td class="text-right"><?= formatCurrency($amt) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:bold;background:#eee">
                        <td colspan="6" class="text-right">Total Debit / Credit:</td>
                        <td class="text-right"><?= formatCurrency($totalDebit) ?> / <?= formatCurrency($totalCredit) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a href="?page=<?= $i ?>&from=<?= $dateFrom ?>&to=<?= $dateTo ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Entry Modal -->
<div class="modal-overlay" id="addEntry">
    <div class="modal">
        <div class="modal-header">
            <h3>New Day Book Entry</h3>
            <button class="modal-close" onclick="closeModal('addEntry')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="tdate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Voucher No</label>
                        <input type="text" name="vchno" class="form-control" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Doc No</label>
                        <input type="text" name="docno" class="form-control" maxlength="10">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Account</label>
                        <select name="accode" class="form-control" required>
                            <option value="">Select Account</option>
                            <?php foreach ($accounts as $a): ?>
                                <option value="<?= sanitize($a['accode']) ?>"><?= sanitize($a['accode'] . ' - ' . $a['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Opposite Account</label>
                        <select name="opaccode" class="form-control">
                            <option value="">Select Account</option>
                            <?php foreach ($accounts as $a): ?>
                                <option value="<?= sanitize($a['accode']) ?>"><?= sanitize($a['accode'] . ' - ' . $a['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Amount</label>
                        <input type="number" name="amount" class="form-control" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Cheque No</label>
                        <input type="text" name="chequeno" class="form-control" maxlength="20">
                    </div>
                </div>
                <div class="form-group">
                    <label>Particulars</label>
                    <input type="text" name="particular" class="form-control" maxlength="100">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addEntry')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Entry</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
