<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Stock History';
$pdo = getPDO();

$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';
$type = $_GET['type'] ?? '';

$sql = 'SELECT st.*, p.sku, p.name AS product_name, u.full_name AS user_name
        FROM stock_transactions st
        JOIN products p ON p.id = st.product_id
        LEFT JOIN users u ON u.id = st.created_by
        WHERE 1=1';
$params = [];

if ($from !== '') { $sql .= ' AND DATE(st.created_at) >= ?'; $params[] = $from; }
if ($to   !== '') { $sql .= ' AND DATE(st.created_at) <= ?'; $params[] = $to; }
if ($type !== '' && in_array($type, ['SALE','PURCHASE','ADJUSTMENT','RETURN'], true)) {
    $sql .= ' AND st.transaction_type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY st.created_at DESC, st.id DESC LIMIT 300';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header"><h1>Stock Transactions</h1></div>

    <form method="get" class="filter-bar">
        <div class="form-group">
            <label>From</label>
            <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
        </div>
        <div class="form-group">
            <label>To</label>
            <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        </div>
        <div class="form-group">
            <label>Type</label>
            <select name="type" class="form-control">
                <option value="">All</option>
                <?php foreach (['SALE','PURCHASE','ADJUSTMENT','RETURN'] as $t): ?>
                    <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-outline">Filter</button>
        <?php if ($from || $to || $type): ?>
            <a href="stock_transactions.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($rows)): ?>
        <div class="empty-state">No stock transactions found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Date / Time</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th class="text-right">Qty Change</th>
                    <th class="text-right">Qty After</th>
                    <th>Reference</th>
                    <th>User</th>
                    <th>Notes</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
                        <td>
                            <strong><?= e($r['sku']) ?></strong><br>
                            <small class="text-muted"><?= e($r['product_name']) ?></small>
                        </td>
                        <td>
                            <?php
                            $badge = match ($r['transaction_type']) {
                                'SALE' => 'badge-danger', 'PURCHASE' => 'badge-success',
                                'RETURN' => 'badge-warning', default => 'badge-muted',
                            };
                            ?>
                            <span class="badge <?= $badge ?>"><?= e($r['transaction_type']) ?></span>
                        </td>
                        <td class="text-right">
                            <?php $chg = (int)$r['quantity_change']; echo $chg > 0 ? '+' . $chg : $chg; ?>
                        </td>
                        <td class="text-right"><?= (int)$r['quantity_after'] ?></td>
                        <td>
                            <?php if ($r['reference_type'] && $r['reference_id']): ?>
                                <?= e($r['reference_type']) ?> #<?= (int)$r['reference_id'] ?>
                            <?php else: ?> — <?php endif; ?>
                        </td>
                        <td><?= e($r['user_name'] ?? '—') ?></td>
                        <td><?= e($r['notes'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>