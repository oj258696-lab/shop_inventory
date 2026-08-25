<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Add Product';
$errors = [];
$pdo = getPDO();

$data = [
    'sku' => '', 'name' => '', 'description' => '', 'category' => '',
    'unit_cost' => '0.00', 'selling_price' => '0.00',
    'quantity_on_hand' => '0', 'reorder_level' => '5',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'sku'              => trim($_POST['sku'] ?? ''),
        'name'             => trim($_POST['name'] ?? ''),
        'description'      => trim($_POST['description'] ?? ''),
        'category'         => trim($_POST['category'] ?? ''),
        'unit_cost'        => trim($_POST['unit_cost'] ?? '0'),
        'selling_price'    => trim($_POST['selling_price'] ?? '0'),
        'quantity_on_hand' => trim($_POST['quantity_on_hand'] ?? '0'),
        'reorder_level'    => trim($_POST['reorder_level'] ?? '5'),
    ];

    if ($data['sku'] === '') $errors[] = 'SKU is required.';
    if ($data['name'] === '') $errors[] = 'Product name is required.';
    if (!is_numeric($data['unit_cost']) || (float)$data['unit_cost'] < 0)
        $errors[] = 'Unit cost must be a non-negative number.';
    if (!is_numeric($data['selling_price']) || (float)$data['selling_price'] < 0)
        $errors[] = 'Selling price must be a non-negative number.';
    if (!ctype_digit((string)$data['quantity_on_hand']) && $data['quantity_on_hand'] !== '0')
        $errors[] = 'Quantity on hand must be a whole number ≥ 0.';
    if (!ctype_digit((string)$data['reorder_level']) && $data['reorder_level'] !== '0')
        $errors[] = 'Reorder level must be a whole number ≥ 0.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
        $check->execute([$data['sku']]);
        if ($check->fetch()) $errors[] = 'SKU already exists. Please choose another.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO products
             (sku, name, description, category, unit_cost, selling_price, quantity_on_hand, reorder_level)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['sku'], $data['name'],
            $data['description'] ?: null, $data['category'] ?: null,
            (float)$data['unit_cost'], (float)$data['selling_price'],
            (int)$data['quantity_on_hand'], (int)$data['reorder_level'],
        ]);

        $productId = (int)$pdo->lastInsertId();
        $qty = (int)$data['quantity_on_hand'];

        if ($qty > 0) {
            $st = $pdo->prepare(
                'INSERT INTO stock_transactions
                 (product_id, transaction_type, quantity_change, quantity_after, reference_type, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $productId, 'ADJUSTMENT', $qty, $qty,
                'initial', 'Initial stock on product creation', $_SESSION['user_id'],
            ]);
        }

        flash('success', 'Product created successfully.');
        header('Location: product_list.php');
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Add New Product</h1>
        <a href="product_list.php" class="btn btn-outline">← Back to list</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul style="margin-left:1.2rem;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="product_create.php">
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
            <textarea id="description" name="description" class="form-control" rows="3"><?= e($data['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" class="form-control" value="<?= e($data['category']) ?>">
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
        <div class="form-group">
            <label for="quantity_on_hand">Initial Quantity on Hand</label>
            <input type="number" id="quantity_on_hand" name="quantity_on_hand" class="form-control" min="0" value="<?= e($data['quantity_on_hand']) ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Product</button>
            <a href="product_list.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>