<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Reports';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$fromDt = $from . ' 00:00:00';
$toDt = $to . ' 23:59:59';

function fetch_all(string $sql, array $params): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$summary = fetch_all(
    'SELECT COUNT(*) transactions, COALESCE(SUM(subtotal),0) gross, COALESCE(SUM(discount_amount),0) discounts, COALESCE(SUM(total_amount),0) net
     FROM sales WHERE sale_date BETWEEN ? AND ?',
    [$fromDt, $toDt]
)[0];
$daily = fetch_all('SELECT DATE(sale_date) label, SUM(total_amount) total FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY DATE(sale_date) ORDER BY label', [$fromDt, $toDt]);
$weekly = fetch_all('SELECT YEARWEEK(sale_date, 1) label, SUM(total_amount) total FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY YEARWEEK(sale_date, 1)', [$fromDt, $toDt]);
$monthly = fetch_all('SELECT DATE_FORMAT(sale_date, "%Y-%m") label, SUM(total_amount) total FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY DATE_FORMAT(sale_date, "%Y-%m")', [$fromDt, $toDt]);
$payments = fetch_all('SELECT payment_method label, COUNT(*) count, SUM(total_amount) total FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY payment_method', [$fromDt, $toDt]);
$categories = fetch_all('SELECT c.category_name label, SUM(si.subtotal) total FROM sale_items si JOIN sales s ON s.sale_id=si.sale_id JOIN menu_items m ON m.item_id=si.item_id JOIN categories c ON c.category_id=m.category_id WHERE s.sale_date BETWEEN ? AND ? GROUP BY c.category_id ORDER BY total DESC', [$fromDt, $toDt]);
$items = fetch_all('SELECT m.item_name label, SUM(si.quantity) qty, SUM(si.subtotal) total FROM sale_items si JOIN sales s ON s.sale_id=si.sale_id JOIN menu_items m ON m.item_id=si.item_id WHERE s.sale_date BETWEEN ? AND ? GROUP BY m.item_id ORDER BY qty DESC LIMIT 10', [$fromDt, $toDt]);
$discounts = fetch_all('SELECT COALESCE(discount_type, "None") label, SUM(discount_amount) total FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY discount_type ORDER BY total DESC', [$fromDt, $toDt]);

include __DIR__ . '/../app/layout/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0">Reports</h1>
    <form class="d-flex gap-2">
        <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
        <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
        <button class="btn btn-outline-dark">Apply</button>
        <a class="btn btn-dark" href="api/export_report.php?from=<?= e($from) ?>&to=<?= e($to) ?>">Export CSV</a>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted">Transactions</div><div class="h4"><?= number_format((int)$summary['transactions']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted">Gross Sales</div><div class="h4"><?= money($summary['gross']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted">Discounts</div><div class="h4"><?= money($summary['discounts']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted">Net Revenue</div><div class="h4"><?= money($summary['net']) ?></div></div></div>
</div>

<?php
$blocks = [
    'Daily Sales Report' => [$daily, ['label' => 'Date', 'total' => 'Total']],
    'Weekly Sales Report' => [$weekly, ['label' => 'Year Week', 'total' => 'Total']],
    'Monthly Sales Report' => [$monthly, ['label' => 'Month', 'total' => 'Total']],
    'Sales by Payment Method' => [$payments, ['label' => 'Payment', 'count' => 'Transactions', 'total' => 'Total']],
    'Sales by Category' => [$categories, ['label' => 'Category', 'total' => 'Total']],
    'Most Sold Items' => [$items, ['label' => 'Item', 'qty' => 'Qty', 'total' => 'Total']],
    'Total Discounts Given' => [$discounts, ['label' => 'Discount Type', 'total' => 'Total']],
];
?>
<div class="row g-3">
<?php foreach ($blocks as $title => [$rows, $cols]): ?>
    <div class="col-lg-6">
        <div class="app-panel p-3 h-100">
            <h2 class="h5"><?= $title ?></h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><?php foreach ($cols as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                        <?php foreach ($cols as $key => $label): ?>
                            <td><?= str_contains($key, 'total') ? money($row[$key]) : e((string)$row[$key]) ?></td>
                        <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
