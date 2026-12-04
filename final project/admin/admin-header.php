<?php
/* admin-header.php - shared layout for the admin area. Set $pageTitle and $adminPage first. */
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$adminPage = $adminPage ?? '';
$adminLinks = [
    'dashboard' => ['dashboard.php', 'Dashboard'],
    'meals'     => ['meals.php',     'Manage Meals'],
    'inventory' => ['inventory.php', 'Inventory'],
    'orders'    => ['orders.php',    'Manage Orders'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Admin') ?> | FreshPrep Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin">

<header class="site-header admin-header">
    <div class="container header-row">
        <a href="dashboard.php" class="logo"><span class="logo-mark">F</span><span class="logo-text">Fresh<span>Prep</span></span> <span class="admin-tag">Admin</span></a>
        <div class="header-actions">
            <span class="account-link">Signed in as <strong><?= e($_SESSION['admin_username'] ?? 'admin') ?></strong></span>
            <a href="../index.php" class="account-link small-link">View site</a>
            <a href="logout.php" class="btn btn-small btn-outline">Log out</a>
            <button class="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
        </div>
    </div>
    <nav class="main-nav" id="main-nav">
        <ul class="container">
            <?php foreach ($adminLinks as $key => [$href, $label]): ?>
                <li><a href="<?= $href ?>" class="<?= $adminPage === $key ? 'active' : '' ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>

<?php if ($f = flash()): ?>
    <div class="container"><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div></div>
<?php endif; ?>

<main class="section admin-main">
    <div class="container">
        <h1 class="admin-title"><?= e($pageTitle ?? 'Admin') ?></h1>
