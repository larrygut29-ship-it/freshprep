<?php
require_once 'includes/functions.php';

$redirectTo = safeRedirectTarget($_GET['redirect'] ?? $_POST['redirect'] ?? '', 'menu.php');
if (isLoggedIn()) {
    redirect('account.php');
}

$errors = [];
$data = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '',
         'address_line1' => '', 'city' => '', 'state' => 'CA', 'postal_code' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    foreach ($data as $k => $v) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    $data['email'] = strtolower($data['email']);
    $data['state'] = strtoupper($data['state'] ?: 'CA');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($data['first_name'] === '' || $data['last_name'] === '')    $errors[] = 'First and last name are required.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))         $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8 || !preg_match('/\d/', $password))    $errors[] = 'Password must be at least 8 characters and include a number.';
    if ($password !== $confirm)                                     $errors[] = 'Passwords do not match.';
    if ($data['postal_code'] !== '' && !preg_match('/^\d{5}$/', $data['postal_code'])) $errors[] = 'ZIP code must be 5 digits.';
    if (!preg_match('/^[A-Z]{2}$/', $data['state']))                $errors[] = 'State must be a 2-letter code.';

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM customers WHERE email = ?');
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with that email already exists. <a href="login.php">Log in instead?</a>';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO customers (first_name, last_name, email, password_hash, phone, address_line1, city, state, postal_code)
             VALUES (?,?,?,?,?,?,?,?,?) RETURNING customer_id'
        );
        $stmt->execute([
            $data['first_name'], $data['last_name'], $data['email'],
            password_hash($password, PASSWORD_DEFAULT),          // never store plain-text passwords
            $data['phone'] ?: null, $data['address_line1'] ?: null, $data['city'] ?: null,
            $data['state'], $data['postal_code'] ?: null,
        ]);
        loginCustomer($stmt->fetchColumn());
        flash('Welcome to FreshPrep, ' . $data['first_name'] . '!');
        redirect(currentPackage() ? $redirectTo : 'packages.php');
    }
}

$pageTitle = 'Create Account';
require 'includes/header.php';
?>

<section class="section">
    <div class="container auth-wrap">
        <form action="register.php" method="post" class="card form-card" id="register-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
            <h1>Create Your Account</h1>
            <p class="muted">Already a member? <a href="login.php?redirect=<?= urlencode($redirectTo) ?>">Log in</a></p>

            <?php if ($errors): ?>
                <div class="alert" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= strpos($err, '<a') !== false ? $err : e($err) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <div class="form-row">
                <label>First Name<input type="text" name="first_name" value="<?= e($data['first_name']) ?>" required autocomplete="given-name"></label>
                <label>Last Name<input type="text" name="last_name" value="<?= e($data['last_name']) ?>" required autocomplete="family-name"></label>
            </div>
            <label>Email<input type="email" name="email" value="<?= e($data['email']) ?>" required autocomplete="email"></label>
            <div class="form-row">
                <label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password">
                    <small class="hint">8+ characters, including a number</small></label>
                <label>Confirm Password<input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></label>
            </div>
            <label>Phone (optional)<input type="tel" name="phone" value="<?= e($data['phone']) ?>" autocomplete="tel"></label>
            <label>Street Address (optional)<input type="text" name="address_line1" value="<?= e($data['address_line1']) ?>" autocomplete="address-line1"></label>
            <div class="form-row three">
                <label>City<input type="text" name="city" value="<?= e($data['city']) ?>" autocomplete="address-level2"></label>
                <label>State<input type="text" name="state" value="<?= e($data['state']) ?>" maxlength="2" autocomplete="address-level1"></label>
                <label>ZIP<input type="text" name="postal_code" value="<?= e($data['postal_code']) ?>" maxlength="5" inputmode="numeric" autocomplete="postal-code"></label>
            </div>
            <button type="submit" class="btn btn-block">Create Account</button>
        </form>
        <div class="auth-img">
            <img src="<?= e(img('images/koreanbeefmealprep.jpg')) ?>" alt="Korean BBQ beef and rice meal prep">
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
