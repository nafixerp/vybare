<?php
$pageTitle = 'View Purchase Invoice';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$id = $_GET['id'] ?? '';
if (!$id) redirect('modules/purchase/invoice.php');

$purch = $db->prepare("SELECT p.*, cl.name as supplierfull, cl.addr1, cl.addr2, cl.city, cl.kgstno
    FROM purchasem p LEFT JOIN clients cl ON p.scode = cl.code WHERE p.slno = ?");
$purch->execute([$id]);
$purch = $purch->fetch();
if (!$purch) { setFlash('danger', 'Invoice not found.'); redirect('modules/purchase/invoice.php'); }

$details = $db->prepare("SELECT d.*, i.name as itemname FROM purchased d LEFT JOIN items i ON d.code = i.code WHERE d.slno = ? ORDER BY d.sno");
$details->execute([$id]);
$details = $details->fetchAll();
?>
<div class="page-header">
    <h1>Purchase Invoice: <?= sanitize($purch['docno'] ?? $purch['billno']) ?></h1>
    <div class="btn-group">
        <a href="invoice.php" class="btn btn-primary">Back</a>
        <button class="btn btn-success" onclick="window.print()">Print</button>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Invoice Details</div>
        <div class="card-body">
            <p><strong>Date:</strong> <?= formatDate($purch['tdate']) ?></p>
            <p><strong>Doc No:</strong> <?= sanitize($purch['docno'] ?? '') ?></p>
            <p><strong>Bill No:</strong> <?= sanitize($purch['billno'] ?? '') ?></p>
            <p><strong>Bill Date:</strong> <?= formatDate($purch['billdate'] ?? '') ?></p>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Supplier</div>
        <div class="card-body">
            <p><strong>Name:</strong> <?= sanitize($purch['name']) ?></p>
            <p><strong>Address:</strong> <?= sanitize(($purch['addr1'] ?? '') . ' ' . ($purch['addr2'] ?? '')) ?></p>
            <p><strong>GSTIN:</strong> <?= sanitize($purch['kgstno'] ?? '') ?></p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Line Items</div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>#</th><th>Item</th><th>Color</th><th>Size</th><th class="text-right">Qty</th>
                    <th class="text-right">Rate</th><th class="text-right">Disc%</th><th class="text-right">Amount</th></tr></thead>
                <tbody>
                <?php $subtotal = 0; foreach ($details as $i => $d): $subtotal += $d['amount'] ?? 0; ?>
                    <tr>
                        <td><?= $d['sno'] ?? ($i + 1) ?></td>
                        <td><?= sanitize($d['itemname'] ?? $d['code']) ?></td>
                        <td><?= sanitize($d['color'] ?? '') ?></td>
                        <td><?= sanitize($d['size'] ?? '') ?></td>
                        <td class="text-right"><?= number_format($d['qty'] ?? 0, 3) ?></td>
                        <td class="text-right"><?= formatCurrency($d['rate'] ?? 0) ?></td>
                        <td class="text-right"><?= number_format($d['discperc'] ?? 0, 2) ?>%</td>
                        <td class="text-right"><?= formatCurrency($d['amount'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="7" class="text-right"><strong>Subtotal</strong></td><td class="text-right"><strong><?= formatCurrency($subtotal) ?></strong></td></tr>
                    <?php if ($purch['sgst'] || $purch['cgst']): ?>
                    <tr><td colspan="7" class="text-right">SGST / CGST</td><td class="text-right"><?= formatCurrency($purch['sgst'] ?? 0) ?> / <?= formatCurrency($purch['cgst'] ?? 0) ?></td></tr>
                    <?php endif; ?>
                    <tr style="font-weight:bold;background:#eee">
                        <td colspan="7" class="text-right">Net Amount</td>
                        <td class="text-right"><?= formatCurrency($purch['netamt'] ?: $purch['billamt']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
