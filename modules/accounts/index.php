<?php
$pageTitle = 'Accounts';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$groups = $db->query("SELECT g.grcode, g.name, g.actype1, g.amount, COUNT(a.accode) as accounts
    FROM accountg g LEFT JOIN accountm a ON a.grcode = g.grcode
    GROUP BY g.grcode, g.name, g.actype1, g.amount
    ORDER BY g.pos")->fetchAll();
?>
<div class="page-header">
    <h1>Accounts Overview</h1>
    <div class="btn-group">
        <a href="chart.php" class="btn btn-primary">Chart of Accounts</a>
        <a href="daybook.php" class="btn btn-success">Day Book</a>
    </div>
</div>

<div class="stats-grid">
    <?php
    $assets = $liabilities = 0;
    foreach ($groups as $g) {
        if ($g['actype1'] === 'A') $assets += $g['amount'] ?? 0;
        else $liabilities += $g['amount'] ?? 0;
    }
    ?>
    <div class="stat-card success"><h3>Total Assets</h3><div class="value"><?= formatCurrency(abs($assets)) ?></div></div>
    <div class="stat-card danger"><h3>Total Liabilities</h3><div class="value"><?= formatCurrency(abs($liabilities)) ?></div></div>
</div>

<div class="card">
    <div class="card-header">Account Groups</div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Code</th><th>Group Name</th><th>Type</th><th class="text-right">Accounts</th><th class="text-right">Amount</th></tr>
                </thead>
                <tbody>
                <?php foreach ($groups as $g): ?>
                    <tr>
                        <td><?= sanitize($g['grcode']) ?></td>
                        <td><a href="chart.php?group=<?= urlencode($g['grcode']) ?>"><?= sanitize($g['name']) ?></a></td>
                        <td><?= $g['actype1'] === 'A' ? 'Asset' : 'Liability' ?></td>
                        <td class="text-right"><?= $g['accounts'] ?></td>
                        <td class="text-right"><?= formatCurrency($g['amount'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
