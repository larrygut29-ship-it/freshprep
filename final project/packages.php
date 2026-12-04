<?php
require_once 'includes/functions.php';

/* ---------- choose a package ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $pkg = getPackage($_POST['package_id'] ?? 0);
    if (!$pkg) {
        flash('Please choose a package.', 'error');
        redirect('packages.php');
    }
    if ($c = currentCustomer()) {
        db()->prepare('UPDATE customers SET package_id = ? WHERE customer_id = ?')
            ->execute([$pkg['package_id'], $c['customer_id']]);
    } else {
        $_SESSION['package_id'] = (int)$pkg['package_id'];
    }
    flash("{$pkg['name']} package selected. Now build your box with {$pkg['meals_per_week']} meals!");
    redirect('menu.php');
}

$pageTitle  = 'Packages';
$activePage = 'packages';
$hero = ['title' => 'Packages', 'text' => 'Compare Basic, Standard and Premium side by side and pick the box that fits your week.', 'no_cta' => true];
require 'includes/header.php';

$packages     = getPackages();
$currentPkgId = currentPackage()['package_id'] ?? null;
?>

<section class="section">
    <div class="container">
        <div class="package-grid">
            <?php foreach ($packages as $pkg) include 'includes/package-card.php'; ?>
        </div>

        <h2 class="section-title spaced">Compare Packages</h2>
        <div class="table-wrap">
            <table class="data-table compare">
                <thead>
                    <tr><th>Feature</th><?php foreach ($packages as $p): ?><th><?= e($p['name']) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <tr><td>Meals per week</td><?php foreach ($packages as $p): ?><td><?= (int)$p['meals_per_week'] ?></td><?php endforeach; ?></tr>
                    <tr><td>Weekly price</td><?php foreach ($packages as $p): ?><td><?= money($p['price_per_week']) ?></td><?php endforeach; ?></tr>
                    <tr><td>Price per meal</td><?php foreach ($packages as $p): ?><td><?= money($p['price_per_week'] / $p['meals_per_week']) ?></td><?php endforeach; ?></tr>
                    <tr><td>Menu access</td><?php foreach ($packages as $p): ?><td><?= $p['name'] === 'Basic' ? 'Standard rotating menu' : 'Full menu' ?></td><?php endforeach; ?></tr>
                    <tr><td>Premium entree</td><?php foreach ($packages as $p): ?><td><?= $p['name'] === 'Basic' ? '&mdash;' : '&#10004;' ?></td><?php endforeach; ?></tr>
                    <tr><td>Priority delivery</td><?php foreach ($packages as $p): ?><td><?= $p['name'] === 'Premium' ? '&#10004; Next day' : '2+ days' ?></td><?php endforeach; ?></tr>
                    <tr><td>Skip or cancel any time</td><?php foreach ($packages as $p): ?><td>&#10004;</td><?php endforeach; ?></tr>
                </tbody>
            </table>
        </div>
        <p class="fine-print center">Sales tax is added at checkout. Delivery is free on every package.</p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
