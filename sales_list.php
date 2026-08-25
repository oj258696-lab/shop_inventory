<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Sales';
$pdo = getPDO();

$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

$sql = 'SELECT s.*, u.full_name AS cashier
        FROM sales s
        LEFT JOIN users u ON u.id = s.created_by
        WHERE 1=1';
$params = [];

if ($from !== '') { $sql .= ' AND DATE(s.sale_date) >= ?'; $params[] = $from; }
if ($to   !== '') { $sql .= ' AND DATE(s.sale_date) <= ?'; $params[] = $to; }
$sql .= ' ORDER BY s.sale_date DESC, s.id DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Sales List</h1>
        <a href="sale_create.php" class="btn btn-primary">+ Record Sale</a>
    </div>

    <form method="get" class="filter-bar">
        <div class="form-group">
            <label>From</label>
            <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
        </div>
        <div class="form-group">
            <label>To</label>
            <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        </div>
        <button type="submit" class="btn btn-outline">Filter</button>
        <?php if ($from || $to): ?>
            <a href="sales_list.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($sales)): ?>
        <div class="empty-state">No sales found for the selected period.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Sale #</th>
                    <th>Date / Time</th>
                    <th>Customer</th>
                    <th class="text-right">Total Amount</th>
                    <th>Cashier</th>
                    <th>Notes</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sales as $s): ?>
                    <tr>
                        <td><strong><?= e($s['sale_number']) ?></strong></td>
                        <td><?= e(date('Y-m-d H:i', strtotime($s['sale_date']))) ?></td>
                        <td><?= e($s['customer_name'] ?: 'Walk-in') ?></td>
                        <td class="text-right"><?= money($s['total_amount']) ?></td>
                        <td><?= e($s['cashier'] ?? '—') ?></td>
                        <td><?= e($s['notes'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>