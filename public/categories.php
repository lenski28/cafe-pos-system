<?php
require_once __DIR__ . '/../app/helpers.php';
require_admin();
$pageTitle = 'Category Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'save') {
        if (post('category_id')) {
            $stmt = db()->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
            $stmt->execute([post('category_name'), post('description'), post('category_id')]);
            audit('UPDATE_CATEGORY', (string) post('category_name'));
        } else {
            $stmt = db()->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
            $stmt->execute([post('category_name'), post('description')]);
            audit('CREATE_CATEGORY', (string) post('category_name'));
        }
    }
    if ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM categories WHERE category_id = ?');
        $stmt->execute([post('category_id')]);
        audit('DELETE_CATEGORY', (string) post('category_id'));
    }
    header('Location: categories.php');
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE category_id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}
$categories = db()->query('SELECT c.*, COUNT(m.item_id) item_count FROM categories c LEFT JOIN menu_items m ON m.category_id = c.category_id GROUP BY c.category_id ORDER BY c.category_name')->fetchAll();
include __DIR__ . '/../app/layout/header.php';
?>
<h1 class="h3 mb-4">Category Management</h1>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="app-panel p-3">
            <h2 class="h5"><?= $edit ? 'Edit Category' : 'Add Category' ?></h2>
            <form method="post" class="vstack gap-3">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="category_id" value="<?= e($edit['category_id'] ?? '') ?>">
                <div>
                    <label class="form-label">Category Name</label>
                    <input class="form-control" name="category_name" value="<?= e($edit['category_name'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea>
                </div>
                <button class="btn btn-dark" type="submit">Save Category</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="categories.php">Cancel</a><?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-panel p-3">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Name</th><th>Description</th><th>Items</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= e($category['category_name']) ?></td>
                            <td><?= e($category['description']) ?></td>
                            <td><?= (int) $category['item_count'] ?></td>
                            <td><?= e($category['created_at']) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$category['category_id'] ?>">Edit</a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= (int)$category['category_id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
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
