<?php
$pageTitle  = 'Smarter Meals. More Protein.';
$activePage = 'home';
require 'includes/header.php';

$featured = getMeals(['limit' => 4]);
$packages = getPackages();
$currentPkgId = currentPackage()['package_id'] ?? null;
?>

<!-- ===== HOME HERO ===== -->
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-text">
            <span class="eyebrow">Fresh, never frozen</span>
            <h1>Smarter Meals.<br><span>More Protein.</span></h1>
            <p class="lead">Chef-made, dietitian-approved meals delivered to your door every week. Heat for 2 minutes and eat &mdash; no shopping, no cooking, no cleanup.</p>
            <p class="offer">Plans from <?= money($packages[0]['price_per_week'] ?? 0) ?>/week <span>&middot; first box ships free</span></p>
            <div class="btn-row">
                <a href="<?= $buildLink ?>" class="btn btn-large">Build Your Box</a>
                <a href="menu.php" class="btn btn-large btn-outline">See the Menu</a>
            </div>
            <p class="fine-print">Skip a week or cancel any time.</p>
        </div>
        <div class="hero-img">
            <img src="<?= e(img('images/meal prep 3.jpg')) ?>" alt="Grilled chicken, quinoa, avocado and fresh vegetables in meal prep containers">
        </div>
    </div>
</section>

<!-- ===== VALUE ICONS ===== -->
<section class="values">
    <div class="container values-grid">
        <div class="value">
            <div class="value-icon" aria-hidden="true">&#9201;</div>
            <div><h3>Ready in 2 Minutes</h3><p>Just heat and eat.</p></div>
        </div>
        <div class="value">
            <div class="value-icon" aria-hidden="true">&#127859;</div>
            <div><h3>Chef-Crafted</h3><p>Cooked fresh every week.</p></div>
        </div>
        <div class="value">
            <div class="value-icon" aria-hidden="true">&#10004;</div>
            <div><h3>Dietitian-Approved</h3><p>Calories and diet tags on every meal.</p></div>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="section">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <div class="steps">
            <div class="step">
                <span class="step-num">1</span>
                <h3>Choose a Package</h3>
                <p>Basic, Standard or Premium &mdash; 5, 10 or 15 meals a week.</p>
            </div>
            <div class="step">
                <span class="step-num">2</span>
                <h3>Build Your Box</h3>
                <p>Filter by category, diet type, calories and price, then fill your box.</p>
            </div>
            <div class="step">
                <span class="step-num">3</span>
                <h3>Heat &amp; Enjoy</h3>
                <p>Pick your delivery day and track your order right to your door.</p>
            </div>
        </div>
        <div class="center">
            <a href="how-it-works.php" class="btn btn-outline">Learn More</a>
        </div>
    </div>
</section>

<!-- ===== FEATURED MEALS (from the database) ===== -->
<section class="section alt">
    <div class="container">
        <h2 class="section-title">This Week's Favorites</h2>
        <div class="meal-grid">
            <?php foreach ($featured as $meal) include 'includes/meal-card.php'; ?>
        </div>
        <div class="center"><a href="menu.php" class="btn">View Full Menu</a></div>
    </div>
</section>

<!-- ===== BENEFITS ===== -->
<section class="section">
    <div class="container split">
        <div class="split-img">
            <img src="<?= e(img('images/meal prep 2.jpg')) ?>" alt="A variety of fresh meal prep containers">
        </div>
        <div class="split-text">
            <h2>Every Box Includes</h2>
            <ul class="checklist big">
                <li><strong>Fresh, never frozen</strong> meals that keep up to 7 days in the fridge</li>
                <li><strong>Calories and diet tags</strong> on every meal &mdash; keto, vegetarian, gluten free and more</li>
                <li><strong>Order tracking</strong> from preparing to delivered</li>
                <li><strong>Total flexibility</strong> &mdash; change your package or cancel any time</li>
            </ul>
            <a href="<?= $buildLink ?>" class="btn">Build Your Box</a>
        </div>
    </div>
</section>

<!-- ===== PACKAGES PREVIEW ===== -->
<section class="section alt" id="packages">
    <div class="container">
        <h2 class="section-title">Pick Your Package</h2>
        <div class="package-grid">
            <?php foreach ($packages as $pkg) include 'includes/package-card.php'; ?>
        </div>
    </div>
</section>

<!-- ===== TESTIMONIALS ===== -->
<section class="section">
    <div class="container">
        <h2 class="section-title">What Customers Say</h2>
        <p class="center muted small">Sample reviews written for this class project.</p>
        <div class="testimonial-track">
            <blockquote class="testimonial">
                <p>&ldquo;I work long shifts and never had time to cook. Now lunch is ready in two minutes.&rdquo;</p>
                <cite>&mdash; Sample customer, San Bernardino</cite>
            </blockquote>
            <blockquote class="testimonial">
                <p>&ldquo;The Korean BBQ beef tastes like takeout but fits my calorie goal.&rdquo;</p>
                <cite>&mdash; Sample customer, Riverside</cite>
            </blockquote>
            <blockquote class="testimonial">
                <p>&ldquo;Being able to filter by keto and calories made building my box easy.&rdquo;</p>
                <cite>&mdash; Sample customer, Fontana</cite>
            </blockquote>
        </div>
    </div>
</section>

<!-- ===== MENU PROMO BANNER ===== -->
<section class="promo-banner">
    <div class="container promo-banner-inner">
        <div>
            <h2>New Meals on the Menu Every Week</h2>
            <p>Entrees, breakfast, sides and more &mdash; something for every goal.</p>
        </div>
        <a href="menu.php" class="btn btn-light">See What's New</a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
