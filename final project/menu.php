<?php
require_once 'includes/functions.php';

$pageTitle  = 'Menu';
$activePage = 'menu';
$hero = ['title' => "This Week's Menu", 'text' => 'Filter by category, diet type, calories and price, then add meals to your box.'];

/* read filters from the query string */
$filters = [
    'category'  => $_GET['category']  ?? '',
    'tag'       => $_GET['tag']       ?? '',
    'min_cal'   => $_GET['min_cal']   ?? '',
    'max_cal'   => $_GET['max_cal']   ?? '',
    'max_price' => $_GET['max_price'] ?? '',
    'q'         => trim($_GET['q']    ?? ''),
];
foreach (['category', 'tag', 'min_cal', 'max_cal', 'max_price'] as $k) {
    if ($filters[$k] !== '' && !is_numeric($filters[$k])) $filters[$k] = '';
}

require 'includes/header.php';

$meals      = getMeals($filters);
$categories = getCategories();
$tags       = getDietTags();
$cart       = cartDetails();
?>

<div class="container layout">
    <!-- ===== MAIN CONTENT ===== -->
    <section class="content">
        <form class="search-row" action="menu.php" method="get" role="search">
            <?php foreach (['category', 'tag', 'min_cal', 'max_cal', 'max_price'] as $k): if ($filters[$k] !== ''): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= e($filters[$k]) ?>">
            <?php endif; endforeach; ?>
            <input type="search" name="q" id="meal-search" value="<?= e($filters['q']) ?>" placeholder="Search meals..." aria-label="Search meals">
            <button type="submit" class="btn btn-small">Search</button>
        </form>

        <p class="result-count"><span id="result-count"><?= count($meals) ?></span> meal<?= count($meals) === 1 ? '' : 's' ?> found</p>

        <?php if ($meals): ?>
            <div class="meal-grid" id="meal-grid">
                <?php foreach ($meals as $meal) include 'includes/meal-card.php'; ?>
            </div>
        <?php endif; ?>
        <p class="empty" id="no-results" <?= $meals ? 'hidden' : '' ?>>No meals match your filters. <a href="menu.php">Clear filters</a></p>
    </section>

    <!-- ===== SIDEBAR FILTERS ===== -->
    <aside class="sidebar">
        <?php if ($cart['package']): ?>
            <div class="box-progress card">
                <h3>Your <?= e($cart['package']['name']) ?> Box</h3>
                <p><strong><?= $cart['count'] ?></strong> of <?= $cart['allowance'] ?> meals picked</p>
                <div class="progress"><span style="width: <?= min(100, round($cart['count'] / $cart['allowance'] * 100)) ?>%"></span></div>
                <a href="cart.php" class="btn btn-small btn-block">View Cart</a>
            </div>
        <?php endif; ?>

        <form class="filters card" action="menu.php" method="get" id="filter-form">
            <h3>Filter Meals</h3>
            <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>

            <label>Category
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['category_id'] ?>" <?= $filters['category'] == $c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Diet Type
                <select name="tag">
                    <option value="">Any diet</option>
                    <?php foreach ($tags as $t): ?>
                        <option value="<?= (int)$t['tag_id'] ?>" <?= $filters['tag'] == $t['tag_id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <fieldset>
                <legend>Calories</legend>
                <div class="form-row">
                    <input type="number" name="min_cal" min="0" step="50" placeholder="Min" value="<?= e($filters['min_cal']) ?>" aria-label="Minimum calories">
                    <input type="number" name="max_cal" min="0" step="50" placeholder="Max" value="<?= e($filters['max_cal']) ?>" aria-label="Maximum calories">
                </div>
            </fieldset>

            <label>Max Price: <output id="price-out"><?= $filters['max_price'] !== '' ? money($filters['max_price']) : 'Any' ?></output>
                <input type="range" name="max_price" id="max-price" min="5" max="20" step="0.5" value="<?= e($filters['max_price'] !== '' ? $filters['max_price'] : 20) ?>">
            </label>

            <button type="submit" class="btn btn-block">Apply Filters</button>
            <a href="menu.php" class="btn btn-outline btn-block">Clear</a>
        </form>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
