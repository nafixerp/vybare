<?php
$pageTitle = 'Settings';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$tab = $_GET['tab'] ?? 'general';

// Load general settings
$generalS = $db->query("SELECT code, cvalue FROM generals")->fetchAll();
$generalD = $db->query("SELECT code, cvalue FROM generald")->fetchAll();
$generalI = $db->query("SELECT code, cvalue FROM generali")->fetchAll();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    if ($tab === 'general' && isset($_POST['settings'])) {
        foreach ($_POST['settings'] as $code => $value) {
            $db->prepare("UPDATE generals SET cvalue = ? WHERE code = ?")->execute([$value, $code]);
        }
        setFlash('success', 'Settings updated.');
    } elseif ($tab === 'users') {
        if ($_POST['action'] === 'add_user') {
            $db->prepare("INSERT INTO userm (code, name, pcode) VALUES (?, ?, ?)")
               ->execute([trim($_POST['ucode']), trim($_POST['uname']), $_POST['upcode']]);
            setFlash('success', 'User created.');
        } elseif ($_POST['action'] === 'change_password') {
            $db->prepare("UPDATE userm SET pcode = ? WHERE code = ?")
               ->execute([$_POST['newpcode'], $_POST['ucode']]);
            setFlash('success', 'Password changed.');
        }
    }
    redirect('modules/settings/index.php?tab=' . $tab);
}

$users = $db->query("SELECT code, name, alloweddays FROM userm ORDER BY name")->fetchAll();
$billtypes = $db->query("SELECT code, name, prefix FROM billtype ORDER BY name")->fetchAll();
$ratetypes = $db->query("SELECT code, name FROM ratetype ORDER BY name")->fetchAll();
$places = $db->query("SELECT code, name FROM places ORDER BY name")->fetchAll();
$units = $db->query("SELECT code, name FROM units ORDER BY name")->fetchAll();
$states = $db->query("SELECT code, name FROM state ORDER BY name")->fetchAll();
?>
<div class="page-header"><h1>Settings</h1></div>

<div class="filter-bar">
    <a href="?tab=general" class="btn <?= $tab === 'general' ? 'btn-primary' : '' ?>">General</a>
    <a href="?tab=users" class="btn <?= $tab === 'users' ? 'btn-primary' : '' ?>">Users</a>
    <a href="?tab=masters" class="btn <?= $tab === 'masters' ? 'btn-primary' : '' ?>">Masters</a>
    <a href="?tab=tax" class="btn <?= $tab === 'tax' ? 'btn-primary' : '' ?>">Tax Setup</a>
</div>

<?php if ($tab === 'general'): ?>
<div class="card">
    <div class="card-header">General Settings</div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Setting Code</th><th>Value</th></tr></thead>
                    <tbody>
                    <?php foreach ($generalS as $s): ?>
                        <tr>
                            <td><?= sanitize($s['code']) ?></td>
                            <td><input type="text" name="settings[<?= sanitize($s['code']) ?>]" class="form-control" value="<?= sanitize($s['cvalue'] ?? '') ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:10px">Save Settings</button>
        </form>
    </div>
</div>

<?php elseif ($tab === 'users'): ?>
<div class="two-col">
    <div class="card">
        <div class="card-header">User Accounts</div>
        <div class="card-body">
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>Allowed Days</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr><td><?= sanitize($u['code']) ?></td><td><?= sanitize($u['name']) ?></td><td><?= $u['alloweddays'] ?? 'Unlimited' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Add User</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group"><label>User Code</label><input type="text" name="ucode" class="form-control" required maxlength="10"></div>
                <div class="form-group"><label>Name</label><input type="text" name="uname" class="form-control" required maxlength="30"></div>
                <div class="form-group"><label>Password</label><input type="password" name="upcode" class="form-control" required maxlength="15"></div>
                <button type="submit" class="btn btn-primary">Create User</button>
            </form>
        </div>
    </div>
</div>

<?php elseif ($tab === 'masters'): ?>
<div class="two-col">
    <div class="card">
        <div class="card-header">Places / Godowns</div>
        <div class="card-body">
            <table><thead><tr><th>Code</th><th>Name</th></tr></thead>
            <tbody><?php foreach ($places as $p): ?><tr><td><?= sanitize($p['code']) ?></td><td><?= sanitize($p['name']) ?></td></tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Units of Measurement</div>
        <div class="card-body">
            <table><thead><tr><th>Code</th><th>Name</th></tr></thead>
            <tbody><?php foreach ($units as $u): ?><tr><td><?= sanitize($u['code']) ?></td><td><?= sanitize($u['name']) ?></td></tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Bill Types</div>
        <div class="card-body">
            <table><thead><tr><th>Code</th><th>Name</th><th>Prefix</th></tr></thead>
            <tbody><?php foreach ($billtypes as $b): ?><tr><td><?= sanitize($b['code']) ?></td><td><?= sanitize($b['name']) ?></td><td><?= sanitize($b['prefix'] ?? '') ?></td></tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Rate Types</div>
        <div class="card-body">
            <table><thead><tr><th>Code</th><th>Name</th></tr></thead>
            <tbody><?php foreach ($ratetypes as $r): ?><tr><td><?= sanitize($r['code']) ?></td><td><?= sanitize($r['name']) ?></td></tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
</div>

<?php elseif ($tab === 'tax'): ?>
<?php
$vatGroups = $db->query("SELECT * FROM vatgrp ORDER BY code")->fetchAll();
$taxTable = $db->query("SELECT * FROM taxtable ORDER BY ttype, taxperc")->fetchAll();
$taxPercs = $db->query("SELECT * FROM taxperc ORDER BY taxperc")->fetchAll();
?>
<div class="two-col">
    <div class="card">
        <div class="card-header">VAT/GST Groups</div>
        <div class="card-body">
            <table><thead><tr><th>Code</th><th>Name</th><th class="text-right">Tax %</th></tr></thead>
            <tbody><?php foreach ($vatGroups as $v): ?><tr><td><?= sanitize($v['code']) ?></td><td><?= sanitize($v['name']) ?></td><td class="text-right"><?= $v['tax'] ?>%</td></tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Tax Table</div>
        <div class="card-body">
            <table><thead><tr><th>Type</th><th class="text-right">Tax %</th><th>Sales Head</th><th>Purchase Head</th></tr></thead>
            <tbody><?php foreach ($taxTable as $t): ?>
                <tr><td><?= sanitize($t['ttype']) ?></td><td class="text-right"><?= $t['taxperc'] ?>%</td>
                    <td><?= sanitize($t['saleshd'] ?? '') ?></td><td><?= sanitize($t['purchhd'] ?? '') ?></td></tr>
            <?php endforeach; ?></tbody></table>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
