<?php
require_once __DIR__ . '/../app/ReceiptService.php';
require_login();
$pageTitle = 'Receipt History';

$where = [];
$params = [];
if (!empty($_GET['q'])) {
    $where[] = '(s.transaction_number LIKE ? OR r.receipt_number LIKE ?)';
    $params[] = '%' . $_GET['q'] . '%';
    $params[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['date'])) {
    $where[] = 'DATE(s.sale_date) = ?';
    $params[] = $_GET['date'];
}
$sql = 'SELECT s.*, r.receipt_number FROM sales s LEFT JOIN receipts r ON r.sale_id = s.sale_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.sale_date DESC LIMIT 200';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

$receiptHtml = '';
if (isset($_GET['print'])) {
    $receiptHtml = ReceiptService::render((int) $_GET['print'], $_GET['paper'] ?? '80');
    db()->prepare('UPDATE receipts SET printed_at = NOW() WHERE sale_id = ?')->execute([$_GET['print']]);
}
include __DIR__ . '/../app/layout/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <h1 class="h3 mb-0">Receipt History</h1>
    <form class="d-flex gap-2">
        <input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Transaction or receipt no.">
        <input class="form-control" type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>">
        <button class="btn btn-outline-dark">Search</button>
    </form>
</div>

<div class="app-panel p-3 no-print">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Date</th><th>Transaction</th><th>Receipt</th><th>Cashier</th><th>Payment</th><th>Total</th><th class="text-end">Reprint</th></tr></thead>
            <tbody>
            <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><?= e($sale['sale_date']) ?></td><td><?= e($sale['transaction_number']) ?></td><td><?= e($sale['receipt_number']) ?></td>
                    <td><?= e($sale['cashier_name']) ?></td><td><?= e($sale['payment_method']) ?></td><td><?= money($sale['total_amount']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-dark" href="?print=<?= (int)$sale['sale_id'] ?>&paper=80">80mm</a>
                        <a class="btn btn-sm btn-outline-secondary" href="?print=<?= (int)$sale['sale_id'] ?>&paper=58">58mm</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($receiptHtml): ?>
<div class="print-area mt-4" id="receiptArea"><?= $receiptHtml ?></div>
<div class="text-center mt-3 no-print"><button class="btn btn-dark" onclick="window.print()">Print Receipt</button></div>
<script>setTimeout(() => window.print(), 400);</script>
<?php endif; ?>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
