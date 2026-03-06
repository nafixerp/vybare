<?php
$pageTitle = 'Client Details';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$code = $_GET['code'] ?? '';
if (!$code) redirect('modules/clients/index.php');

$client = $db->prepare("SELECT c.*, g.name as groupname, r.name as routename
    FROM clients c LEFT JOIN clientsgrp g ON c.clntgrp = g.code LEFT JOIN clientsroute r ON c.clntrout = r.code
    WHERE c.code = ?");
$client->execute([$code]);
$client = $client->fetch();
if (!$client) { setFlash('danger', 'Client not found.'); redirect('modules/clients/index.php'); }

// Recent sales
$sales = $db->prepare("SELECT slno, tdate, docno, billamt, netamt FROM salesm WHERE ccode = ? ORDER BY slno DESC LIMIT 10");
$sales->execute([$code]);
$sales = $sales->fetchAll();

// Recent purchases
$purch = $db->prepare("SELECT slno, tdate, docno, billamt, netamt FROM purchasem WHERE scode = ? ORDER BY slno DESC LIMIT 10");
$purch->execute([$code]);
$purch = $purch->fetchAll();

// Collections
$collections = $db->prepare("SELECT tdate, billno, tranamt, discount, chqno FROM collection WHERE code = ? ORDER BY slno DESC LIMIT 10");
$collections->execute([$code]);
$collections = $collections->fetchAll();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $stmt = $db->prepare("UPDATE clients SET name = ?, addr1 = ?, addr2 = ?, city = ?, telephone = ?,
                          mobile = ?, email = ?, ctype = ?, clntgrp = ?, kgstno = ?, blocked = ? WHERE code = ?");
    $stmt->execute([trim($_POST['name']), $_POST['addr1'], $_POST['addr2'], $_POST['city'],
                    $_POST['telephone'], $_POST['mobile'], $_POST['email'], $_POST['ctype'],
                    $_POST['clntgrp'], $_POST['kgstno'], $_POST['blocked'] ?? 'N', $code]);
    setFlash('success', 'Client updated.');
    redirect('modules/clients/view.php?code=' . urlencode($code));
}

$groups = $db->query("SELECT code, name FROM clientsgrp ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1><?= sanitize($client['name']) ?></h1>
    <a href="index.php" class="btn btn-primary">Back to Clients</a>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Client Information</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <div class="form-row">
                    <div class="form-group"><label>Code</label><input type="text" class="form-control" value="<?= sanitize($code) ?>" disabled></div>
                    <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" value="<?= sanitize($client['name']) ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Address 1</label><input type="text" name="addr1" class="form-control" value="<?= sanitize($client['addr1'] ?? '') ?>"></div>
                    <div class="form-group"><label>Address 2</label><input type="text" name="addr2" class="form-control" value="<?= sanitize($client['addr2'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>City</label><input type="text" name="city" class="form-control" value="<?= sanitize($client['city'] ?? '') ?>"></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="telephone" class="form-control" value="<?= sanitize($client['telephone'] ?? '') ?>"></div>
                    <div class="form-group"><label>Mobile</label><input type="text" name="mobile" class="form-control" value="<?= sanitize($client['mobile'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= sanitize($client['email'] ?? '') ?>"></div>
                    <div class="form-group"><label>GSTIN</label><input type="text" name="kgstno" class="form-control" value="<?= sanitize($client['kgstno'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Type</label>
                        <select name="ctype" class="form-control">
                            <option value="D" <?= $client['ctype'] === 'D' ? 'selected' : '' ?>>Customer</option>
                            <option value="C" <?= $client['ctype'] === 'C' ? 'selected' : '' ?>>Supplier</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Group</label>
                        <select name="clntgrp" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['code'] ?>" <?= $client['clntgrp'] === $g['code'] ? 'selected' : '' ?>><?= sanitize($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Status</label>
                        <select name="blocked" class="form-control">
                            <option value="N" <?= ($client['blocked'] ?? '') !== 'Y' ? 'selected' : '' ?>>Active</option>
                            <option value="Y" <?= ($client['blocked'] ?? '') === 'Y' ? 'selected' : '' ?>>Blocked</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Financial Summary</div>
        <div class="card-body">
            <p><strong>Opening Balance:</strong> <?= formatCurrency($client['opbalance'] ?? 0) ?></p>
            <p><strong>Current Balance:</strong> <?= formatCurrency($client['balance'] ?? 0) ?></p>
            <p><strong>Credit Limit:</strong> <?= formatCurrency($client['crdlimitamt'] ?? 0) ?></p>
            <p><strong>Credit Days:</strong> <?= $client['crdlmtdays'] ?? 'N/A' ?></p>
            <p><strong>Route:</strong> <?= sanitize($client['routename'] ?? '') ?></p>
        </div>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Recent Sales</div>
        <div class="card-body">
            <table>
                <thead><tr><th>Date</th><th>Doc No</th><th class="text-right">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($sales as $s): ?>
                    <tr>
                        <td><?= formatDate($s['tdate']) ?></td>
                        <td><a href="<?= BASE_URL ?>modules/sales/view.php?id=<?= $s['slno'] ?>"><?= sanitize($s['docno']) ?></a></td>
                        <td class="text-right"><?= formatCurrency($s['netamt'] ?: $s['billamt']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($sales)): ?><tr><td colspan="3" class="text-center">No records</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Recent Collections</div>
        <div class="card-body">
            <table>
                <thead><tr><th>Date</th><th>Bill No</th><th class="text-right">Amount</th><th>Cheque</th></tr></thead>
                <tbody>
                <?php foreach ($collections as $col): ?>
                    <tr>
                        <td><?= formatDate($col['tdate']) ?></td>
                        <td><?= sanitize($col['billno'] ?? '') ?></td>
                        <td class="text-right"><?= formatCurrency($col['tranamt'] ?? 0) ?></td>
                        <td><?= sanitize($col['chqno'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($collections)): ?><tr><td colspan="4" class="text-center">No records</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
