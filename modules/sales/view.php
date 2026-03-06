<?php
$pageTitle = 'View Sales Invoice';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$id = $_GET['id'] ?? '';
if (!$id) redirect('modules/sales/invoice.php');

$sale = $db->prepare("SELECT s.*, sm.name as smanname, cl.name as clientfull, cl.addr1, cl.addr2, cl.city, cl.telephone, cl.kgstno
    FROM salesm s LEFT JOIN sman sm ON s.smcode = sm.code LEFT JOIN clients cl ON s.ccode = cl.code WHERE s.slno = ?");
$sale->execute([$id]);
$sale = $sale->fetch();
if (!$sale) { setFlash('danger', 'Invoice not found.'); redirect('modules/sales/invoice.php'); }

$details = $db->prepare("SELECT d.*, i.name as itemname FROM salesd d LEFT JOIN items i ON d.code = i.code WHERE d.slno = ? ORDER BY d.sno");
$details->execute([$id]);
$details = $details->fetchAll();
?>
<div class="page-header">
    <h1>Invoice: <?= sanitize($sale['docno']) ?></h1>
    <div class="btn-group">
        <a href="invoice.php" class="btn btn-primary">Back</a>
        <button class="btn btn-success" onclick="window.print()">Print</button>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">Invoice Details</div>
        <div class="card-body">
            <p><strong>Date:</strong> <?= formatDate($sale['tdate']) ?></p>
            <p><strong>Doc No:</strong> <?= sanitize($sale['docno']) ?></p>
            <p><strong>Salesman:</strong> <?= sanitize($sale['smanname'] ?? $sale['smcode'] ?? 'N/A') ?></p>
            <p><strong>Despatch:</strong> <?= sanitize($sale['despatch'] ?? '') ?></p>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Customer</div>
        <div class="card-body">
            <p><strong>Name:</strong> <?= sanitize($sale['cname']) ?></p>
            <p><strong>Address:</strong> <?= sanitize(($sale['addr1'] ?? '') . ' ' . ($sale['addr2'] ?? '') . ' ' . ($sale['city'] ?? '')) ?></p>
            <p><strong>Phone:</strong> <?= sanitize($sale['telephone'] ?? $sale['cphone'] ?? '') ?></p>
            <p><strong>GSTIN:</strong> <?= sanitize($sale['kgstno'] ?? $sale['ctin'] ?? '') ?></p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Line Items</div>
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>#</th><th>Item</th><th>Color</th><th>Size</th><th class="text-right">Qty</th>
                        <th class="text-right">Rate</th><th class="text-right">Disc%</th><th class="text-right">Amount</th></tr>
                </thead>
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
                    <?php if ($sale['discount']): ?>
                    <tr><td colspan="7" class="text-right">Discount</td><td class="text-right">- <?= formatCurrency($sale['discount']) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($sale['sgst'] || $sale['cgst']): ?>
                    <tr><td colspan="7" class="text-right">SGST</td><td class="text-right"><?= formatCurrency($sale['sgst'] ?? 0) ?></td></tr>
                    <tr><td colspan="7" class="text-right">CGST</td><td class="text-right"><?= formatCurrency($sale['cgst'] ?? 0) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($sale['igst']): ?>
                    <tr><td colspan="7" class="text-right">IGST</td><td class="text-right"><?= formatCurrency($sale['igst']) ?></td></tr>
                    <?php endif; ?>
                    <tr style="font-weight:bold;font-size:1.1rem;background:#eee">
                        <td colspan="7" class="text-right">Net Amount</td>
                        <td class="text-right"><?= formatCurrency($sale['netamt'] ?: $sale['billamt']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
