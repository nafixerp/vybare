<?php
$pageTitle = 'Stock Adjustment';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$page = max(1, intval($_GET['page'] ?? 1));

$query = "SELECT a.slno, a.tdate, a.code1, a.code2, i1.name as item1, i2.name as item2,
                 a.qty1, a.qty2, a.color1, a.color2, a.size1, a.size2, a.place1, a.place2, a.part, a.docno
          FROM itemadj a
          LEFT JOIN items i1 ON a.code1 = i1.code
          LEFT JOIN items i2 ON a.code2 = i2.code
          ORDER BY a.tdate DESC, a.slno DESC";

$result = paginate($db, $query, [], $page);
?>
<div class="page-header">
    <h1>Stock Adjustments</h1>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Doc No</th><th>From Item</th><th>Qty</th><th>To Item</th><th>Qty</th><th>Remarks</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $row): ?>
                    <tr>
                        <td><?= formatDate($row['tdate']) ?></td>
                        <td><?= sanitize($row['docno'] ?? '') ?></td>
                        <td><?= sanitize(($row['item1'] ?? $row['code1']) . ' / ' . $row['color1'] . ' / ' . $row['size1']) ?></td>
                        <td class="text-right"><?= number_format($row['qty1'] ?? 0, 2) ?></td>
                        <td><?= sanitize(($row['item2'] ?? $row['code2']) . ' / ' . $row['color2'] . ' / ' . $row['size2']) ?></td>
                        <td class="text-right"><?= number_format($row['qty2'] ?? 0, 2) ?></td>
                        <td><?= sanitize($row['part'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
