<?php
$pageTitle = 'Collections';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');
$page = max(1, intval($_GET['page'] ?? 1));

$query = "SELECT c.slno, c.tdate, c.code, c.billno, c.billamt, c.balamt, c.tranamt,
                 c.discount, c.chqno, c.chqdate, c.voucher, c.cs,
                 cl.name as clientname
          FROM collection c
          LEFT JOIN clients cl ON c.code = cl.code
          WHERE c.tdate BETWEEN ? AND ?
          ORDER BY c.tdate DESC, c.slno DESC";

$result = paginate($db, $query, [$dateFrom, $dateTo], $page);
?>
<div class="page-header">
    <h1>Collections</h1>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <div class="form-group"><label>From</label><input type="date" name="from" class="form-control" value="<?= $dateFrom ?>"></div>
        <div class="form-group"><label>To</label><input type="date" name="to" class="form-control" value="<?= $dateTo ?>"></div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Client</th><th>Bill No</th><th class="text-right">Bill Amt</th>
                        <th class="text-right">Collected</th><th class="text-right">Discount</th><th>Cheque</th><th>Type</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $row): ?>
                    <tr>
                        <td><?= formatDate($row['tdate']) ?></td>
                        <td><?= sanitize($row['clientname'] ?? $row['code']) ?></td>
                        <td><?= sanitize($row['billno'] ?? '') ?></td>
                        <td class="text-right"><?= formatCurrency($row['billamt'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($row['tranamt'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($row['discount'] ?? 0) ?></td>
                        <td><?= sanitize($row['chqno'] ?? '') ?></td>
                        <td><?= $row['cs'] === 'C' ? 'Cash' : 'Cheque' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
