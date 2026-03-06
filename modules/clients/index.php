<?php
$pageTitle = 'Clients';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$groupFilter = $_GET['group'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (c.code LIKE ? OR c.name LIKE ? OR c.city LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($groupFilter) { $where .= " AND c.clntgrp = ?"; $params[] = $groupFilter; }
if ($typeFilter) { $where .= " AND c.ctype = ?"; $params[] = $typeFilter; }

$query = "SELECT c.code, c.name, c.city, c.telephone, c.mobile, c.email, c.ctype,
                 c.balance, c.blocked, c.kgstno, c.clntgrp, g.name as groupname
          FROM clients c
          LEFT JOIN clientsgrp g ON c.clntgrp = g.code
          WHERE $where ORDER BY c.name";

$result = paginate($db, $query, $params, $page);
$groups = $db->query("SELECT code, name FROM clientsgrp ORDER BY name")->fetchAll();

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    if ($_POST['action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO clients (code, name, addr1, addr2, city, telephone, mobile, email,
                              ctype, clntgrp, kgstno, blocked) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'N')");
        $stmt->execute([
            trim($_POST['code']), trim($_POST['name']), $_POST['addr1'] ?? '', $_POST['addr2'] ?? '',
            $_POST['city'] ?? '', $_POST['telephone'] ?? '', $_POST['mobile'] ?? '', $_POST['email'] ?? '',
            $_POST['ctype'] ?? '', $_POST['clntgrp'] ?? '', $_POST['kgstno'] ?? ''
        ]);
        setFlash('success', 'Client created.');
    }
    redirect('modules/clients/index.php');
}

if (isset($_GET['delete']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $db->prepare("DELETE FROM clients WHERE code = ?")->execute([$_GET['delete']]);
    setFlash('success', 'Client deleted.');
    redirect('modules/clients/index.php');
}
?>
<div class="page-header">
    <h1>Clients / Parties</h1>
    <button class="btn btn-primary" onclick="openModal('addClient')">+ New Client</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search name/city..." value="<?= sanitize($search) ?>">
        <select name="group" class="form-control">
            <option value="">All Groups</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= sanitize($g['code']) ?>" <?= $groupFilter === $g['code'] ? 'selected' : '' ?>><?= sanitize($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="form-control">
            <option value="">All Types</option>
            <option value="D" <?= $typeFilter === 'D' ? 'selected' : '' ?>>Debtor (Customer)</option>
            <option value="C" <?= $typeFilter === 'C' ? 'selected' : '' ?>>Creditor (Supplier)</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Phone</th><th>Type</th>
                    <th>Group</th><th class="text-right">Balance</th><th>GSTIN</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $c): ?>
                    <tr>
                        <td><?= sanitize($c['code']) ?></td>
                        <td><a href="view.php?code=<?= urlencode($c['code']) ?>"><?= sanitize($c['name']) ?></a></td>
                        <td><?= sanitize($c['city'] ?? '') ?></td>
                        <td><?= sanitize($c['mobile'] ?: $c['telephone'] ?? '') ?></td>
                        <td><?= $c['ctype'] === 'D' ? 'Customer' : ($c['ctype'] === 'C' ? 'Supplier' : $c['ctype']) ?></td>
                        <td><?= sanitize($c['groupname'] ?? '') ?></td>
                        <td class="text-right"><?= formatCurrency($c['balance'] ?? 0) ?></td>
                        <td><?= sanitize($c['kgstno'] ?? '') ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="view.php?code=<?= urlencode($c['code']) ?>" class="btn btn-sm btn-primary">View</a>
                                <a href="?delete=<?= urlencode($c['code']) ?>&csrf=<?= csrfToken() ?>"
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
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&group=<?= urlencode($groupFilter) ?>&type=<?= $typeFilter ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Client Modal -->
<div class="modal-overlay" id="addClient">
    <div class="modal">
        <div class="modal-header"><h3>New Client</h3><button class="modal-close" onclick="closeModal('addClient')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Code</label><input type="text" name="code" class="form-control" required maxlength="10"></div>
                    <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required maxlength="50"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Address Line 1</label><input type="text" name="addr1" class="form-control" maxlength="30"></div>
                    <div class="form-group"><label>Address Line 2</label><input type="text" name="addr2" class="form-control" maxlength="30"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>City</label><input type="text" name="city" class="form-control" maxlength="20"></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="telephone" class="form-control" maxlength="25"></div>
                    <div class="form-group"><label>Mobile</label><input type="text" name="mobile" class="form-control" maxlength="30"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" maxlength="40"></div>
                    <div class="form-group"><label>GSTIN</label><input type="text" name="kgstno" class="form-control" maxlength="20"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Type</label>
                        <select name="ctype" class="form-control">
                            <option value="D">Customer (Debtor)</option>
                            <option value="C">Supplier (Creditor)</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Group</label>
                        <select name="clntgrp" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($groups as $g): ?><option value="<?= sanitize($g['code']) ?>"><?= sanitize($g['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addClient')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Client</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
