<?php
require_once 'includes/functions.php';

$customer = requireLogin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        $d = [];
        foreach (['first_name', 'last_name', 'phone', 'address_line1', 'city', 'state', 'postal_code'] as $k) {
            $d[$k] = trim($_POST[$k] ?? '');
        }
        $d['state'] = strtoupper($d['state']);
        if ($d['first_name'] === '' || $d['last_name'] === '') $errors[] = 'First and last name are required.';
        if ($d['postal_code'] !== '' && !preg_match('/^\d{5}$/', $d['postal_code'])) $errors[] = 'ZIP code must be 5 digits.';
        if ($d['state'] !== '' && !preg_match('/^[A-Z]{2}$/', $d['state'])) $errors[] = 'State must be a 2-letter code.';
        if (!$errors) {
            db()->prepare('UPDATE customers SET first_name=?, last_name=?, phone=?, address_line1=?, city=?, state=?, postal_code=?
                           WHERE customer_id=?')
                ->execute([$d['first_name'], $d['last_name'], $d['phone'] ?: null, $d['address_line1'] ?: null,
                           $d['city'] ?: null, $d['state'] ?: null, $d['postal_code'] ?: null, $customer['customer_id']]);
            flash('Your details were updated.');
            redirect('account.php');
        }
    } elseif ($action === 'package') {
        $pkg = getPackage($_POST['package_id'] ?? 0);
        if ($pkg) {
            db()->prepare('UPDATE customers SET package_id = ? WHERE customer_id = ?')->execute([$pkg['package_id'], $customer['customer_id']]);
            flash("Your package is now {$pkg['name']}.");
        }
        redirect('account.php');
    } elseif ($action === 'cancel') {
        db()->prepare('UPDATE customers SET package_id = NULL WHERE customer_id = ?')->execute([$customer['customer_id']]);
        flash('Your subscription was cancelled. You can pick a package again any time.', 'info');
        redirect('account.php');
    } elseif ($action === 'password') {
        $stmt = db()->prepare('SELECT password_hash FROM customers WHERE customer_id = ?');
        $stmt->execute([$customer['customer_id']]);
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $stmt->fetchColumn())) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 8 || !preg_match('/\d/', $new)) {
            $errors[] = 'New password must be at least 8 characters and include a number.';
        } else {
            db()->prepare('UPDATE customers SET password_hash = ? WHERE customer_id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $customer['customer_id']]);
            flash('Password changed.');
            redirect('account.php');
        }
    }
}

$pageTitle = 'My Account';
$hero = ['title' => 'My Account', 'text' => 'Update your contact and delivery details, and manage your package.', 'no_cta' => true];
require 'includes/header.php';

$package  = currentPackage();
$packages = getPackages();
$recent   = db()->prepare('SELECT order_id, delivery_date, total, delivery_status FROM orders WHERE customer_id = ? ORDER BY order_date DESC LIMIT 3');
$recent->execute([$customer['customer_id']]);
$recent = $recent->fetchAll();
?>

<div class="container layout">
    <section class="content">
        <?php if ($errors): ?>
            <div class="alert" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form action="account.php" method="post" class="card form-card">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="details">
            <h2>Contact &amp; Delivery Details</h2>
            <p class="muted">Email: <?= e($customer['email']) ?> &middot; Member since <?= e(date('F Y', strtotime($customer['created_at']))) ?></p>
            <div class="form-row">
                <label>First Name<input type="text" name="first_name" value="<?= e($customer['first_name']) ?>" required></label>
                <label>Last Name<input type="text" name="last_name" value="<?= e($customer['last_name']) ?>" required></label>
            </div>
            <label>Phone<input type="tel" name="phone" value="<?= e($customer['phone']) ?>"></label>
            <label>Street Address<input type="text" name="address_line1" value="<?= e($customer['address_line1']) ?>"></label>
            <div class="form-row three">
                <label>City<input type="text" name="city" value="<?= e($customer['city']) ?>"></label>
                <label>State<input type="text" name="state" value="<?= e($customer['state']) ?>" maxlength="2"></label>
                <label>ZIP<input type="text" name="postal_code" value="<?= e($customer['postal_code']) ?>" maxlength="5"></label>
            </div>
            <button type="submit" class="btn">Save Details</button>
        </form>

        <form action="account.php" method="post" class="card form-card">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="password">
            <h2>Change Password</h2>
            <div class="form-row">
                <label>Current Password<input type="password" name="current_password" required autocomplete="current-password"></label>
                <label>New Password<input type="password" name="new_password" minlength="8" required autocomplete="new-password"></label>
            </div>
            <button type="submit" class="btn btn-outline">Change Password</button>
        </form>
    </section>

    <aside class="sidebar">
        <div class="card summary-card">
            <h3>My Package</h3>
            <?php if ($package): ?>
                <p class="package-now"><strong><?= e($package['name']) ?></strong><br>
                    <?= (int)$package['meals_per_week'] ?> meals/week &middot; <?= money($package['price_per_week']) ?>/week</p>
            <?php else: ?>
                <p class="muted">No active package.</p>
            <?php endif; ?>
            <form action="account.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="package">
                <label>Change package
                    <select name="package_id">
                        <?php foreach ($packages as $p): ?>
                            <option value="<?= (int)$p['package_id'] ?>" <?= ($package['package_id'] ?? 0) == $p['package_id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?> &mdash; <?= (int)$p['meals_per_week'] ?> meals, <?= money($p['price_per_week']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn btn-block btn-small"><?= $package ? 'Update Package' : 'Start Package' ?></button>
            </form>
            <?php if ($package): ?>
                <form action="account.php" method="post" class="confirm-submit" data-confirm="Cancel your FreshPrep subscription?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="link-btn small danger">Cancel subscription</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card summary-card">
            <h3>Recent Orders</h3>
            <?php if (!$recent): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <ul class="mini-list">
                    <?php foreach ($recent as $o): ?>
                        <li><a href="order-status.php?id=<?= (int)$o['order_id'] ?>">#<?= (int)$o['order_id'] ?></a>
                            <span class="status <?= statusClass($o['delivery_status']) ?>"><?= e($o['delivery_status']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="orders.php" class="btn btn-outline btn-small btn-block">Full Order History</a>
        </div>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
