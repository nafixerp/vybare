<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$report = $_GET['report'] ?? '';
$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');
?>
<div class="page-header"><h1>Reports</h1></div>

<div class="stats-grid">
    <a href="?report=sales_summary&from=<?= $dateFrom ?>&to=<?= $dateTo ?>" class="stat-card success" style="text-decoration:none">
        <h3>Sales Summary</h3><div class="sub">Period-wise sales report</div>
    </a>
    <a href="?report=purchase_summary&from=<?= $dateFrom ?>&to=<?= $dateTo ?>" class="stat-card danger" style="text-decoration:none">
        <h3>Purchase Summary</h3><div class="sub">Period-wise purchase report</div>
    </a>
    <a href="?report=stock_report" class="stat-card info" style="text-decoration:none">
        <h3>Stock Report</h3><div class="sub">Current stock by item/place</div>
    </a>
    <a href="?report=client_balance" class="stat-card warning" style="text-decoration:none">
        <h3>Client Balances</h3><div class="sub">Outstanding balances</div>
    </a>
    <a href="?report=trial_balance" class="stat-card" style="text-decoration:none">
        <h3>Trial Balance</h3><div class="sub">Accounting trial balance</div>
    </a>
    <a href="?report=salesman_wise" class="stat-card success" style="text-decoration:none">
        <h3>Salesman-wise Sales</h3><div class="sub">Sales by salesman</div>
    </a>
</div>

<?php if ($report): ?>
<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="hidden" name="report" value="<?= sanitize($report) ?>">
        <div class="form-group"><label>From</label><input type="date" name="from" class="form-control" value="<?= $dateFrom ?>"></div>
        <div class="form-group"><label>To</label><input type="date" name="to" class="form-control" value="<?= $dateTo ?>"></div>
        <button type="submit" class="btn btn-primary">Generate</button>
        <button type="button" class="btn btn-success" onclick="window.print()">Print</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><?= ucwords(str_replace('_', ' ', $report)) ?></div>
    <div class="card-body">
        <div class="table-responsive">
        <?php if ($report === 'sales_summary'):
            $data = $db->prepare("SELECT tdate, COUNT(*) as cnt, SUM(billamt) as total, SUM(netamt) as net
                FROM salesm WHERE tdate BETWEEN ? AND ? GROUP BY tdate ORDER BY tdate");
            $data->execute([$dateFrom, $dateTo]);
            $rows = $data->fetchAll();
        ?>
            <table>
                <thead><tr><th>Date</th><th class="text-right">Invoices</th><th class="text-right">Bill Total</th><th class="text-right">Net Total</th></tr></thead>
                <tbody>
                <?php $gt = 0; foreach ($rows as $r): $gt += $r['net'] ?: $r['total']; ?>
                    <tr><td><?= formatDate($r['tdate']) ?></td><td class="text-right"><?= $r['cnt'] ?></td>
                        <td class="text-right"><?= formatCurrency($r['total']) ?></td><td class="text-right"><?= formatCurrency($r['net'] ?: $r['total']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr style="font-weight:bold"><td colspan="3" class="text-right">Grand Total:</td><td class="text-right"><?= formatCurrency($gt) ?></td></tr></tfoot>
            </table>

        <?php elseif ($report === 'purchase_summary'):
            $data = $db->prepare("SELECT tdate, COUNT(*) as cnt, SUM(billamt) as total, SUM(netamt) as net
                FROM purchasem WHERE tdate BETWEEN ? AND ? GROUP BY tdate ORDER BY tdate");
            $data->execute([$dateFrom, $dateTo]);
            $rows = $data->fetchAll();
        ?>
            <table>
                <thead><tr><th>Date</th><th class="text-right">Invoices</th><th class="text-right">Bill Total</th><th class="text-right">Net Total</th></tr></thead>
                <tbody>
                <?php $gt = 0; foreach ($rows as $r): $gt += $r['net'] ?: $r['total']; ?>
                    <tr><td><?= formatDate($r['tdate']) ?></td><td class="text-right"><?= $r['cnt'] ?></td>
                        <td class="text-right"><?= formatCurrency($r['total']) ?></td><td class="text-right"><?= formatCurrency($r['net'] ?: $r['total']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr style="font-weight:bold"><td colspan="3" class="text-right">Grand Total:</td><td class="text-right"><?= formatCurrency($gt) ?></td></tr></tfoot>
            </table>

        <?php elseif ($report === 'stock_report'):
            $rows = $db->query("SELECT i.name, s.code, s.color, s.size, s.place, p.name as placename, s.stock, s.mrp, s.cost
                FROM itemsstk s LEFT JOIN items i ON s.code = i.code LEFT JOIN places p ON s.place = p.code
                WHERE s.stock != 0 ORDER BY i.name, s.color LIMIT 500")->fetchAll();
        ?>
            <table>
                <thead><tr><th>Item</th><th>Color</th><th>Size</th><th>Place</th><th class="text-right">Stock</th>
                    <th class="text-right">MRP</th><th class="text-right">Cost</th><th class="text-right">Value</th></tr></thead>
                <tbody>
                <?php $tv = 0; foreach ($rows as $r): $val = ($r['stock'] ?? 0) * ($r['cost'] ?? 0); $tv += $val; ?>
                    <tr><td><?= sanitize($r['name'] ?? $r['code']) ?></td><td><?= sanitize($r['color']) ?></td>
                        <td><?= sanitize($r['size']) ?></td><td><?= sanitize($r['placename'] ?? $r['place']) ?></td>
                        <td class="text-right"><?= number_format($r['stock'], 2) ?></td>
                        <td class="text-right"><?= formatCurrency($r['mrp'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($r['cost'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($val) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr style="font-weight:bold"><td colspan="7" class="text-right">Total Stock Value:</td><td class="text-right"><?= formatCurrency($tv) ?></td></tr></tfoot>
            </table>

        <?php elseif ($report === 'client_balance'):
            $rows = $db->query("SELECT code, name, city, ctype, balance FROM clients WHERE balance != 0 ORDER BY ABS(balance) DESC LIMIT 200")->fetchAll();
        ?>
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Type</th><th class="text-right">Balance</th></tr></thead>
                <tbody>
                <?php $td = $tc = 0; foreach ($rows as $r): if ($r['balance'] > 0) $td += $r['balance']; else $tc += abs($r['balance']); ?>
                    <tr><td><?= sanitize($r['code']) ?></td><td><?= sanitize($r['name']) ?></td>
                        <td><?= sanitize($r['city'] ?? '') ?></td><td><?= $r['ctype'] === 'D' ? 'Customer' : 'Supplier' ?></td>
                        <td class="text-right"><?= formatCurrency($r['balance']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:bold"><td colspan="4" class="text-right">Total Receivable:</td><td class="text-right"><?= formatCurrency($td) ?></td></tr>
                    <tr style="font-weight:bold"><td colspan="4" class="text-right">Total Payable:</td><td class="text-right"><?= formatCurrency($tc) ?></td></tr>
                </tfoot>
            </table>

        <?php elseif ($report === 'trial_balance'):
            $rows = $db->query("SELECT accode, name, grcode, opbal, amount FROM accountm ORDER BY grcode, accode")->fetchAll();
        ?>
            <table>
                <thead><tr><th>Code</th><th>Account Name</th><th>Group</th><th class="text-right">Opening</th>
                    <th class="text-right">Debit</th><th class="text-right">Credit</th></tr></thead>
                <tbody>
                <?php $tdr = $tcr = 0; foreach ($rows as $r):
                    $amt = $r['amount'] ?? 0;
                    $dr = $amt > 0 ? $amt : 0;
                    $cr = $amt < 0 ? abs($amt) : 0;
                    $tdr += $dr; $tcr += $cr;
                ?>
                    <tr><td><?= sanitize($r['accode']) ?></td><td><?= sanitize($r['name']) ?></td>
                        <td><?= sanitize($r['grcode']) ?></td><td class="text-right"><?= formatCurrency($r['opbal'] ?? 0) ?></td>
                        <td class="text-right"><?= $dr ? formatCurrency($dr) : '' ?></td>
                        <td class="text-right"><?= $cr ? formatCurrency($cr) : '' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr style="font-weight:bold"><td colspan="4" class="text-right">Totals:</td>
                    <td class="text-right"><?= formatCurrency($tdr) ?></td><td class="text-right"><?= formatCurrency($tcr) ?></td></tr></tfoot>
            </table>

        <?php elseif ($report === 'salesman_wise'):
            $data = $db->prepare("SELECT sm.code, sm.name, COUNT(s.slno) as cnt, SUM(s.billamt) as total
                FROM salesm s LEFT JOIN sman sm ON s.smcode = sm.code
                WHERE s.tdate BETWEEN ? AND ? GROUP BY sm.code, sm.name ORDER BY total DESC");
            $data->execute([$dateFrom, $dateTo]);
            $rows = $data->fetchAll();
        ?>
            <table>
                <thead><tr><th>Code</th><th>Salesman</th><th class="text-right">Invoices</th><th class="text-right">Total Sales</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><td><?= sanitize($r['code'] ?? '') ?></td><td><?= sanitize($r['name'] ?? 'Unassigned') ?></td>
                        <td class="text-right"><?= $r['cnt'] ?></td><td class="text-right"><?= formatCurrency($r['total'] ?? 0) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
