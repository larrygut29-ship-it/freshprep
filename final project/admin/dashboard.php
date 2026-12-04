<?php
$pageTitle = 'Dashboard';
$adminPage = 'dashboard';
require __DIR__ . '/admin-header.php';

$pdo = db();

/* ---------- summary numbers (this week = since Monday) ---------- */
$week = $pdo->query("SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS revenue
                     FROM orders WHERE order_date >= date_trunc('week', NOW()) AND delivery_status <> 'Cancelled'")->fetch();
$allTime   = $pdo->query("SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS revenue FROM orders WHERE delivery_status <> 'Cancelled'")->fetch();
$customers = $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$active    = $pdo->query("SELECT COUNT(*) FROM orders WHERE delivery_status IN ('Preparing','Packed','Out for Delivery')")->fetchColumn();

$lowStock = $pdo->query('SELECT m.meal_id, m.name, i.quantity_on_hand, i.reorder_level
                         FROM inventory i JOIN meals m ON m.meal_id = i.meal_id
                         WHERE i.quantity_on_hand <= i.reorder_level
                         ORDER BY i.quantity_on_hand')->fetchAll();

/* ---------- chart data ---------- */
$byMeal = $pdo->query('SELECT m.name, COALESCE(SUM(oi.quantity), 0) AS sold
                       FROM meals m LEFT JOIN order_items oi ON oi.meal_id = m.meal_id
                       GROUP BY m.meal_id ORDER BY sold DESC, m.name')->fetchAll();
$byPackage = $pdo->query("SELECT p.name, COUNT(o.order_id) AS orders, COALESCE(SUM(o.total), 0) AS revenue
                          FROM packages p LEFT JOIN orders o ON o.package_id = p.package_id AND o.delivery_status <> 'Cancelled'
                          GROUP BY p.package_id ORDER BY p.meals_per_week")->fetchAll();
$stockChart = $pdo->query('SELECT m.name, i.quantity_on_hand, i.reorder_level
                           FROM inventory i JOIN meals m ON m.meal_id = i.meal_id ORDER BY m.name')->fetchAll();

$recent = $pdo->query("SELECT o.order_id, o.order_date, o.total, o.delivery_status,
                              c.first_name || ' ' || c.last_name AS customer
                       FROM orders o JOIN customers c ON c.customer_id = o.customer_id
                       ORDER BY o.order_date DESC LIMIT 6")->fetchAll();
?>

<div class="stat-tiles">
    <div class="card tile"><span class="tile-label">Orders this week</span><span class="tile-value"><?= (int)$week['orders'] ?></span></div>
    <div class="card tile"><span class="tile-label">Revenue this week</span><span class="tile-value"><?= money($week['revenue']) ?></span></div>
    <div class="card tile"><span class="tile-label">Active deliveries</span><span class="tile-value"><?= (int)$active ?></span></div>
    <div class="card tile"><span class="tile-label">Customers</span><span class="tile-value"><?= (int)$customers ?></span></div>
    <div class="card tile <?= $lowStock ? 'tile-warn' : '' ?>"><span class="tile-label">Low-stock meals</span><span class="tile-value"><?= count($lowStock) ?></span></div>
</div>
<p class="muted small">All time: <?= (int)$allTime['orders'] ?> orders &middot; <?= money($allTime['revenue']) ?> revenue</p>

<?php if ($lowStock): ?>
    <div class="alert">
        <strong>Low stock:</strong>
        <?php foreach ($lowStock as $i => $s): ?>
            <?= $i ? ', ' : '' ?><?= e($s['name']) ?> (<?= (int)$s['quantity_on_hand'] ?> left)
        <?php endforeach; ?>
        &mdash; <a href="inventory.php">Restock now</a>
    </div>
<?php endif; ?>

<div class="chart-grid">
    <div class="card chart-card wide">
        <h2>Meals Sold by Meal</h2>
        <canvas id="chart-meals" height="120"></canvas>
    </div>
    <div class="card chart-card">
        <h2>Orders by Package</h2>
        <canvas id="chart-packages"></canvas>
    </div>
    <div class="card chart-card">
        <h2>Revenue by Package</h2>
        <canvas id="chart-revenue"></canvas>
    </div>
    <div class="card chart-card wide">
        <h2>Inventory vs. Reorder Level</h2>
        <canvas id="chart-stock" height="120"></canvas>
    </div>
</div>

<div class="card">
    <h2>Recent Orders</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td><a href="orders.php?view=<?= (int)$o['order_id'] ?>">#<?= (int)$o['order_id'] ?></a></td>
                    <td><?= e($o['customer']) ?></td>
                    <td><?= e(date('M j, g:i a', strtotime($o['order_date']))) ?></td>
                    <td><?= money($o['total']) ?></td>
                    <td><span class="status <?= statusClass($o['delivery_status']) ?>"><?= e($o['delivery_status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="5" class="muted">No orders yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const green = '#1f6b3a', lime = '#8cc63f', orange = '#f08a24', grey = '#c9d3cc';
    const byMeal    = <?= json_encode($byMeal) ?>;
    const byPackage = <?= json_encode($byPackage) ?>;
    const stock     = <?= json_encode($stockChart) ?>;
    Chart.defaults.font.family = 'Poppins, sans-serif';

    new Chart(document.getElementById('chart-meals'), {
        type: 'bar',
        data: { labels: byMeal.map(r => r.name),
                datasets: [{ label: 'Meals sold', data: byMeal.map(r => +r.sold), backgroundColor: green, borderRadius: 6 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('chart-packages'), {
        type: 'doughnut',
        data: { labels: byPackage.map(r => r.name),
                datasets: [{ data: byPackage.map(r => +r.orders), backgroundColor: [lime, green, orange] }] },
        options: { plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('chart-revenue'), {
        type: 'bar',
        data: { labels: byPackage.map(r => r.name),
                datasets: [{ label: 'Revenue ($)', data: byPackage.map(r => +r.revenue), backgroundColor: [lime, green, orange], borderRadius: 6 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('chart-stock'), {
        type: 'bar',
        data: { labels: stock.map(r => r.name),
                datasets: [
                    { label: 'On hand', data: stock.map(r => +r.quantity_on_hand),
                      backgroundColor: stock.map(r => +r.quantity_on_hand <= +r.reorder_level ? orange : green), borderRadius: 6 },
                    { label: 'Reorder level', data: stock.map(r => +r.reorder_level), type: 'line',
                      borderColor: '#555', borderDash: [5, 5], pointRadius: 0, fill: false }
                ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });
</script>

<?php require __DIR__ . '/admin-footer.php'; ?>
