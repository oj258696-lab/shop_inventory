<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Products';
$pdo = getPDO();

$search = trim($_GET['q'] ?? '');
$params = [];
$sql = 'SELECT * FROM products WHERE 1=1';
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR sku LIKE ? OR category LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Product List</h1>
        <a href="product_create.php" class="btn btn-primary">+ Add Product</a>
    </div>

    <form method="get" class="filter-bar mb-2">
        <div class="form-group" style="flex:1; min-width:200px;">
            <input type="text" name="q" class="form-control" placeholder="Search by name, SKU or category…"
                   value="<?= e($search) ?>">
        </div>
        <button type="submit" class="btn btn-outline">Search</button>
        <?php if ($search): ?>
            <a href="product_list.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($products)): ?>
        <div class="empty-state">No products found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>SKU</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th class="text-right">Cost</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Qty on Hand</th>
                    <th class="text-right">Reorder Level</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= e($p['sku']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category'] ?? '—') ?></td>
                        <td class="text-right"><?= money($p['unit_cost']) ?></td>
                        <td class="text-right"><?= money($p['selling_price']) ?></td>
                        <td class="text-right">
                            <?php if ((int)$p['quantity_on_hand'] <= (int)$p['reorder_level']): ?>
                                <span class="badge badge-danger"><?= (int)$p['quantity_on_hand'] ?></span>
                            <?php else: ?>
                                <?= (int)$p['quantity_on_hand'] ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?= (int)$p['reorder_level'] ?></td>
                        <td>
                            <?php if ($p['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-muted">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="product_edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                            <a href="product_delete.php?id=<?= (int)$p['id'] ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Are you sure you want to deactivate/delete this product?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>