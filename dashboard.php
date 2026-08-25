<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Dashboard';
$pdo = getPDO();

$totalProducts = (int)$pdo->query(
    'SELECT COUNT(*) FROM products WHERE is_active = 1'
)->fetchColumn();

$totalQty = (int)$pdo->query(
    'SELECT COALESCE(SUM(quantity_on_hand), 0) FROM products WHERE is_active = 1'
)->fetchColumn();

$lowStockCount = (int)$pdo->query(
    'SELECT COUNT(*) FROM products
     WHERE is_active = 1 AND quantity_on_hand <= reorder_level'
)->fetchColumn();

$todaySales = (float)$pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM sales
     WHERE DATE(sale_date) = CURDATE()"
)->fetchColumn();

$lowStock = $pdo->query(
    'SELECT id, sku, name, quantity_on_hand, reorder_level
     FROM products
     WHERE is_active = 1 AND quantity_on_hand <= reorder_level
     ORDER BY quantity_on_hand ASC
     LIMIT 15'
)->fetchAll();

$recentTx = $pdo->query(
    'SELECT st.created_at, st.transaction_type, st.quantity_change, st.quantity_after,
            p.sku, p.name AS product_name
     FROM stock_transactions st
     JOIN products p ON p.id = st.product_id
     ORDER BY st.created_at DESC
     LIMIT 10'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="label">Active Products</div>
        <div class="value"><?= $totalProducts ?></div>
    </div>
    <div class="stat-card success">
        <div class="label">Total Qty on Hand</div>
        <div class="value"><?= number_format($totalQty) ?></div>
    </div>
    <div class="stat-card <?= $lowStockCount > 0 ? 'danger' : 'success' ?>">
        <div class="label">Low-Stock Items</div>
        <div class="value"><?= $lowStockCount ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Today's Sales</div>
        <div class="value"><?= money($todaySales) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Low-Stock Alerts</h2>
        <a href="product_list.php" class="btn btn-sm btn-outline">View all products</a>
    </div>
    <?php if (empty($lowStock)): ?>
        <p class="text-muted">All products are above their reorder levels. Great!</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th class="text-right">Qty on Hand</th>
                    <th class="text-right">Reorder Level</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($lowStock as $p): ?>
                    <tr>
                        <td><?= e($p['sku']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td class="text-right">
                            <span class="badge badge-danger"><?= (int)$p['quantity_on_hand'] ?></span>
                        </td>
                        <td class="text-right"><?= (int)$p['reorder_level'] ?></td>
                        <td>
                            <a href="product_edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2>Recent Stock Transactions</h2>
        <a href="stock_transactions.php" class="btn btn-sm btn-outline">Full history</a>
    </div>
    <?php if (empty($recentTx)): ?>
        <p class="text-muted">No stock movements yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>When</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th class="text-right">Change</th>
                    <th class="text-right">After</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentTx as $tx): ?>
                    <tr>
                        <td><?= e(date('Y-m-d H:i', strtotime($tx['created_at']))) ?></td>
                        <td><?= e($tx['sku'] . ' – ' . $tx['product_name']) ?></td>
                        <td>
                            <span class="badge <?= $tx['transaction_type'] === 'SALE' ? 'badge-danger' : 'badge-muted' ?>">
                                <?= e($tx['transaction_type']) ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <?php $c = (int)$tx['quantity_change']; echo $c > 0 ? '+' . $c : $c; ?>
                        </td>
                        <td class="text-right"><?= (int)$tx['quantity_after'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>