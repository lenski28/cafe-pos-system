<?php
require_once __DIR__ . '/../app/DashboardService.php';
require_login();
$pageTitle = 'Cash Management';
$shift = active_shift();
$message = '';
$stats = DashboardService::today();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'start_shift') {
        $stmt = db()->prepare('INSERT INTO cash_shifts (user_id, starting_cash, shift_date, started_at) VALUES (?, ?, CURDATE(), NOW())');
        $stmt->execute([current_user()['user_id'], (float) post('starting_cash')]);
        audit('START_SHIFT', 'Starting cash: ' . post('starting_cash'));
        header('Location: cash.php');
        exit;
    }
    if (post('action') === 'reconcile' && $shift) {
        $counted = (float) post('counted_cash');
        $expected = (float) post('expected_cash');
        $stmt = db()->prepare('INSERT INTO cash_reconciliations (shift_id, expected_cash, counted_cash, difference_amount, notes, reconciled_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$shift['shift_id'], $expected, $counted, $counted - $expected, post('notes')]);
        db()->prepare('UPDATE cash_shifts SET status = "Closed", ended_at = NOW() WHERE shift_id = ?')->execute([$shift['shift_id']]);
        audit('END_SHIFT', 'Counted cash: ' . $counted);
        header('Location: cash.php');
        exit;
    }
}

$recons = db()->query('SELECT cr.*, cs.shift_date, u.full_name FROM cash_reconciliations cr JOIN cash_shifts cs ON cs.shift_id = cr.shift_id JOIN users u ON u.user_id = cs.user_id ORDER BY cr.reconciled_at DESC LIMIT 20')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Cash Management</h1>
        <p class="text-muted mb-0"><?= date('F d, Y h:i A') ?></p>
    </div>
</div>

<?php if (!$shift || $shift['status'] === 'Closed'): ?>
<div class="app-panel p-4 mb-4">
    <h2 class="h5">Start Shift</h2>
    <form method="post" class="row g-3 align-items-end">
        <input type="hidden" name="action" value="start_shift">
        <div class="col-md-4">
            <label class="form-label">Starting Cash</label>
            <input class="form-control" type="number" min="0" step="0.01" name="starting_cash" required>
        </div>
        <div class="col-md-3">
            <button class="btn btn-dark w-100" type="submit">Open Shift</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-4"><div class="stat-card p-3"><div class="text-muted">Starting Cash</div><div class="h4"><?= money($stats['starting_cash']) ?></div></div></div>
    <div class="col-md-4"><div class="stat-card p-3"><div class="text-muted">Total Cash Sales</div><div class="h4"><?= money($stats['cash_on_hand'] - $stats['starting_cash']) ?></div></div></div>
    <div class="col-md-4"><div class="stat-card p-3"><div class="text-muted">Cash on Hand</div><div class="h4"><?= money($stats['cash_on_hand']) ?></div></div></div>
</div>

<?php if ($shift && $shift['status'] === 'Open'): ?>
<div class="app-panel p-4 mt-4">
    <h2 class="h5">End-of-Day Reconciliation</h2>
    <form method="post" class="row g-3">
        <input type="hidden" name="action" value="reconcile">
        <input type="hidden" name="expected_cash" value="<?= e((string)$stats['cash_on_hand']) ?>">
        <div class="col-md-3">
            <label class="form-label">Expected Cash</label>
            <input class="form-control" value="<?= money($stats['cash_on_hand']) ?>" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label">Counted Cash</label>
            <input class="form-control" type="number" min="0" step="0.01" name="counted_cash" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Notes</label>
            <input class="form-control" name="notes">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-warning w-100" type="submit">Close Shift</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="app-panel p-3 mt-4">
    <h2 class="h5">Reconciliation History</h2>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Date</th><th>Cashier</th><th>Expected</th><th>Counted</th><th>Difference</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($recons as $r): ?>
                <tr>
                    <td><?= e($r['reconciled_at']) ?></td><td><?= e($r['full_name']) ?></td>
                    <td><?= money($r['expected_cash']) ?></td><td><?= money($r['counted_cash']) ?></td><td><?= money($r['difference_amount']) ?></td><td><?= e($r['notes']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
