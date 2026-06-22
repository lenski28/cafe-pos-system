<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Menu Management';

function upload_menu_image(): ?string
{
    if (empty($_FILES['image']['name'])) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $type = mime_content_type($_FILES['image']['tmp_name']);
    if (!isset($allowed[$type])) {
        return null;
    }
    $name = uniqid('menu_', true) . '.' . $allowed[$type];
    $target = __DIR__ . '/uploads/menu/' . $name;
    move_uploaded_file($_FILES['image']['tmp_name'], $target);
    return 'uploads/menu/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $image = upload_menu_image();
    if (post('action') === 'save') {
        if (post('item_id')) {
            $sql = 'UPDATE menu_items SET category_id=?, item_code=?, item_name=?, description=?, price=?, stock_quantity=?, status=?' . ($image ? ', image=?' : '') . ' WHERE item_id=?';
            $params = [post('category_id'), post('item_code'), post('item_name'), post('description'), post('price'), post('stock_quantity'), post('status')];
            if ($image) {
                $params[] = $image;
            }
            $params[] = post('item_id');
            db()->prepare($sql)->execute($params);
            audit('UPDATE_MENU_ITEM', (string) post('item_name'));
        } else {
            $stmt = db()->prepare('INSERT INTO menu_items (category_id, item_code, item_name, description, price, image, stock_quantity, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([post('category_id'), post('item_code'), post('item_name'), post('description'), post('price'), $image, post('stock_quantity'), post('status')]);
            audit('CREATE_MENU_ITEM', (string) post('item_name'));
        }
    }
    if (post('action') === 'delete') {
        db()->prepare('DELETE FROM menu_items WHERE item_id = ?')->execute([post('item_id')]);
        audit('DELETE_MENU_ITEM', (string) post('item_id'));
    }
    header('Location: menu.php');
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM menu_items WHERE item_id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}
$categories = db()->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$where = [];
$params = [];
if (!empty($_GET['q'])) {
    $where[] = '(m.item_name LIKE ? OR m.item_code LIKE ?)';
    $params[] = '%' . $_GET['q'] . '%';
    $params[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['category_id'])) {
    $where[] = 'm.category_id = ?';
    $params[] = $_GET['category_id'];
}
$sql = 'SELECT m.*, c.category_name FROM menu_items m JOIN categories c ON c.category_id = m.category_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY m.item_name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<h1 class="h3 mb-4">Menu Management</h1>
<div class="row g-3">
    <div class="col-xl-4">
        <div class="app-panel p-3">
            <h2 class="h5"><?= $edit ? 'Edit Menu Item' : 'Add Menu Item' ?></h2>
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="item_id" value="<?= e($edit['item_id'] ?? '') ?>">
                <div class="col-md-6"><label class="form-label">Code</label><input class="form-control" name="item_code" value="<?= e($edit['item_code'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Category</label><select class="form-select" name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (int)($edit['category_id'] ?? 0) === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="item_name" value="<?= e($edit['item_name'] ?? '') ?>" required></div>
                <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Price</label><input class="form-control" type="number" min="0" step="0.01" name="price" value="<?= e($edit['price'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Stock</label><input class="form-control" type="number" min="0" name="stock_quantity" value="<?= e($edit['stock_quantity'] ?? '0') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option>Available</option><option <?= ($edit['status'] ?? '') === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option></select></div>
                <div class="col-md-6"><label class="form-label">Image</label><input class="form-control" type="file" name="image" accept="image/*"></div>
                <div class="col-12"><button class="btn btn-dark w-100" type="submit">Save Item</button></div>
            </form>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="app-panel p-3">
            <form class="row g-2 mb-3">
                <div class="col-md-5"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search item or code"></div>
                <div class="col-md-4"><select class="form-select" name="category_id"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (string)($_GET['category_id'] ?? '') === (string)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3"><button class="btn btn-outline-dark w-100">Filter</button></div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= e($item['item_name']) ?></strong><div class="small text-muted"><?= e($item['item_code']) ?></div></td>
                        <td><?= e($item['category_name']) ?></td>
                        <td><?= money($item['price']) ?></td>
                        <td class="<?= (int)$item['stock_quantity'] <= 0 ? 'out-stock' : ((int)$item['stock_quantity'] <= LOW_STOCK_LIMIT ? 'low-stock' : '') ?>"><?= (int)$item['stock_quantity'] ?></td>
                        <td><?= e($item['status']) ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$item['item_id'] ?>">Edit</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this item?')">
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../app/layout/footer.php'; ?>
