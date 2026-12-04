</main>

<!-- ===== FOOTER ===== -->
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="index.php" class="logo logo-light"><span class="logo-mark">F</span><span class="logo-text">Fresh<span>Prep</span></span></a>
            <p class="footer-about">Chef-made, dietitian-approved meals delivered fresh to your door every week.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <ul>
                <li><a href="menu.php">Menu</a></li>
                <li><a href="packages.php">Packages</a></li>
                <li><a href="how-it-works.php">How It Works</a></li>
                <li><a href="about.php">About the Team</a></li>
            </ul>
        </div>
        <div>
            <h4>Your Account</h4>
            <ul>
                <li><a href="account.php">My Account</a></li>
                <li><a href="orders.php">Order History</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="register.php">Create Account</a></li>
            </ul>
        </div>
        <div>
            <h4>Contact</h4>
            <ul>
                <li><a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></li>
                <li><?= e(SUPPORT_PHONE) ?></li>
                <li>Mon&ndash;Fri 8am&ndash;6pm PT</li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> &middot; IST 4310, Professor Lin &middot; Group 4 &middot; CSUSB</p>
        <p>
            <a href="<?= e(GITHUB_URL) ?>" target="_blank" rel="noopener">GitHub Repository</a>
            &middot; <a href="admin/login.php">Admin Login</a>
        </p>
    </div>
</footer>

<script src="js/main.js"></script>
</body>
</html>
