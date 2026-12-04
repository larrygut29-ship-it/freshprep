<?php
/* =========================================================
   header.php - shared layout template (top half)
   Set before including:
     $pageTitle   - <title> text
     $activePage  - nav key to highlight
     $hero        - ['title' => ..., 'text' => ...] for the page banner (optional)
   ========================================================= */
require_once __DIR__ . '/functions.php';

$pageTitle  = $pageTitle  ?? SITE_NAME;
$activePage = $activePage ?? '';
$customer   = currentCustomer();
$cartCount  = cartCount();
$buildLink  = currentPackage() ? 'menu.php' : 'packages.php';

$navLinks = [
    'home'     => ['index.php',        'Home'],
    'menu'     => ['menu.php',         'Menu'],
    'packages' => ['packages.php',     'Packages'],
    'how'      => ['how-it-works.php', 'How It Works'],
    'about'    => ['about.php',        'About the Team'],
];
if ($customer) {
    $navLinks['orders'] = ['orders.php', 'My Orders'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="description" content="FreshPrep delivers fresh, chef-made, high-protein meals every week. Pick a package, build your box, heat and eat.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="promo-bar">
    <p><strong>New customers:</strong> your first box ships free with any package.
       <a href="packages.php">Choose a package</a></p>
</div>

<!-- ===== HEADER ===== -->
<header class="site-header">
    <div class="container header-row">
        <a href="index.php" class="logo" aria-label="FreshPrep home">
            <span class="logo-mark">F</span><span class="logo-text">Fresh<span>Prep</span></span>
        </a>

        <div class="header-actions">
            <?php if ($customer): ?>
                <a href="account.php" class="account-link">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <span><?= e($customer['first_name']) ?></span>
                </a>
                <a href="logout.php" class="account-link small-link">Log out</a>
            <?php else: ?>
                <a href="login.php" class="account-link">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <span>Log in</span>
                </a>
            <?php endif; ?>
            <a href="cart.php" class="cart-link" aria-label="Cart, <?= $cartCount ?> items">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                <span class="cart-count" id="cart-count"><?= $cartCount ?></span>
            </a>
            <button class="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- ===== NAVIGATION BAR ===== -->
    <nav class="main-nav" id="main-nav">
        <ul class="container">
            <?php foreach ($navLinks as $key => [$href, $label]): ?>
                <li><a href="<?= $href ?>" class="<?= $activePage === $key ? 'active' : '' ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
            <li class="nav-cta"><a href="<?= $buildLink ?>" class="btn btn-small">Build Your Box</a></li>
        </ul>
    </nav>
</header>

<?php if (!empty($hero)): ?>
<!-- ===== PAGE HERO / BANNER ===== -->
<section class="page-hero">
    <div class="container page-hero-row">
        <div>
            <h1><?= e($hero['title']) ?></h1>
            <p><?= e($hero['text']) ?></p>
        </div>
        <?php if (empty($hero['no_cta'])): ?>
            <a href="<?= $buildLink ?>" class="btn btn-light">Build Your Box</a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($f = flash()): ?>
    <div class="container"><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div></div>
<?php endif; ?>

<main id="main">
