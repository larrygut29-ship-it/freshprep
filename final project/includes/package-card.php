<?php
/* package-card.php - one subscription tier. Expects $pkg; optional $currentPkgId. */
$features = [
    'Basic'    => ['5 meals every week', 'Standard rotating menu', 'Skip or cancel any time'],
    'Standard' => ['10 meals every week', 'Full menu access', 'One premium entree included', 'Skip or cancel any time'],
    'Premium'  => ['15 meals every week', 'Full menu access', 'Priority next-day delivery windows', 'Skip or cancel any time'],
];
$isCurrent = isset($currentPkgId) && $currentPkgId == $pkg['package_id'];
$popular   = $pkg['name'] === 'Standard';
?>
<article class="package-card<?= $popular ? ' popular' : '' ?><?= $isCurrent ? ' current' : '' ?>">
    <?php if ($popular): ?><span class="ribbon">Most Popular</span><?php endif; ?>
    <h3><?= e($pkg['name']) ?></h3>
    <p class="package-meals"><strong><?= (int)$pkg['meals_per_week'] ?></strong> meals / week</p>
    <p class="package-price"><?= money($pkg['price_per_week']) ?><small>/week</small></p>
    <p class="package-per"><?= money($pkg['price_per_week'] / $pkg['meals_per_week']) ?> per meal</p>
    <ul class="checklist">
        <?php foreach ($features[$pkg['name']] ?? [$pkg['description']] as $feat): ?>
            <li><?= e($feat) ?></li>
        <?php endforeach; ?>
    </ul>
    <form action="packages.php" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="package_id" value="<?= (int)$pkg['package_id'] ?>">
        <button type="submit" class="btn btn-block <?= $popular ? '' : 'btn-outline' ?>" <?= $isCurrent ? 'disabled' : '' ?>>
            <?= $isCurrent ? 'Your Current Package' : 'Choose ' . e($pkg['name']) ?>
        </button>
    </form>
</article>
