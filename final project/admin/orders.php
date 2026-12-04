<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = db();
$allStatuses = array_merge(DELIVERY_STAGES, ['Cancelled']);

/* ---------- advance / set status ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    if (in_array($status, $allStatuses, true)) {
        $pdo->beginTransaction();
        $cur = $pdo->prepare('SELECT delivery_status FROM orders WHERE order_id = ? FOR UPDATE');
        $cur->execute([$orderId]);
        $old = $cur->fetchColumn();
        if ($old && $old !== $status) {
            $pdo->prepare('UPDATE orders SET delivery_status = ? WHERE order_id = ?')->execute([$status, $orderId]);
            // cancelling puts the meals back into inventory
            if ($status === 'Cancelled') {
                $pdo->prepare('UPDATE inventory i SET quantity_on_hand = i.quantity_on_hand + oi.quantity, last_updated = NOW()
                               FROM order_items oi WHERE oi.meal_id = i.meal_id AND oi.order_id = ?')->execute([$orderId]);
            }
            flash("Order #$orderId is now $status.");
        }
        $pdo->commit();
    }
    $back = 'orders.php' . (isset($_POST['filter']) && $_POST['filter'] !== '' ? '?status=' . urlencode($_POST['filter']) : '');
    redirect($back);
}

$filter = in_array($_GET['status'] ?? '', $allStatuses, true) ? $_GET['status'] : '';
$viewId = (int)($_GET['view'] ?? 0);

$sql = "SELECT o.*, c.first_name || ' ' || c.last_name AS customer, c.email, p.name AS package_name,
               COALESCE(SUM(oi.quantity), 0) AS meal_count
        FROM orders o
        JOIN customers c ON c.customer_id = o.customer_id
        LEFT JOIN packages p ON p.package_id = o.package_id
        LEFT JOIN order_items oi ON oi.order_id = o.order_id
        " . ($filter ? 'WHERE o.delivery_status = ?' : '') . "
        GROUP BY o.order_id, c.first_name, c.last_name, c.email, p.name
        ORDER BY o.delivery_date, o.order_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($filter ? [$filter] : []);
$orders = $stmt->fetchAll();

$itemsStmt = $pdo->prepare('SELECT oi.quantity, oi.unit_price, m.name FROM order_items oi JOIN meals m ON m.meal_id = oi.meal_id WHERE oi.order_id = ? ORDER BY m.name');

$pageTitle = 'Manage Orders';
$adminPage = 'orders';
require __DIR__ . '/admin-header.php';
?>

<div class="filter-bar">
    <a href="orders.php" class="chip <?= $filter === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($allStatuses as $s): ?>
        <a href="orders.php?status=<?= urlencode($s) ?>" class="chip <?= $filter === $s ? 'active' : '' ?>"><?= e($s) ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$orders): ?>
    <p class="card muted">No orders<?= $filter ? ' with status "' . e($filter) . '"' : '' ?>.</p>
<?php endif; ?>

<div class="order-list">
<?php foreach ($orders as $o):
    $idx  = array_search($o['delivery_status'], DELIVERY_STAGES, true);
    $next = ($idx !== false && $idx < count(DELIVERY_STAGES) - 1) ? DELIVERY_STAGES[$idx + 1] : null;
    $itemsStmt->execute([$o['order_id']]);
    $items = $itemsStmt->fetchAll(); ?>
    <details class="card order-card admin-order" <?= $viewId === (int)$o['order_id'] ? 'open' : '' ?>>
        <summary>
            <span><strong>#<?= (int)$o['order_id'] ?></strong> &middot; <?= e($o['customer']) ?></span>
            <span class="muted small"><?= e($o['package_name'] ?? '-') ?> &middot; <?= (int)$o['meal_count'] ?> meals &middot; deliver <?= e(date('D, M j', strtotime($o['delivery_date']))) ?></span>
            <span><?= money($o['total']) ?></span>
            <span class="status <?= statusClass($o['delivery_status']) ?>"><?= e($o['delivery_status']) ?></span>
        </summary>
        <div class="order-detail">
            <div>
                <p class="small"><strong>Email:</strong> <?= e($o['email']) ?><br>
                    <strong>Address:</strong> <?= e($o['delivery_address']) ?><br>
                    <strong>Placed:</strong> <?= e(date('M j, Y g:i a', strtotime($o['order_date']))) ?></p>
                <ul class="mini-list">
                    <?php foreach ($items as $it): ?>
                        <li><span><?= (int)$it['quantity'] ?> &times; <?= e($it['name']) ?></span><span><?= money($it['unit_price']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="status-actions">
                <?php if ($next): ?>
                    <form action="orders.php" method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                        <input type="hidden" name="status" value="<?= e($next) ?>">
                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                        <button type="submit" class="btn btn-small">Mark <?= e($next) ?> &rarr;</button>
                    </form>
                <?php endif; ?>
                <form action="orders.php" method="post" class="inline-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                    <select name="status" aria-label="Set status">
                        <?php foreach ($allStatuses as $s): ?>
                            <option <?= $o['delivery_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-small btn-outline">Set</button>
                </form>
            </div>
        </div>
    </details>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/admin-footer.php'; ?>
