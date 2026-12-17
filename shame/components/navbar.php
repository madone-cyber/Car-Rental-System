<?php /* navbar.php */ ?>
<nav>
    <div class="logo">
        <img src="images/logo.png" alt="Logo">
        <span>SHAME Car Rental</span>
    </div>
    <div class="nav-links">
        <a href="homepage.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'homepage.php') ? 'active': ''; ?>">Home</a>
        <a href="cars.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'cars.php')? 'active': ''; ?>">Cars</a>
        <a href="about.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'about.php')? 'active': ''; ?>">About</a>
        <a href="contact.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active': ''; ?>">Contact</a>
    </div>
    <div class="nav-auth">
        <?php if (isset($_SESSION['user_name'])): ?>
            <a href="dashboard.php" style="text-decoration: none;">
                <span class="profile-name">Hi, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
            </a>
        <?php else: ?>
            <a href="index.php" class="btn-orange" style="padding: 8px 18px; font-size: 14px;">Sign In</a>
        <?php endif; ?>
    </div>
</nav>