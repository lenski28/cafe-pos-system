<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$pageTitle = 'POS';
$shift = active_shift();
$categories = db()->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$items = db()->query('SELECT m.*, c.category_name FROM menu_items m JOIN categories c ON c.category_id = m.category_id ORDER BY c.category_name, m.item_name')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<?php if (!$shift || $shift['status'] !== 'Open'): ?>
<div class="alert alert-warning no-print">
    Please open today's shift and enter starting cash before processing sales.
    <a href="cash.php" class="alert-link">Open shift</a>
</div>
<?php endif; ?>
<div class="row g-3 no-print">
    <div class="col-xl-8">
        <div class="app-panel p-3 mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-5"><input id="productSearch" class="form-control" placeholder="Search menu items"></div>
                <div class="col-md-7 d-flex gap-2 flex-wrap">
                    <button class="btn btn-dark btn-sm category-filter" data-category="">All</button>
                    <?php foreach ($categories as $c): ?>
                        <button class="btn btn-outline-dark btn-sm category-filter" data-category="<?= (int)$c['category_id'] ?>"><?= e($c['category_name']) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="row g-3" id="productGrid">
            <?php foreach ($items as $item):
                $available = $item['status'] === 'Available' && (int)$item['stock_quantity'] > 0;
                $img = $item['image'] ?: 'assets/img/logo.svg';
            ?>
            <div class="col-6 col-md-4 col-xxl-3 product-wrap" data-name="<?= e(strtolower($item['item_name'] . ' ' . $item['item_code'])) ?>" data-category="<?= (int)$item['category_id'] ?>">
                <div class="product-card <?= $available ? '' : 'unavailable' ?>" data-item='<?= e(json_encode([
                    'id' => (int)$item['item_id'],
                    'name' => $item['item_name'],
                    'price' => (float)$item['price'],
                    'stock' => (int)$item['stock_quantity']
                ])) ?>'>
                    <img class="product-image" src="<?= e($img) ?>" alt="">
                    <div class="p-2">
                        <div class="fw-semibold"><?= e($item['item_name']) ?></div>
                        <div class="small text-muted"><?= e($item['category_name']) ?></div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <strong><?= money($item['price']) ?></strong>
                            <span class="badge text-bg-<?= $available ? 'success' : 'secondary' ?>"><?= $available ? (int)$item['stock_quantity'] . ' left' : 'Unavailable' ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="app-panel p-3 sticky-xl-top" style="top: 84px">
            <h2 class="h5">Current Order</h2>
            <div class="table-responsive">
                <table class="table table-sm cart-table">
                    <thead><tr><th>Item</th><th>Qty</th><th class="text-end">Total</th><th></th></tr></thead>
                    <tbody id="cartRows"><tr><td colspan="4" class="text-muted">Cart is empty.</td></tr></tbody>
                </table>
            </div>
            <div class="vstack gap-2 border-top pt-3">
                <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="subtotalText">PHP 0.00</strong></div>
                <div class="row g-2">
                    <div class="col-7">
                        <select id="discountType" class="form-select form-select-sm">
                            <option value="">No Discount</option>
                            <option value="Senior Citizen" data-rate="20">Senior Citizen 20%</option>
                            <option value="PWD" data-rate="20">PWD 20%</option>
                            <option value="Student" data-rate="10">Student 10%</option>
                            <option value="Employee" data-rate="15">Employee 15%</option>
                            <option value="Promo Discount" data-rate="10">Promo 10%</option>
                            <option value="Custom % Discount">Custom %</option>
                            <option value="Fixed Amount Discount">Fixed Amount</option>
                        </select>
                    </div>
                    <div class="col-5"><input id="discountValue" class="form-control form-control-sm" type="number" min="0" step="0.01" placeholder="Value"></div>
                </div>
                <div class="d-flex justify-content-between"><span>Discount</span><strong id="discountText">PHP 0.00</strong></div>
                <div class="d-flex justify-content-between fs-5"><span>Total</span><strong id="totalText">PHP 0.00</strong></div>
                <select id="paymentMethod" class="form-select">
                    <option>Cash</option><option>GCash</option><option>Maya</option><option>Debit Card</option><option>Credit Card</option><option>Bank Transfer</option><option>Split</option>
                </select>
                <input id="paymentReference" class="form-control d-none" placeholder="Reference number">
                <div id="splitPanel" class="border rounded p-2 d-none">
                    <div class="row g-2">
                        <div class="col-6"><input id="splitCash" class="form-control form-control-sm" type="number" min="0" step="0.01" placeholder="Cash amount"></div>
                        <div class="col-6"><input id="splitDigital" class="form-control form-control-sm" type="number" min="0" step="0.01" placeholder="Digital amount"></div>
                        <div class="col-6">
                            <select id="splitMethod" class="form-select form-select-sm">
                                <option>GCash</option><option>Maya</option><option>Debit Card</option><option>Credit Card</option><option>Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-6"><input id="splitReference" class="form-control form-control-sm" placeholder="Reference"></div>
                    </div>
                </div>
                <input id="amountPaid" class="form-control" type="number" min="0" step="0.01" placeholder="Amount paid">
                <div class="d-flex justify-content-between"><span>Change</span><strong id="changeText">PHP 0.00</strong></div>
                <button id="checkoutBtn" class="btn btn-dark btn-lg" <?= (!$shift || $shift['status'] !== 'Open') ? 'disabled' : '' ?>><i class="bi bi-check2-circle"></i> Complete Sale</button>
            </div>
        </div>
    </div>
</div>
<div class="print-area d-none" id="receiptArea"></div>
<script src="assets/js/pos.js"></script>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
