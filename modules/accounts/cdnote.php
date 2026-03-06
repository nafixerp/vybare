<?php
$pageTitle = 'Credit/Debit Notes';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$page = max(1, intval($_GET['page'] ?? 1));
$type = $_GET['type'] ?? '';

$where = "1=1";
$params = [];
if ($type) { $where .= " AND cd.cd = ?"; $params[] = $type; }

$query = "SELECT cd.slno, cd.docno, cd.tdate, cd.ccode, cd.billno, cd.particular, cd.amount, cd.cd,
                 cl.name as clientname
          FROM cdnote cd
          LEFT JOIN clients cl ON cd.ccode = cl.code
          WHERE $where
          ORDER BY cd.slno DESC";

$result = paginate($db, $query, $params, $page);
?>
<div class="page-header">
    <h1>Credit/Debit Notes</h1>
</div>

<div class="filter-bar">
    <a href="?type=" class="btn <?= !$type ? 'btn-primary' : '' ?>">All</a>
    <a href="?type=C" class="btn <?= $type === 'C' ? 'btn-primary' : '' ?>">Credit Notes</a>
    <a href="?type=D" class="btn <?= $type === 'D' ? 'btn-primary' : '' ?>">Debit Notes</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Doc No</th><th>Date</th><th>Client</th><th>Bill No</th>
                        <th>Particulars</th><th>Type</th><th class="text-right">Amount</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $row): ?>
                    <tr>
                        <td><?= sanitize($row['docno']) ?></td>
                        <td><?= formatDate($row['tdate']) ?></td>
                        <td><?= sanitize($row['clientname'] ?? $row['ccode']) ?></td>
                        <td><?= sanitize($row['billno'] ?? '') ?></td>
                        <td><?= sanitize($row['particular'] ?? '') ?></td>
                        <td><?= $row['cd'] === 'C' ? 'Credit' : 'Debit' ?></td>
                        <td class="text-right"><?= formatCurrency($row['amount'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
