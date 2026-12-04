<?php
/* meal-card.php - one meal in the grid. Expects $meal from getMeals(). */
$soldOut = !$meal['in_stock'];
?>
<article class="meal-card<?= $soldOut ? ' unavailable' : '' ?>"
         data-name="<?= e(strtolower($meal['name'] . ' ' . $meal['description'])) ?>">
    <a href="meal.php?id=<?= (int)$meal['meal_id'] ?>" class="meal-img">
        <img src="<?= e(img($meal['image_path'])) ?>" alt="<?= e($meal['name']) ?>" loading="lazy">
        <span class="meal-badge"><?= e($meal['category']) ?></span>
        <?php if ($soldOut): ?><span class="sold-out">Unavailable this week</span><?php endif; ?>
    </a>
    <div class="meal-body">
        <h3><a href="meal.php?id=<?= (int)$meal['meal_id'] ?>"><?= e($meal['name']) ?></a></h3>
        <p class="meal-cal"><?= (int)$meal['calories'] ?> calories</p>
        <?php if ($meal['tags']): ?>
            <div class="tags">
                <?php foreach (explode(', ', $meal['tags']) as $tag): ?><span class="tag"><?= e($tag) ?></span><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="meal-foot">
            <span class="meal-price"><?= money($meal['price']) ?></span>
            <?php if ($soldOut): ?>
                <button class="btn btn-small" disabled>Sold Out</button>
            <?php else: ?>
                <form action="cart.php" method="post" class="add-to-cart">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="meal_id" value="<?= (int)$meal['meal_id'] ?>">
                    <button type="submit" class="btn btn-small">Add +</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
