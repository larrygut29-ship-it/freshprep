<?php
require_once 'includes/functions.php';

$customer = requireLogin();

/* ---------- reorder a previous box ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    checkCsrf();
    $stmt = db()->prepare('SELECT oi.meal_id, oi.quantity FROM order_items oi
                           JOIN orders o ON o.order_id = oi.order_id
                           WHERE o.order_id = ? AND o.customer_id = ?');
    $stmt->execute([(int)($_POST['order_id'] ?? 0), $customer['customer_id']]);
    $added = 0;
    $skipped = 0;
    foreach ($stmt->fetchAll() as $row) {
        if (cartAdd($row['meal_id'], $row['quantity'])) $added += $row['quantity'];
        else $skipped++;
    }
    $msg = "$added meal(s) added to your cart.";
    if ($skipped) $msg .= " $skipped meal(s) are no longer available and were skipped.";
    flash($msg, $added ? 'success' : 'error');
    redirect('cart.php');
}

$pageTitle  = 'Order History';
$activePage = 'orders';
$hero = ['title' => 'Order History', 'text' => 'Every box you have ordered, newest first. Reorder a favorite in one click.'];
require 'includes/header.php';

$stmt = db()->prepare(
    "SELECT o.*, p.name AS package_name,
            COALESCE(SUM(oi.quantity), 0) AS meal_count,
            string_agg(oi.quantity || ' x ' || m.name, ', ' ORDER BY m.name) AS items
     FROM orders o
     LEFT JOIN packages p     ON p.package_id = o.package_id
     LEFT JOIN order_items oi ON oi.order_id = o.order_id
     LEFT JOIN meals m        ON m.meal_id = oi.meal_id
     WHERE o.customer_id = ?
     GROUP BY o.order_id, p.name
     ORDER BY o.order_date DESC"
);
$stmt->execute([$customer['customer_id']]);
$orders = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <?php if (!$orders): ?>
            <div class="empty-state card">
                <p>You haven't placed any orders yet.</p>
                <a href="<?= $buildLink ?>" class="btn">Build Your First Box</a>
            </div>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($orders as $o): ?>
                    <article class="card order-card">
                        <header>
                            <div>
                                <h3>Order #<?= (int)$o['order_id'] ?></h3>
                                <p class="muted small">Placed <?= e(date('M j, Y g:i a', strtotime($o['order_date']))) ?> &middot; <?= e($o['package_name'] ?? 'No package') ?></p>
                            </div>
                            <span class="status <?= statusClass($o['delivery_status']) ?>"><?= e($o['delivery_status']) ?></span>
                        </header>
                        <p><?= e($o['items']) ?></p>
                        <footer>
                            <span>Delivery: <strong><?= e(date('D, M j', strtotime($o['delivery_date']))) ?></strong> &middot; <?= (int)$o['meal_count'] ?> meals &middot; <strong><?= money($o['total']) ?></strong></span>
                            <div class="btn-row">
                                <a href="order-status.php?id=<?= (int)$o['order_id'] ?>" class="btn btn-small btn-outline">Track</a>
                                <form action="orders.php" method="post">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="reorder">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                    <button type="submit" class="btn btn-small">Reorder</button>
                                </form>
                            </div>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
