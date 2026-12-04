<?php
require_once 'includes/functions.php';

/* ---------- cart actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $msg = '';
    $ok  = true;

    if ($action === 'add') {
        $meal = cartAdd($_POST['meal_id'] ?? 0, $_POST['qty'] ?? 1);
        $ok   = (bool)$meal;
        $msg  = $meal ? "{$meal['name']} added to your box." : 'Sorry, that meal is unavailable.';
    } elseif ($action === 'update') {
        foreach ((array)($_POST['qty'] ?? []) as $id => $qty) {
            cartSet($id, $qty);
        }
        $msg = 'Cart updated.';
    } elseif ($action === 'remove') {
        cartSet($_POST['meal_id'] ?? 0, 0);
        $msg = 'Meal removed.';
    } elseif ($action === 'clear') {
        cartClear();
        $msg = 'Cart cleared.';
    }

    /* JavaScript "Add +" buttons get JSON back instead of a page reload */
    if ($isAjax) {
        header('Content-Type: application/json');
        $d = cartDetails();
        echo json_encode(['ok' => $ok, 'message' => $msg, 'count' => $d['count'], 'allowance' => $d['allowance']]);
        exit;
    }

    flash($msg, $ok ? 'success' : 'error');
    if ($action === 'add') {
        $back = basename(parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '');
        $query = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
        redirect(safeRedirectTarget($back . ($query ? '?' . $query : ''), 'menu.php'));
    }
    redirect('cart.php');
}

$pageTitle = 'Your Cart';
$hero = ['title' => 'Your Cart', 'text' => 'Review your box, adjust quantities, then head to checkout.', 'no_cta' => true];
require 'includes/header.php';

$cart = cartDetails();
$over = $cart['allowance'] && $cart['count'] > $cart['allowance'];
?>

<div class="container layout">
    <section class="content">
        <?php if (!$cart['lines']): ?>
            <div class="empty-state card">
                <p>Your cart is empty.</p>
                <a href="menu.php" class="btn">Browse the Menu</a>
            </div>
        <?php else: ?>
            <?php if ($cart['package']): ?>
                <div class="card box-progress">
                    <p><strong><?= e($cart['package']['name']) ?> box:</strong> <?= $cart['count'] ?> of <?= $cart['allowance'] ?> meals picked</p>
                    <div class="progress<?= $over ? ' over' : '' ?>"><span style="width: <?= min(100, round($cart['count'] / $cart['allowance'] * 100)) ?>%"></span></div>
                    <?php if ($over): ?>
                        <p class="alert small">You're <?= $cart['count'] - $cart['allowance'] ?> meal(s) over your package. Remove some meals or <a href="packages.php">upgrade your package</a>.</p>
                    <?php elseif ($cart['count'] < $cart['allowance']): ?>
                        <p class="muted small">Add <?= $cart['allowance'] - $cart['count'] ?> more meal(s) to fill your box. <a href="menu.php">Keep shopping</a></p>
                    <?php else: ?>
                        <p class="ok small">Your box is full &mdash; ready to check out!</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="alert">Choose a package before checking out. <a href="packages.php">See packages</a></div>
            <?php endif; ?>

            <form action="cart.php" method="post" id="cart-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">
                <div class="table-wrap">
                    <table class="data-table cart-table">
                        <thead>
                            <tr><th>Meal</th><th>Menu Price</th><th>Qty</th><th>Value</th><th><span class="sr-only">Remove</span></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cart['lines'] as $line): $m = $line['meal']; ?>
                            <tr class="<?= $m['in_stock'] ? '' : 'unavailable' ?>">
                                <td class="cart-meal">
                                    <img src="<?= e(img($m['image_path'])) ?>" alt="">
                                    <div>
                                        <a href="meal.php?id=<?= (int)$m['meal_id'] ?>"><?= e($m['name']) ?></a>
                                        <?php if (!$m['in_stock']): ?><small class="bad">No longer available</small><?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Price"><?= money($m['price']) ?></td>
                                <td data-label="Qty">
                                    <input type="number" class="qty-input" name="qty[<?= (int)$m['meal_id'] ?>]"
                                           value="<?= (int)$line['qty'] ?>" min="0" max="30" data-price="<?= e($m['price']) ?>" aria-label="Quantity">
                                </td>
                                <td data-label="Value" class="line-total"><?= money($line['total']) ?></td>
                                <td><button type="submit" form="remove-<?= (int)$m['meal_id'] ?>" class="link-btn" aria-label="Remove <?= e($m['name']) ?>">&times;</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-outline btn-small">Update Cart</button>
                    <a href="menu.php" class="btn btn-outline btn-small">Keep Shopping</a>
                </div>
            </form>

            <?php foreach ($cart['lines'] as $line): ?>
                <form id="remove-<?= (int)$line['meal']['meal_id'] ?>" action="cart.php" method="post" hidden>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="meal_id" value="<?= (int)$line['meal']['meal_id'] ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- ===== SIDEBAR: ORDER SUMMARY ===== -->
    <aside class="sidebar">
        <div class="card summary-card">
            <h3>Order Summary</h3>
            <dl>
                <dt>Meals in box</dt><dd id="sum-count"><?= $cart['count'] ?><?= $cart['allowance'] ? ' / ' . $cart['allowance'] : '' ?></dd>
                <dt>Menu value</dt><dd id="sum-value"><?= money($cart['menu_value']) ?></dd>
                <?php if ($cart['package']): ?>
                    <dt><?= e($cart['package']['name']) ?> package</dt><dd><?= money($cart['subtotal']) ?></dd>
                <?php endif; ?>
                <dt>Delivery</dt><dd>Free</dd>
                <dt>Tax</dt><dd><?= money($cart['tax']) ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= money($cart['total']) ?></dd>
            </dl>
            <?php if ($cart['package'] && $cart['menu_value'] > $cart['subtotal']): ?>
                <p class="ok small">You save <?= money($cart['menu_value'] - $cart['subtotal']) ?> vs. menu prices.</p>
            <?php endif; ?>
            <?php if ($cart['lines'] && $cart['package'] && !$over): ?>
                <a href="checkout.php" class="btn btn-block">Checkout</a>
            <?php else: ?>
                <button class="btn btn-block" disabled>Checkout</button>
            <?php endif; ?>
            <?php if ($cart['lines']): ?>
                <form action="cart.php" method="post" class="center">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="link-btn small">Clear cart</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
