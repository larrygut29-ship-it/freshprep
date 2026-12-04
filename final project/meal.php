<?php
require_once 'includes/functions.php';

$meal = getMeal($_GET['id'] ?? 0);
if (!$meal) {
    flash('Sorry, that meal could not be found.', 'error');
    redirect('menu.php');
}

$pageTitle  = $meal['name'];
$activePage = 'menu';
require 'includes/header.php';

$related = array_filter(getMeals(['category' => $meal['category_id'], 'limit' => 4]),
                        fn($m) => $m['meal_id'] != $meal['meal_id']);
$related = array_slice($related, 0, 3);
$cart    = cartDetails();
?>

<section class="section">
    <div class="container meal-detail">
        <div class="meal-detail-img<?= $meal['in_stock'] ? '' : ' unavailable' ?>">
            <img src="<?= e(img($meal['image_path'])) ?>" alt="<?= e($meal['name']) ?>">
        </div>
        <div class="meal-detail-info">
            <a href="menu.php" class="back-link">&larr; Back to menu</a>
            <span class="eyebrow"><?= e($meal['category']) ?></span>
            <h1><?= e($meal['name']) ?></h1>
            <p class="lead"><?= e($meal['description']) ?></p>

            <?php if ($meal['tags']): ?>
                <div class="tags">
                    <?php foreach (explode(', ', $meal['tags']) as $tag): ?><span class="tag"><?= e($tag) ?></span><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="meal-facts">
                <div><strong><?= money($meal['price']) ?></strong><span>Menu price</span></div>
                <div><strong><?= (int)$meal['calories'] ?></strong><span>Calories</span></div>
                <div>
                    <?php if ($meal['in_stock']): ?>
                        <strong class="ok"><?= $meal['stock'] <= 10 ? 'Only ' . (int)$meal['stock'] . ' left' : 'In stock' ?></strong>
                    <?php else: ?>
                        <strong class="bad">Unavailable</strong>
                    <?php endif; ?>
                    <span>Availability</span>
                </div>
            </div>

            <?php if ($meal['in_stock']): ?>
                <form action="cart.php" method="post" class="add-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="meal_id" value="<?= (int)$meal['meal_id'] ?>">
                    <div class="qty">
                        <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                        <input type="number" name="qty" value="1" min="1" max="<?= min(15, (int)$meal['stock']) ?>" aria-label="Quantity">
                        <button type="button" class="qty-btn" data-step="1" aria-label="Increase quantity">+</button>
                    </div>
                    <button type="submit" class="btn btn-large">Add to Cart</button>
                </form>
                <?php if ($cart['package']): ?>
                    <p class="fine-print">Your <?= e($cart['package']['name']) ?> box: <?= $cart['count'] ?> of <?= $cart['allowance'] ?> meals picked.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="alert">This meal is unavailable this week. Check back soon!</p>
            <?php endif; ?>
            <p class="fine-print">Heat 2 minutes. Keeps fresh in the fridge up to 7 days.</p>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section alt">
    <div class="container">
        <h2 class="section-title">More <?= e($meal['category']) ?></h2>
        <div class="meal-grid">
            <?php foreach ($related as $meal) include 'includes/meal-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
