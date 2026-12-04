<?php
$pageTitle  = 'How It Works';
$activePage = 'how';
$hero = ['title' => 'How It Works', 'text' => 'Fresh meals on a simple weekly cycle: choose a package, build a box, and we handle the rest.'];
require 'includes/header.php';
?>

<section class="section">
    <div class="container narrow">
        <ol class="timeline">
            <li>
                <span class="step-num">1</span>
                <div>
                    <h2>Choose a Package</h2>
                    <p>Pick <strong>Basic</strong> (5 meals), <strong>Standard</strong> (10 meals) or <strong>Premium</strong> (15 meals) each week. Your package sets how many meals go in your box and your weekly price.</p>
                    <a href="packages.php">Compare packages &rarr;</a>
                </div>
            </li>
            <li>
                <span class="step-num">2</span>
                <div>
                    <h2>Build Your Box</h2>
                    <p>Browse the menu and filter by category, diet type (keto, vegetarian, gluten free and more), calories and price. Add meals until your box is full. Your cart is saved to your account, so you can finish later.</p>
                    <a href="menu.php">Browse the menu &rarr;</a>
                </div>
            </li>
            <li>
                <span class="step-num">3</span>
                <div>
                    <h2>Pick Your Delivery Day</h2>
                    <p>At checkout, confirm your address and choose a delivery day. Premium members get priority next-day delivery; other packages deliver from two days out. We don't deliver on Sundays.</p>
                </div>
            </li>
            <li>
                <span class="step-num">4</span>
                <div>
                    <h2>Track Your Order</h2>
                    <p>Follow your box from <em>Preparing</em> to <em>Packed</em>, <em>Out for Delivery</em> and <em>Delivered</em> on your order status page.</p>
                </div>
            </li>
            <li>
                <span class="step-num">5</span>
                <div>
                    <h2>Heat &amp; Enjoy</h2>
                    <p>Meals arrive fresh, never frozen, and keep up to 7 days in the fridge. Peel back a corner of the film and microwave for about 2 minutes.</p>
                </div>
            </li>
        </ol>

        <div class="card info-card">
            <h2>Skipping or Changing a Week</h2>
            <p>Busy week? Don't place an order and nothing ships &mdash; there's no charge for weeks you skip. To change how many meals you get, switch packages on the <a href="account.php">My Account</a> page. You can cancel your package there at any time.</p>
        </div>

        <h2 class="section-title spaced" id="faq">Frequently Asked Questions</h2>
        <details>
            <summary>How fresh are the meals?</summary>
            <p>Every meal is cooked by our chefs and delivered fresh, never frozen. Meals keep in the fridge for up to 7 days.</p>
        </details>
        <details>
            <summary>Where do you deliver?</summary>
            <p>Throughout Southern California, including the Inland Empire, Los Angeles and Orange County.</p>
        </details>
        <details>
            <summary>Why is a meal greyed out?</summary>
            <p>That meal is out of stock or off the menu this week. It stays visible so you know it's coming back.</p>
        </details>
        <details>
            <summary>Is my account secure?</summary>
            <p>Yes. Passwords are hashed before they are stored, and every database query uses prepared statements.</p>
        </details>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
