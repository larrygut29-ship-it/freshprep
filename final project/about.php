<?php
$pageTitle  = 'About the Team';
$activePage = 'about';
$hero = ['title' => 'About the Team', 'text' => 'FreshPrep is the IST 4310 Group 4 final project at Cal State San Bernardino.'];
require 'includes/header.php';

$team = db()->query('SELECT * FROM team_members ORDER BY member_id')->fetchAll();
?>

<section class="section">
    <div class="container">
        <div class="team-grid">
            <?php foreach ($team as $m):
                $initials = implode('', array_map(fn($w) => $w[0], explode(' ', $m['name']))); ?>
                <article class="card team-card">
                    <?php if ($m['photo_path']): ?>
                        <img src="<?= e(img($m['photo_path'])) ?>" alt="<?= e($m['name']) ?>" class="avatar">
                    <?php else: ?>
                        <div class="avatar" aria-hidden="true"><?= e($initials) ?></div>
                    <?php endif; ?>
                    <h3><?= e($m['name']) ?></h3>
                    <p class="role"><?= e($m['role']) ?></p>
                    <p><?= e($m['bio']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="container narrow">
        <h2 class="section-title">About the Project</h2>
        <p>FreshPrep is a database-driven meal-prep delivery website built for <strong>IST 4310</strong> with Professor Lin. Customers create an account, browse meals by category, filter by calories, diet type and price, choose a weekly package, place an order and track it to delivery. Administrators manage the menu, inventory and orders from a protected admin area.</p>
        <div class="tech-grid">
            <div class="card"><h3>Front End</h3><p>HTML5, CSS3 and JavaScript for cart updates, form validation and menu filtering.</p></div>
            <div class="card"><h3>Back End</h3><p>PHP with PDO prepared statements and hashed passwords.</p></div>
            <div class="card"><h3>Database</h3><p>PostgreSQL with foreign keys, constraints and NUMERIC money columns.</p></div>
            <div class="card"><h3>Charts</h3><p>Chart.js on the admin dashboard for sales and inventory summaries.</p></div>
        </div>
        <p class="center"><a href="<?= e(GITHUB_URL) ?>" class="btn btn-outline" target="_blank" rel="noopener">View on GitHub</a></p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
