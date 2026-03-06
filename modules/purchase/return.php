<?php
$pageTitle = 'Purchase Returns';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$page = max(1, intval($_GET['page'] ?? 1));

$query = "SELECT r.slno, r.docno, r.tdate, r.scode, r.name, r.amount, r.ramt, r.status
          FROM preturnm r ORDER BY r.slno DESC";

$result = paginate($db, $query, [], $page);
?>
<div class="page-header"><h1>Purchase Returns</h1></div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doc No</th><th>Date</th><th>Supplier</th>
                    <th class="text-right">Amount</th><th class="text-right">Return Amt</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $r): ?>
                    <tr>
                        <td><?= sanitize($r['docno']) ?></td>
                        <td><?= formatDate($r['tdate']) ?></td>
                        <td><?= sanitize($r['name']) ?></td>
                        <td class="text-right"><?= formatCurrency($r['amount'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($r['ramt'] ?? 0) ?></td>
                        <td><?= $r['status'] == 0 ? 'Pending' : 'Processed' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
