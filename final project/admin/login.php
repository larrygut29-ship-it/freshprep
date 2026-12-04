<?php
require_once __DIR__ . '/../includes/functions.php';

if (isAdmin()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username = trim($_POST['username'] ?? '');
    $stmt = db()->prepare('SELECT admin_id, username, password_hash FROM admin_users WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']       = (int)$admin['admin_id'];
        $_SESSION['admin_username'] = $admin['username'];
        db()->prepare('UPDATE admin_users SET last_login = NOW() WHERE admin_id = ?')->execute([$admin['admin_id']]);
        redirect('dashboard.php');
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Admin Login | FreshPrep</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin admin-login-page">
    <form action="login.php" method="post" class="card form-card admin-login">
        <?= csrfField() ?>
        <a href="../index.php" class="logo"><span class="logo-mark">F</span><span class="logo-text">Fresh<span>Prep</span></span></a>
        <h1>Admin Login</h1>
        <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <label>Username<input type="text" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <button type="submit" class="btn btn-block">Sign In</button>
        <a href="../index.php" class="back-link">&larr; Back to FreshPrep</a>
    </form>
</body>
</html>
