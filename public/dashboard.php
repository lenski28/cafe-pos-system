<?php
require_once __DIR__ . '/../app/DashboardService.php';
require_login();
$pageTitle = 'Dashboard';
$stats = DashboardService::today();
$lowStock = db()->query('SELECT item_name, stock_quantity FROM menu_items WHERE stock_quantity <= ' . LOW_STOCK_LIMIT . ' ORDER BY stock_quantity ASC LIMIT 8')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Today: <?= date('F d, Y') ?></p>
    </div>
    <a href="pos.php" class="btn btn-dark"><i class="bi bi-cart-plus"></i> New Sale</a>
</div>

<div class="row g-3" id="dashboardCards">
    <?php
    $cards = [
        ['Starting Cash', 'starting_cash', 'bi-wallet2'],
        ['Total Sales Today', 'total_sales', 'bi-graph-up-arrow'],
        ['Net Sales Today', 'net_sales', 'bi-cash-coin'],
        ['Total Transactions Today', 'transactions', 'bi-receipt'],
        ['Total Items Sold Today', 'items_sold', 'bi-bag-check'],
        ['Total Discounts Today', 'discounts', 'bi-percent'],
        ['Cash on Hand', 'cash_on_hand', 'bi-safe'],
        ['Available Menu Items', 'available_items', 'bi-cup-hot'],
    ];
    foreach ($cards as [$label, $key, $icon]):
        $isMoney = !in_array($key, ['transactions', 'items_sold', 'available_items'], true);
    ?>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small"><?= $label ?></div>
                    <div class="h4 mt-2 mb-0" data-stat="<?= $key ?>"><?= $isMoney ? money($stats[$key]) : number_format($stats[$key]) ?></div>
                </div>
                <span class="stat-icon"><i class="bi <?= $icon ?>"></i></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mt-2">
    <div class="col-lg-7">
        <div class="app-panel p-3">
            <h2 class="h5">Low Stock Alerts</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Item</th><th class="text-end">Stock</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStock as $item): ?>
                        <tr><td><?= e($item['item_name']) ?></td><td class="text-end <?= (int)$item['stock_quantity'] <= 0 ? 'out-stock' : 'low-stock' ?>"><?= (int)$item['stock_quantity'] ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$lowStock): ?><tr><td colspan="2" class="text-muted">No low stock items.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="app-panel p-3">
            <h2 class="h5">Cash Summary</h2>
            <div class="vstack gap-2">
                <div class="d-flex justify-content-between"><span>Starting Cash</span><strong><?= money($stats['starting_cash']) ?></strong></div>
                <div class="d-flex justify-content-between"><span>Cash Sales</span><strong><?= money($stats['cash_on_hand'] - $stats['starting_cash']) ?></strong></div>
                <div class="d-flex justify-content-between border-top pt-2"><span>Cash on Hand</span><strong><?= money($stats['cash_on_hand']) ?></strong></div>
            </div>
        </div>
    </div>
</div>
<script>
setInterval(async () => {
    const res = await fetch('api/dashboard.php');
    const data = await res.json();
    Object.entries(data.stats).forEach(([key, value]) => {
        const el = document.querySelector(`[data-stat="${key}"]`);
        if (!el) return;
        el.textContent = ['transactions', 'items_sold', 'available_items'].includes(key)
            ? Number(value).toLocaleString()
            : peso(value);
    });
}, 15000);
</script>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
