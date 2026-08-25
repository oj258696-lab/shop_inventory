<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Edit Product';
$pdo = getPDO();
$errors = [];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Invalid product ID.');
    header('Location: product_list.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    header('Location: product_list.php');
    exit;
}

$data = $product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id' => $id,
        'sku' => trim($_POST['sku'] ?? ''),
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'category' => trim($_POST['category'] ?? ''),
        'unit_cost' => trim($_POST['unit_cost'] ?? '0'),
        'selling_price' => trim($_POST['selling_price'] ?? '0'),
        'reorder_level' => trim($_POST['reorder_level'] ?? '5'),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'quantity_on_hand' => $product['quantity_on_hand'],
    ];

    if ($data['sku'] === '') $errors[] = 'SKU is required.';
    if ($data['name'] === '') $errors[] = 'Product name is required.';
    if (!is_numeric($data['unit_cost']) || (float)$data['unit_cost'] < 0)
        $errors[] = 'Unit cost must be a non-negative number.';
    if (!is_numeric($data['selling_price']) || (float)$data['selling_price'] < 0)
        $errors[] = 'Selling price must be a non-negative number.';
    if (!ctype_digit((string)$data['reorder_level']) && $data['reorder_level'] !== '0')
        $errors[] = 'Reorder level must be a whole number ≥ 0.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM products WHERE sku = ? AND id != ?');
        $check->execute([$data['sku'], $id]);
        if ($check->fetch()) $errors[] = 'SKU already exists for another product.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE products SET
                sku = ?, name = ?, description = ?, category = ?,
                unit_cost = ?, selling_price = ?, reorder_level = ?, is_active = ?
             WHERE id = ?'
        );
        $upd->execute([
            $data['sku'], $data['name'],
            $data['description'] ?: null, $data['category'] ?: null,
            (float)$data['unit_cost'], (float)$data['selling_price'],
            (int)$data['reorder_level'], (int)$data['is_active'], $id,
        ]);
        flash('success', 'Product updated successfully.');
        header('Location: product_list.php');
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Edit Product</h1>
        <a href="product_list.php" class="btn btn-outline">← Back to list</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul style="margin-left:1.2rem;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="product_edit.php">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="sku">SKU *</label>
                <input type="text" id="sku" name="sku" class="form-control" required value="<?= e($data['sku']) ?>">
            </div>
            <div class="form-group">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" class="form-control" required value="<?= e($data['name']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="3"><?= e($data['description'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" class="form-control" value="<?= e($data['category'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="reorder_level">Reorder Level</label>
                <input type="number" id="reorder_level" name="reorder_level" class="form-control" min="0" value="<?= e($data['reorder_level']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="unit_cost">Unit Cost</label>
                <input type="number" id="unit_cost" name="unit_cost" class="form-control" step="0.01" min="0" value="<?= e($data['unit_cost']) ?>">
            </div>
            <div class="form-group">
                <label for="selling_price">Selling Price *</label>
                <input type="number" id="selling_price" name="selling_price" class="form-control" step="0.01" min="0" required value="<?= e($data['selling_price']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Current Quantity on Hand</label>
                <input type="text" class="form-control" value="<?= (int)$data['quantity_on_hand'] ?>" disabled>
                <small class="text-muted">Quantity is changed only via sales or stock adjustments.</small>
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:0.5rem; margin-top:1.6rem;">
                    <input type="checkbox" name="is_active" value="1" <?= !empty($data['is_active']) ? 'checked' : '' ?>>
                    Active product
                </label>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Product</button>
            <a href="product_list.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>