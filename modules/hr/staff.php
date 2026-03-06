<?php
$pageTitle = 'Staff List';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (s.code LIKE ? OR s.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$query = "SELECT s.code, s.name, s.addr1, s.jdate, s.removed, s.salary, s.section,
                 sec.name as sectionname
          FROM staff s LEFT JOIN section sec ON s.section = sec.code
          WHERE $where ORDER BY s.name";

$result = paginate($db, $query, $params, $page);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $stmt = $db->prepare("INSERT INTO staff (code, name, addr1, addr2, addr3, jdate, salary, section, removed)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'N')");
    $stmt->execute([trim($_POST['code']), trim($_POST['name']), $_POST['addr1'] ?? '', $_POST['addr2'] ?? '',
                    $_POST['addr3'] ?? '', $_POST['jdate'] ?? null, $_POST['salary'] ?? 0, $_POST['section'] ?? '']);
    setFlash('success', 'Staff member added.');
    redirect('modules/hr/staff.php');
}

$sections = $db->query("SELECT code, name FROM section ORDER BY name")->fetchAll();
?>
<div class="page-header">
    <h1>Staff List</h1>
    <button class="btn btn-primary" onclick="openModal('addStaff')">+ New Staff</button>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search staff..." value="<?= sanitize($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>Address</th><th>Section</th>
                    <th>Join Date</th><th class="text-right">Salary</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $s): ?>
                    <tr>
                        <td><?= sanitize($s['code']) ?></td>
                        <td><?= sanitize($s['name']) ?></td>
                        <td><?= sanitize($s['addr1'] ?? '') ?></td>
                        <td><?= sanitize($s['sectionname'] ?? '') ?></td>
                        <td><?= formatDate($s['jdate']) ?></td>
                        <td class="text-right"><?= formatCurrency($s['salary'] ?? 0) ?></td>
                        <td><?= $s['removed'] === 'Y' ? '<span style="color:red">Removed</span>' : 'Active' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="addStaff">
    <div class="modal">
        <div class="modal-header"><h3>New Staff</h3><button class="modal-close" onclick="closeModal('addStaff')">&times;</button></div>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Code</label><input type="text" name="code" class="form-control" required maxlength="10"></div>
                    <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required maxlength="30"></div>
                </div>
                <div class="form-group"><label>Address</label><input type="text" name="addr1" class="form-control" maxlength="30"></div>
                <div class="form-row">
                    <div class="form-group"><label>Join Date</label><input type="date" name="jdate" class="form-control"></div>
                    <div class="form-group"><label>Salary</label><input type="number" name="salary" class="form-control" step="0.01"></div>
                    <div class="form-group"><label>Section</label>
                        <select name="section" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($sections as $s): ?><option value="<?= $s['code'] ?>"><?= sanitize($s['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addStaff')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
