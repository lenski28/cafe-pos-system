<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'User Management';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'save') {
        if (post('user_id')) {
            $params = [post('full_name'), post('email'), post('role'), post('status')];
            $sql = 'UPDATE users SET full_name=?, email=?, role=?, status=?';
            if (post('password')) {
                $sql .= ', password_hash=?';
                $params[] = password_hash((string) post('password'), PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE user_id=?';
            $params[] = post('user_id');
            db()->prepare($sql)->execute($params);
        } else {
            db()->prepare('INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)')
                ->execute([post('full_name'), post('email'), password_hash((string) post('password'), PASSWORD_DEFAULT), post('role'), post('status')]);
        }
        audit('SAVE_USER', (string) post('email'));
    }
    header('Location: users.php');
    exit;
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}
$users = db()->query('SELECT user_id, full_name, email, role, status, created_at FROM users ORDER BY full_name')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<h1 class="h3 mb-4">User Management</h1>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="app-panel p-3">
            <h2 class="h5"><?= $edit ? 'Edit User' : 'Add User' ?></h2>
            <form method="post" class="vstack gap-3">
                <input type="hidden" name="action" value="save"><input type="hidden" name="user_id" value="<?= e($edit['user_id'] ?? '') ?>">
                <input class="form-control" name="full_name" placeholder="Full name" value="<?= e($edit['full_name'] ?? '') ?>" required>
                <input class="form-control" type="email" name="email" placeholder="Email" value="<?= e($edit['email'] ?? '') ?>" required>
                <input class="form-control" type="password" name="password" placeholder="<?= $edit ? 'New password optional' : 'Password' ?>" <?= $edit ? '' : 'required' ?>>
                <select class="form-select" name="role"><option>Admin</option><option <?= ($edit['role'] ?? '') === 'Cashier' ? 'selected' : '' ?>>Cashier</option></select>
                <select class="form-select" name="status"><option>Active</option><option <?= ($edit['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select>
                <button class="btn btn-dark">Save User</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-panel p-3 table-responsive">
            <table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($users as $u): ?>
                <tr><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['status']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$u['user_id'] ?>">Edit</a></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
