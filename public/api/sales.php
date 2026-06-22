<?php
require_once __DIR__ . '/../../app/ReceiptService.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Invalid request'], 405);
}

$shift = active_shift();
if (!$shift || $shift['status'] !== 'Open') {
    json_response(['ok' => false, 'message' => 'Open a cash shift first.'], 422);
}

$items = json_decode((string) post('items', '[]'), true);
if (!$items) {
    json_response(['ok' => false, 'message' => 'Cart is empty.'], 422);
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $dbItems = [];
    $serverSubtotal = 0.0;
    foreach ($items as $item) {
        $stmt = $pdo->prepare('SELECT item_name, price, stock_quantity, status FROM menu_items WHERE item_id = ? FOR UPDATE');
        $stmt->execute([$item['id']]);
        $dbItem = $stmt->fetch();
        if (!$dbItem || $dbItem['status'] !== 'Available' || (int)$dbItem['stock_quantity'] < (int)$item['qty']) {
            throw new RuntimeException('Insufficient stock for ' . ($dbItem['item_name'] ?? 'item'));
        }
        $dbItems[(int)$item['id']] = $dbItem;
        $serverSubtotal += (float)$dbItem['price'] * (int)$item['qty'];
    }

    $discountType = (string) post('discount_type', '');
    $discountValue = (float) post('discount_value', 0);
    $rates = ['Senior Citizen' => 20, 'PWD' => 20, 'Student' => 10, 'Employee' => 15, 'Promo Discount' => 10];
    $serverDiscount = 0.0;
    if (isset($rates[$discountType])) {
        $serverDiscount = $serverSubtotal * $rates[$discountType] / 100;
    } elseif ($discountType === 'Custom % Discount') {
        $serverDiscount = $serverSubtotal * max(0, $discountValue) / 100;
    } elseif ($discountType === 'Fixed Amount Discount') {
        $serverDiscount = max(0, $discountValue);
    }
    $serverDiscount = min($serverDiscount, $serverSubtotal);
    $serverTotal = $serverSubtotal - $serverDiscount;
    if ((float) post('amount_paid') < $serverTotal) {
        throw new RuntimeException('Payment is insufficient.');
    }
    $change = max(0, (float) post('amount_paid') - $serverTotal);

    $txn = generate_transaction_number($pdo);
    $stmt = $pdo->prepare(
        'INSERT INTO sales (transaction_number, subtotal, discount_type, discount_amount, total_amount, payment_method, payment_reference, amount_paid, change_amount, cashier_name, sale_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
    );
    $stmt->execute([
        $txn,
        $serverSubtotal,
        $discountType ?: null,
        $serverDiscount,
        $serverTotal,
        post('payment_method'),
        post('payment_method') === 'Split' ? (post('split_method') . ':' . post('split_reference')) : (post('payment_reference') ?: null),
        post('amount_paid'),
        $change,
        current_user()['full_name'],
        current_user()['user_id'],
    ]);
    $saleId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare('INSERT INTO sale_items (sale_id, item_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)');
    $deduct = $pdo->prepare('UPDATE menu_items SET stock_quantity = stock_quantity - ?, status = IF(stock_quantity - ? <= 0, "Unavailable", status) WHERE item_id = ?');
    foreach ($items as $item) {
        $price = (float) $dbItems[(int)$item['id']]['price'];
        $line = $price * (int)$item['qty'];
        $insertItem->execute([$saleId, $item['id'], $item['qty'], $price, $line]);
        $deduct->execute([$item['qty'], $item['qty'], $item['id']]);
    }
    $paymentStmt = $pdo->prepare('INSERT INTO receipt_payments (sale_id, payment_method, amount, reference_number) VALUES (?, ?, ?, ?)');
    if (post('payment_method') === 'Split') {
        if ((float) post('split_cash') > 0) {
            $paymentStmt->execute([$saleId, 'Cash', post('split_cash'), null]);
        }
        if ((float) post('split_digital') > 0) {
            $paymentStmt->execute([$saleId, post('split_method'), post('split_digital'), post('split_reference')]);
        }
    } else {
        $paymentStmt->execute([$saleId, post('payment_method'), post('amount_paid'), post('payment_reference') ?: null]);
    }
    $pdo->commit();

    $receiptHtml = ReceiptService::render($saleId);
    audit('CREATE_SALE', $txn);
    json_response(['ok' => true, 'sale_id' => $saleId, 'transaction_number' => $txn, 'receipt_html' => $receiptHtml]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'message' => $e->getMessage()], 422);
}
