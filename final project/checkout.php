<?php
require_once 'includes/functions.php';

$customer = requireLogin();     // guests go to login, then come back here
$cart     = cartDetails();

if (!$cart['lines']) {
    flash('Your cart is empty.', 'error');
    redirect('menu.php');
}
if (!$cart['package']) {
    flash('Please choose a package before checking out.', 'error');
    redirect('packages.php');
}
if ($cart['count'] > $cart['allowance']) {
    flash('Your box has more meals than your package allows.', 'error');
    redirect('cart.php');
}

$days   = deliveryDays($cart['package']);
$errors = [];
$data   = [
    'address_line1' => $customer['address_line1'] ?? '',
    'city'          => $customer['city'] ?? '',
    'state'         => $customer['state'] ?: 'CA',
    'postal_code'   => $customer['postal_code'] ?? '',
    'phone'         => $customer['phone'] ?? '',
    'delivery_date' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    foreach ($data as $k => $v) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    $data['state'] = strtoupper($data['state']);

    /* server-side validation (JavaScript validates too, but never trust the browser) */
    if ($data['address_line1'] === '')                        $errors[] = 'Street address is required.';
    if ($data['city'] === '')                                 $errors[] = 'City is required.';
    if (!preg_match('/^[A-Z]{2}$/', $data['state']))          $errors[] = 'State must be a 2-letter code.';
    if (!preg_match('/^\d{5}$/', $data['postal_code']))       $errors[] = 'ZIP code must be 5 digits.';
    if ($data['phone'] !== '' && !preg_match('/^[\d\s()+.\-]{10,20}$/', $data['phone'])) $errors[] = 'Enter a valid phone number.';
    if (!isset($days[$data['delivery_date']]))                $errors[] = 'Please choose one of the available delivery days.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            /* lock stock rows and make sure everything is still available */
            $stockStmt = $pdo->prepare(
                'SELECT m.name, m.is_available, i.quantity_on_hand
                 FROM meals m JOIN inventory i ON i.meal_id = m.meal_id
                 WHERE m.meal_id = ? FOR UPDATE OF i'
            );
            foreach ($cart['lines'] as $line) {
                $stockStmt->execute([$line['meal']['meal_id']]);
                $s = $stockStmt->fetch();
                if (!$s || !$s['is_available'] || $s['quantity_on_hand'] < $line['qty']) {
                    throw new RuntimeException("Sorry, {$line['meal']['name']} doesn't have enough stock left. Please update your cart.");
                }
            }

            /* save the address back to the customer's profile */
            $pdo->prepare('UPDATE customers SET address_line1 = ?, city = ?, state = ?, postal_code = ?, phone = ? WHERE customer_id = ?')
                ->execute([$data['address_line1'], $data['city'], $data['state'], $data['postal_code'],
                           $data['phone'] ?: null, $customer['customer_id']]);

            $address = "{$data['address_line1']}, {$data['city']}, {$data['state']} {$data['postal_code']}";

            $stmt = $pdo->prepare(
                'INSERT INTO orders (customer_id, package_id, delivery_date, subtotal, tax, total, delivery_address)
                 VALUES (?,?,?,?,?,?,?) RETURNING order_id'
            );
            $stmt->execute([$customer['customer_id'], $cart['package']['package_id'], $data['delivery_date'],
                            $cart['subtotal'], $cart['tax'], $cart['total'], $address]);
            $orderId = $stmt->fetchColumn();

            $item   = $pdo->prepare('INSERT INTO order_items (order_id, meal_id, quantity, unit_price) VALUES (?,?,?,?)');
            $reduce = $pdo->prepare('UPDATE inventory SET quantity_on_hand = quantity_on_hand - ?, last_updated = NOW() WHERE meal_id = ?');
            foreach ($cart['lines'] as $line) {
                $item->execute([$orderId, $line['meal']['meal_id'], $line['qty'], $line['meal']['price']]);
                $reduce->execute([$line['qty'], $line['meal']['meal_id']]);
            }

            /* close this cart; a new one is created on the next "Add" */
            $pdo->prepare("UPDATE carts SET status = 'ordered' WHERE customer_id = ? AND status = 'active'")
                ->execute([$customer['customer_id']]);

            $pdo->commit();
            $_SESSION['last_order_id'] = (int)$orderId;
            redirect('confirm.php?id=' . (int)$orderId);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'We could not place your order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
$hero = ['title' => 'Checkout', 'text' => 'Confirm your delivery address, pick a delivery day and place your order.', 'no_cta' => true];
require 'includes/header.php';
?>

<div class="container layout">
    <section class="content">
        <form action="checkout.php" method="post" class="card form-card" id="checkout-form" novalidate>
            <?= csrfField() ?>
            <?php if ($errors): ?>
                <div class="alert" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <h2>Delivery Address</h2>
            <p class="muted">Delivering to <?= e($customer['first_name'] . ' ' . $customer['last_name']) ?> (<?= e($customer['email']) ?>)</p>
            <label>Street Address
                <input type="text" name="address_line1" value="<?= e($data['address_line1']) ?>" required autocomplete="address-line1">
            </label>
            <div class="form-row three">
                <label>City<input type="text" name="city" value="<?= e($data['city']) ?>" required autocomplete="address-level2"></label>
                <label>State<input type="text" name="state" value="<?= e($data['state']) ?>" maxlength="2" required pattern="[A-Za-z]{2}" autocomplete="address-level1"></label>
                <label>ZIP<input type="text" name="postal_code" value="<?= e($data['postal_code']) ?>" maxlength="5" required pattern="\d{5}" inputmode="numeric" autocomplete="postal-code"></label>
            </div>
            <label>Phone (optional)
                <input type="tel" name="phone" value="<?= e($data['phone']) ?>" placeholder="(909) 555-0123" autocomplete="tel">
            </label>

            <h2>Delivery Day</h2>
            <?php if ($cart['package']['name'] === 'Premium'): ?>
                <p class="ok small">Premium priority delivery: next-day delivery available.</p>
            <?php endif; ?>
            <div class="day-grid">
                <?php foreach ($days as $value => $label): ?>
                    <label class="day-option">
                        <input type="radio" name="delivery_date" value="<?= $value ?>" <?= $data['delivery_date'] === $value ? 'checked' : '' ?> required>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <h2>Payment</h2>
            <p class="fine-print">Payment processing isn't part of this class project. Your order is saved and starts in &ldquo;Preparing&rdquo;.</p>

            <button type="submit" class="btn btn-large btn-block">Place Order &middot; <?= money($cart['total']) ?></button>
        </form>
    </section>

    <aside class="sidebar">
        <div class="card summary-card">
            <h3>Your <?= e($cart['package']['name']) ?> Box</h3>
            <ul class="mini-list">
                <?php foreach ($cart['lines'] as $line): ?>
                    <li><span><?= (int)$line['qty'] ?> &times; <?= e($line['meal']['name']) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <dl>
                <dt>Meals</dt><dd><?= $cart['count'] ?> / <?= $cart['allowance'] ?></dd>
                <dt>Package</dt><dd><?= money($cart['subtotal']) ?></dd>
                <dt>Delivery</dt><dd>Free</dd>
                <dt>Tax</dt><dd><?= money($cart['tax']) ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= money($cart['total']) ?></dd>
            </dl>
            <a href="cart.php" class="link-btn small">Edit cart</a>
        </div>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
