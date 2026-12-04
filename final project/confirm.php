<?php
require_once 'includes/functions.php';

$customer = requireLogin();
$stmt = db()->prepare('SELECT o.*, p.name AS package_name FROM orders o
                       LEFT JOIN packages p ON p.package_id = o.package_id
                       WHERE o.order_id = ? AND o.customer_id = ?');
$stmt->execute([(int)($_GET['id'] ?? 0), $customer['customer_id']]);
$order = $stmt->fetch();
if (!$order) {
    redirect('orders.php');
}

$pageTitle = 'Order Confirmed';
require 'includes/header.php';
?>

<section class="section">
    <div class="container narrow center confirm">
        <div class="confirm-icon" aria-hidden="true">&#10004;</div>
        <h1>Thanks, <?= e($customer['first_name']) ?>!</h1>
        <p class="lead">Your order <strong>#<?= (int)$order['order_id'] ?></strong> is confirmed.</p>
        <div class="card confirm-card">
            <dl>
                <dt>Package</dt><dd><?= e($order['package_name']) ?></dd>
                <dt>Delivery date</dt><dd><?= e(date('l, F j, Y', strtotime($order['delivery_date']))) ?></dd>
                <dt>Deliver to</dt><dd><?= e($order['delivery_address']) ?></dd>
                <dt>Total</dt><dd><strong><?= money($order['total']) ?></strong></dd>
            </dl>
        </div>
        <div class="btn-row center">
            <a href="order-status.php?id=<?= (int)$order['order_id'] ?>" class="btn">Track This Order</a>
            <a href="orders.php" class="btn btn-outline">Order History</a>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
