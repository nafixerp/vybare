<?php
$pageTitle = 'Quotations';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$page = max(1, intval($_GET['page'] ?? 1));
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (q.docno LIKE ? OR q.cname LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$query = "SELECT q.slno, q.tdate, q.docno, q.ccode, q.cname, q.billamt, q.discount,
                 q.duedate, q.status, q.smcode, q.note
          FROM quotnm q WHERE $where ORDER BY q.slno DESC";

$result = paginate($db, $query, $params, $page);
?>
<div class="page-header">
    <h1>Quotations</h1>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= sanitize($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doc No</th><th>Date</th><th>Customer</th><th>Due Date</th>
                    <th class="text-right">Amount</th><th>Status</th><th>Note</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $q): ?>
                    <tr>
                        <td><?= sanitize($q['docno']) ?></td>
                        <td><?= formatDate($q['tdate']) ?></td>
                        <td><?= sanitize($q['cname']) ?></td>
                        <td><?= formatDate($q['duedate']) ?></td>
                        <td class="text-right"><?= formatCurrency($q['billamt'] ?? 0) ?></td>
                        <td><?= $q['status'] == 0 ? 'Open' : 'Closed' ?></td>
                        <td><?= sanitize(substr($q['note'] ?? '', 0, 50)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
