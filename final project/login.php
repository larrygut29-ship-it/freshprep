<?php
require_once 'includes/functions.php';

$redirectTo = safeRedirectTarget($_GET['redirect'] ?? $_POST['redirect'] ?? '', 'account.php');
if (isLoggedIn()) {
    redirect($redirectTo);
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT customer_id, first_name, password_hash FROM customers WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        loginCustomer($row['customer_id']);
        flash('Welcome back, ' . $row['first_name'] . '!');
        redirect($redirectTo);
    }
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Log In';
require 'includes/header.php';
?>

<section class="section">
    <div class="container auth-wrap">
        <form action="login.php" method="post" class="card form-card">
            <?= csrfField() ?>
            <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
            <h1>Welcome Back</h1>
            <p class="muted">New to FreshPrep? <a href="register.php?redirect=<?= urlencode($redirectTo) ?>">Create an account</a></p>
            <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
            <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="email"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <button type="submit" class="btn btn-block">Log In</button>
        </form>
        <div class="auth-img">
            <img src="<?= e(img('images/meal prep 10.webp')) ?>" alt="Cajun chicken and yellow rice meal">
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
