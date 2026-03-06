<?php
$pageTitle = 'Account Ledger';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$code = $_GET['code'] ?? '';
if (!$code) { redirect('modules/accounts/chart.php'); }

$account = $db->prepare("SELECT * FROM accountm WHERE accode = ?");
$account->execute([$code]);
$account = $account->fetch();
if (!$account) { setFlash('danger', 'Account not found.'); redirect('modules/accounts/chart.php'); }

$dateFrom = $_GET['from'] ?? date('Y-01-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');

// Get all transactions for this account
$stmt = $db->prepare("SELECT d.slno, d.tdate, d.amount, dp.vchno, dp.particular, dp.chequeno, dp.docno,
                             a2.name as opacname
                      FROM daybook d
                      LEFT JOIN daybookpart dp ON d.slno = dp.slno
                      LEFT JOIN accountm a2 ON d.opaccode = a2.accode
                      WHERE d.accode = ? AND d.tdate BETWEEN ? AND ?
                      ORDER BY d.tdate, d.slno");
$stmt->execute([$code, $dateFrom, $dateTo]);
$entries = $stmt->fetchAll();
?>
<div class="page-header">
    <h1>Ledger: <?= sanitize($account['name']) ?> (<?= sanitize($code) ?>)</h1>
    <a href="chart.php" class="btn btn-primary">Back to Chart</a>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="hidden" name="code" value="<?= sanitize($code) ?>">
        <div class="form-group"><label>From</label><input type="date" name="from" class="form-control" value="<?= $dateFrom ?>"></div>
        <div class="form-group"><label>To</label><input type="date" name="to" class="form-control" value="<?= $dateTo ?>"></div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <button type="button" class="btn btn-success" onclick="window.print()">Print</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <p><strong>Opening Balance:</strong> <?= formatCurrency($account['opbal'] ?? 0) ?></p>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Vch No</th><th>Particulars</th><th>Opposite A/C</th>
                        <th class="text-right">Debit</th><th class="text-right">Credit</th><th class="text-right">Balance</th></tr>
                </thead>
                <tbody>
                <?php
                $balance = $account['opbal'] ?? 0;
                $totalDr = $totalCr = 0;
                foreach ($entries as $e):
                    $amt = $e['amount'] ?? 0;
                    $dr = $amt > 0 ? $amt : 0;
                    $cr = $amt < 0 ? abs($amt) : 0;
                    $totalDr += $dr;
                    $totalCr += $cr;
                    $balance += $amt;
                ?>
                    <tr>
                        <td><?= formatDate($e['tdate']) ?></td>
                        <td><?= sanitize($e['vchno'] ?? '') ?></td>
                        <td><?= sanitize($e['particular'] ?? '') ?></td>
                        <td><?= sanitize($e['opacname'] ?? '') ?></td>
                        <td class="text-right"><?= $dr ? formatCurrency($dr) : '' ?></td>
                        <td class="text-right"><?= $cr ? formatCurrency($cr) : '' ?></td>
                        <td class="text-right"><?= formatCurrency($balance) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:bold;background:#eee">
                        <td colspan="4" class="text-right">Totals:</td>
                        <td class="text-right"><?= formatCurrency($totalDr) ?></td>
                        <td class="text-right"><?= formatCurrency($totalCr) ?></td>
                        <td class="text-right"><?= formatCurrency($balance) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
