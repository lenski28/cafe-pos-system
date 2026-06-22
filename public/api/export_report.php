<?php
require_once __DIR__ . '/../../app/helpers.php';
require_admin();
$from = ($_GET['from'] ?? date('Y-m-01')) . ' 00:00:00';
$to = ($_GET['to'] ?? date('Y-m-d')) . ' 23:59:59';
$stmt = db()->prepare('SELECT transaction_number, sale_date, cashier_name, subtotal, discount_type, discount_amount, total_amount, payment_method, amount_paid, change_amount FROM sales WHERE sale_date BETWEEN ? AND ? ORDER BY sale_date');
$stmt->execute([$from, $to]);
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales-report.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Transaction', 'Date', 'Cashier', 'Subtotal', 'Discount Type', 'Discount', 'Total', 'Payment', 'Paid', 'Change']);
foreach ($stmt as $row) {
    fputcsv($out, $row);
}
fclose($out);
