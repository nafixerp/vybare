<?php
$pageTitle = 'Chart of Accounts';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$groupFilter = $_GET['group'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];

if ($groupFilter) {
    $where .= " AND a.grcode = ?";
    $params[] = $groupFilter;
}
if ($search) {
    $where .= " AND (a.accode LIKE ? OR a.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query = "SELECT a.accode, a.name, a.actype1, a.actype2, a.grcode, a.opbal, a.amount,
                 a.blocked, g.name as groupname
          FROM accountm a
          LEFT JOIN accountg g ON a.grcode = g.grcode
          WHERE $where
          ORDER BY a.accode";

$result = paginate($db, $query, $params, $page);
$groups = $db->query("SELECT grcode, name FROM accountg ORDER BY name")->fetchAll();

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $accode = trim($_POST['accode']);
    $name = trim($_POST['name']);
    $grcode = trim($_POST['grcode']);
    $actype1 = $_POST['actype1'];
    $opbal = floatval($_POST['opbal'] ?? 0);

    if ($_POST['action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO accountm (accode, name, grcode, actype1, opbal, blocked) VALUES (?, ?, ?, ?, ?, 'N')");
        $stmt->execute([$accode, $name, $grcode, $actype1, $opbal]);
        setFlash('success', "Account '$accode' created.");
    } elseif ($_POST['action'] === 'edit') {
        $stmt = $db->prepare("UPDATE accountm SET name = ?, grcode = ?, actype1 = ?, opbal = ? WHERE accode = ?");
        $stmt->execute([$name, $grcode, $actype1, $opbal, $accode]);
        setFlash('success', "Account '$accode' updated.");
    }
    redirect('modules/accounts/chart.php');
}

if (isset($_GET['delete']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $db->prepare("DELETE FROM accountm WHERE accode = ? AND reserved IS NULL")->execute([$_GET['delete']]);
    setFlash('success', 'Account deleted.');
    redirect('modules/accounts/chart.php');
}
?>
<div class="page-header">
    <h1>Chart of Accounts</h1>
    <button class="btn btn-primary" onclick="openModal('addModal')">+ New Account</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search accounts..." value="<?= sanitize($search) ?>">
        <select name="group" class="form-control">
            <option value="">All Groups</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= sanitize($g['grcode']) ?>" <?= $groupFilter === $g['grcode'] ? 'selected' : '' ?>>
                    <?= sanitize($g['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Code</th><th>Account Name</th><th>Group</th><th>Type</th>
                        <th class="text-right">Opening Bal</th><th class="text-right">Amount</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($result['data'] as $acc): ?>
                    <tr>
                        <td><?= sanitize($acc['accode']) ?></td>
                        <td><?= sanitize($acc['name']) ?></td>
                        <td><?= sanitize($acc['groupname'] ?? $acc['grcode']) ?></td>
                        <td><?php
                            $types = ['A' => 'Asset', 'L' => 'Liability', 'E' => 'Expense', 'I' => 'Income'];
                            echo $types[$acc['actype1']] ?? $acc['actype1'];
                        ?></td>
                        <td class="text-right"><?= formatCurrency($acc['opbal'] ?? 0) ?></td>
                        <td class="text-right"><?= formatCurrency($acc['amount'] ?? 0) ?></td>
                        <td><?= $acc['blocked'] === 'Y' ? '<span style="color:red">Blocked</span>' : 'Active' ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="ledger.php?code=<?= urlencode($acc['accode']) ?>" class="btn btn-sm btn-primary">Ledger</a>
                                <a href="chart.php?delete=<?= urlencode($acc['accode']) ?>&csrf=<?= csrfToken() ?>"
                                   class="btn btn-sm btn-danger" onclick="return confirmDelete()">Del</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a href="?page=<?= $i ?>&group=<?= urlencode($groupFilter) ?>&search=<?= urlencode($search) ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Account Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h3>New Account</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Account Code</label>
                        <input type="text" name="accode" class="form-control" required maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Account Name</label>
                        <input type="text" name="name" class="form-control" required maxlength="50">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Group</label>
                        <select name="grcode" class="form-control" required>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= sanitize($g['grcode']) ?>"><?= sanitize($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="actype1" class="form-control">
                            <option value="A">Asset</option>
                            <option value="L">Liability</option>
                            <option value="E">Expense</option>
                            <option value="I">Income</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Opening Balance</label>
                        <input type="number" name="opbal" class="form-control" step="0.01" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Account</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
