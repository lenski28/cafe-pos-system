<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

final class ReceiptService
{
    public static function render(int $saleId, string $paper = '80'): string
    {
        $pdo = db();
        $saleStmt = $pdo->prepare('SELECT * FROM sales WHERE sale_id = ?');
        $saleStmt->execute([$saleId]);
        $sale = $saleStmt->fetch();

        $itemsStmt = $pdo->prepare('SELECT si.*, m.item_name FROM sale_items si JOIN menu_items m ON m.item_id = si.item_id WHERE si.sale_id = ?');
        $itemsStmt->execute([$saleId]);
        $items = $itemsStmt->fetchAll();

        $receiptNo = 'RCPT-' . date('Ymd') . '-' . str_pad((string) $saleId, 4, '0', STR_PAD_LEFT);
        $qrPayload = $sale['transaction_number'] . '|' . $sale['total_amount'] . '|' . $sale['sale_date'];
        $barcode = '*' . $sale['transaction_number'] . '*';

        ob_start();
        ?>
        <div class="receipt-paper <?= $paper === '58' ? 'receipt-58' : '' ?>">
            <div class="text-center">
                <img src="<?= STORE_LOGO ?>" alt="" width="46" height="46">
                <div><strong><?= STORE_NAME ?></strong></div>
                <div><?= STORE_ADDRESS ?></div>
                <div><?= STORE_CONTACT ?></div>
            </div>
            <hr>
            <div>Receipt No: <?= e($receiptNo) ?></div>
            <div>Transaction: <?= e($sale['transaction_number']) ?></div>
            <div>Cashier: <?= e($sale['cashier_name']) ?></div>
            <div>Date: <?= e($sale['sale_date']) ?></div>
            <hr>
            <?php foreach ($items as $item): ?>
                <div><?= e($item['item_name']) ?></div>
                <div class="d-flex justify-content-between">
                    <span><?= (int)$item['quantity'] ?> x <?= number_format((float)$item['price'], 2) ?></span>
                    <span><?= number_format((float)$item['subtotal'], 2) ?></span>
                </div>
            <?php endforeach; ?>
            <hr>
            <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= number_format((float)$sale['subtotal'], 2) ?></span></div>
            <div class="d-flex justify-content-between"><span>Discount <?= e($sale['discount_type'] ?: '-') ?></span><span><?= number_format((float)$sale['discount_amount'], 2) ?></span></div>
            <div class="d-flex justify-content-between"><strong>Total</strong><strong><?= number_format((float)$sale['total_amount'], 2) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Payment</span><span><?= e($sale['payment_method']) ?></span></div>
            <?php if ($sale['payment_reference']): ?><div>Ref: <?= e($sale['payment_reference']) ?></div><?php endif; ?>
            <div class="d-flex justify-content-between"><span>Paid</span><span><?= number_format((float)$sale['amount_paid'], 2) ?></span></div>
            <div class="d-flex justify-content-between"><span>Change</span><span><?= number_format((float)$sale['change_amount'], 2) ?></span></div>
            <hr>
            <div class="text-center">
                <div class="barcode-text"><?= e($barcode) ?></div>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=<?= urlencode($qrPayload) ?>" alt="QR">
                <div>Thank you. Please come again.</div>
            </div>
        </div>
        <?php
        $html = trim((string) ob_get_clean());

        $stmt = $pdo->prepare(
            'INSERT INTO receipts (sale_id, receipt_number, receipt_html, qr_payload, barcode_value)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE receipt_html = VALUES(receipt_html), qr_payload = VALUES(qr_payload), barcode_value = VALUES(barcode_value)'
        );
        $stmt->execute([$saleId, $receiptNo, $html, $qrPayload, $sale['transaction_number']]);

        return $html;
    }
}
