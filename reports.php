<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Reports';
$pdo = getPDO();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$dailySales = [];
$salesGrandTotal = 0.0;

if ($from && $to) {
    $stmt = $pdo->prepare(
        "SELECT DATE(sale_date) AS sale_day,
                COUNT(*) AS num_sales,
                SUM(total_amount) AS day_total
         FROM sales
         WHERE DATE(sale_date) BETWEEN ? AND ?
         GROUP BY DATE(sale_date)
         ORDER BY sale_day DESC"
    );
    $stmt->execute([$from, $to]);
    $dailySales = $stmt->fetchAll();
    foreach ($dailySales as $row) {
        $salesGrandTotal += (float)$row['day_total'];
    }
}

$valuation = $pdo->query(
    'SELECT id, sku, name, quantity_on_hand, selling_price,
            (quantity_on_hand * selling_price) AS stock_value
     FROM products WHERE is_active = 1 ORDER BY stock_value DESC'
)->fetchAll();

$valuationGrand = 0.0;
foreach ($valuation as $v) {
    $valuationGrand += (float)$v['stock_value'];
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header"><h1>Daily Sales Summary</h1></div>
    <form method="get" class="filter-bar">
        <div class="form-group">
            <label>From</label>
            <input type="date" name="from" class="form-control" value="<?= e($from) ?>" required>
        </div>
        <div class="form-group">
            <label>To</label>
            <input type="date" name="to" class="form-control" value="<?= e($to) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Run Report</button>
    </form>

    <?php if (empty($dailySales)): ?>
        <div class="empty-state">No sales in the selected date range.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Date</th>
                    <th class="text-right"># of Sales</th>
                    <th class="text-right">Total Amount</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($dailySales as $row): ?>
                    <tr>
                        <td><?= e($row['sale_day']) ?></td>
                        <td class="text-right"><?= (int)$row['num_sales'] ?></td>
                        <td class="text-right"><?= money($row['day_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="2" class="text-right">Grand Total</th>
                    <th class="text-right"><?= money($salesGrandTotal) ?></th>
                </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h1>Stock Valuation</h1>
        <span class="text-muted">Qty on hand × Selling price</span>
    </div>
    <?php if (empty($valuation)): ?>
        <div class="empty-state">No active products.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th class="text-right">Qty on Hand</th>
                    <th class="text-right">Selling Price</th>
                    <th class="text-right">Stock Value</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($valuation as $v): ?>
                    <tr>
                        <td><?= e($v['sku']) ?></td>
                        <td><?= e($v['name']) ?></td>
                        <td class="text-right"><?= (int)$v['quantity_on_hand'] ?></td>
                        <td class="text-right"><?= money($v['selling_price']) ?></td>
                        <td class="text-right"><?= money($v['stock_value']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="4" class="text-right">Total Inventory Value</th>
                    <th class="text-right"><?= money($valuationGrand) ?></th>
                </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>