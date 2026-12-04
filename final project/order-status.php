<?php
require_once 'includes/functions.php';

$customer = requireLogin();
$stmt = db()->prepare('SELECT o.*, p.name AS package_name FROM orders o
                       LEFT JOIN packages p ON p.package_id = o.package_id
                       WHERE o.order_id = ? AND o.customer_id = ?');
$stmt->execute([(int)($_GET['id'] ?? 0), $customer['customer_id']]);
$order = $stmt->fetch();
if (!$order) {
    flash('Order not found.', 'error');
    redirect('orders.php');
}

$items = db()->prepare('SELECT oi.*, m.name, m.image_path FROM order_items oi JOIN meals m ON m.meal_id = oi.meal_id WHERE oi.order_id = ?');
$items->execute([$order['order_id']]);
$items = $items->fetchAll();

$stageIndex = array_search($order['delivery_status'], DELIVERY_STAGES, true);
$cancelled  = $order['delivery_status'] === 'Cancelled';

$pageTitle  = 'Delivery Status';
$activePage = 'orders';
$hero = ['title' => 'Order #' . $order['order_id'], 'text' => 'Track your box from our kitchen to your door.', 'no_cta' => true];
require 'includes/header.php';
?>

<div class="container layout">
    <section class="content">
        <div class="card">
            <h2>Delivery Status</h2>
            <?php if ($cancelled): ?>
                <p class="alert">This order was cancelled.</p>
            <?php else: ?>
                <ol class="tracker" aria-label="Delivery progress">
                    <?php foreach (DELIVERY_STAGES as $i => $stage): ?>
                        <li class="<?= $i < $stageIndex ? 'done' : ($i === $stageIndex ? 'current' : '') ?>">
                            <span class="dot"><?= $i < $stageIndex || ($i === $stageIndex && $stage === 'Delivered') ? '&#10004;' : $i + 1 ?></span>
                            <span class="label"><?= e($stage) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <p class="center lead">Your box is <strong><?= e(strtolower($order['delivery_status'])) ?></strong>.
                    <?php if ($order['delivery_status'] !== 'Delivered'): ?>
                        Scheduled for <?= e(date('l, F j', strtotime($order['delivery_date']))) ?>.
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>What's in Your Box</h2>
            <ul class="item-list">
                <?php foreach ($items as $it): ?>
                    <li>
                        <img src="<?= e(img($it['image_path'])) ?>" alt="">
                        <span><?= (int)$it['quantity'] ?> &times; <?= e($it['name']) ?></span>
                        <span class="muted"><?= money($it['unit_price']) ?> each</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <aside class="sidebar">
        <div class="card summary-card">
            <h3>Order Details</h3>
            <dl>
                <dt>Placed</dt><dd><?= e(date('M j, Y', strtotime($order['order_date']))) ?></dd>
                <dt>Package</dt><dd><?= e($order['package_name'] ?? '-') ?></dd>
                <dt>Delivery</dt><dd><?= e(date('M j, Y', strtotime($order['delivery_date']))) ?></dd>
                <dt>Subtotal</dt><dd><?= money($order['subtotal']) ?></dd>
                <dt>Tax</dt><dd><?= money($order['tax']) ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= money($order['total']) ?></dd>
            </dl>
            <p class="small"><strong>Deliver to:</strong><br><?= e($order['delivery_address']) ?></p>
            <a href="orders.php" class="btn btn-outline btn-small btn-block">Back to Orders</a>
        </div>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
