<?php
/**
 * sale_create.php – Record a customer sale.
 * 1. Insert sales  2. Insert sale_items
 * 3. Update products.quantity_on_hand
 * 4. Insert stock_transactions (SALE, negative qty)
 */
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Record Sale';
$pdo = getPDO();
$errors = [];

$products = $pdo->query(
    'SELECT id, sku, name, selling_price, quantity_on_hand
     FROM products WHERE is_active = 1 ORDER BY name'
)->fetchAll();

$customer_name = '';
$notes = '';
$selected_product = '';
$quantity = '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name    = trim($_POST['customer_name'] ?? '');
    $notes            = trim($_POST['notes'] ?? '');
    $selected_product = (int)($_POST['product_id'] ?? 0);
    $quantity         = (int)($_POST['quantity'] ?? 0);

    if ($selected_product <= 0) $errors[] = 'Please select a product.';
    if ($quantity <= 0) $errors[] = 'Quantity must be at least 1.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT id, sku, name, selling_price, quantity_on_hand
                 FROM products WHERE id = ? AND is_active = 1 FOR UPDATE'
            );
            $stmt->execute([$selected_product]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new RuntimeException('Selected product not found or inactive.');
            }
            if ((int)$product['quantity_on_hand'] < $quantity) {
                throw new RuntimeException(
                    'Insufficient stock. Available: ' . (int)$product['quantity_on_hand']
                );
            }

            $unitPrice = (float)$product['selling_price'];
            $lineTotal = $unitPrice * $quantity;
            $newQty    = (int)$product['quantity_on_hand'] - $quantity;

            $prefix = 'SALE-' . date('Ymd') . '-';
            $seqStmt = $pdo->query("SELECT COUNT(*) FROM sales WHERE sale_number LIKE '{$prefix}%'");
            $seq = (int)$seqStmt->fetchColumn() + 1;
            $saleNumber = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

            $insSale = $pdo->prepare(
                'INSERT INTO sales (sale_number, sale_date, customer_name, total_amount, notes, created_by)
                 VALUES (?, NOW(), ?, ?, ?, ?)'
            );
            $insSale->execute([
                $saleNumber, $customer_name ?: null, $lineTotal,
                $notes ?: null, $_SESSION['user_id'],
            ]);
            $saleId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insItem->execute([$saleId, $product['id'], $quantity, $unitPrice, $lineTotal]);

            $updQty = $pdo->prepare('UPDATE products SET quantity_on_hand = ? WHERE id = ?');
            $updQty->execute([$newQty, $product['id']]);

            $insSt = $pdo->prepare(
                'INSERT INTO stock_transactions
                 (product_id, transaction_type, quantity_change, quantity_after,
                  reference_id, reference_type, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insSt->execute([
                $product['id'], 'SALE', -$quantity, $newQty,
                $saleId, 'sale', 'Sale ' . $saleNumber, $_SESSION['user_id'],
            ]);

            $pdo->commit();
            flash('success', "Sale {$saleNumber} recorded successfully. Stock updated.");
            header('Location: sales_list.php');
            exit;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Record Sale</h1>
        <a href="sales_list.php" class="btn btn-outline">← Back to sales</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul style="margin-left:1.2rem;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="sale_create.php" id="saleForm">
        <div class="form-row">
            <div class="form-group">
                <label for="customer_name">Customer Name</label>
                <input type="text" id="customer_name" name="customer_name" class="form-control"
                       placeholder="Walk-in customer" value="<?= e($customer_name) ?>">
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <input type="text" id="notes" name="notes" class="form-control" value="<?= e($notes) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="product_id">Product *</label>
                <select id="product_id" name="product_id" class="form-control" required>
                    <option value="">— Select product —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            data-price="<?= e($p['selling_price']) ?>"
                            data-stock="<?= (int)$p['quantity_on_hand'] ?>"
                            <?= $selected_product == $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['sku'] . ' – ' . $p['name']) ?>
                            (Stock: <?= (int)$p['quantity_on_hand'] ?>, Price: <?= money($p['selling_price']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" class="form-control"
                       min="1" value="<?= e($quantity) ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Estimated Line Total</label>
            <p id="lineTotalPreview" class="text-muted">Select a product and quantity.</p>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">Complete Sale</button>
            <a href="sales_list.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<script>
(function () {
    const select = document.getElementById('product_id');
    const qtyInput = document.getElementById('quantity');
    const preview = document.getElementById('lineTotalPreview');
    function updatePreview() {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) { preview.textContent = 'Select a product and quantity.'; return; }
        const price = parseFloat(opt.dataset.price) || 0;
        const stock = parseInt(opt.dataset.stock, 10) || 0;
        const qty = parseInt(qtyInput.value, 10) || 0;
        let msg = 'Line total: ' + (price * qty).toFixed(2) + '  |  Available stock: ' + stock;
        if (qty > stock) msg += '  ⚠ Insufficient stock!';
        preview.textContent = msg;
    }
    select.addEventListener('change', updatePreview);
    qtyInput.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>