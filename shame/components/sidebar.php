<?php 
$current_page = basename($_SERVER['PHP_SELF']); 
?>
<div class="sidebar">
    <div class="logo">
        <img src="images/logo.png" alt="Logo">
        <span>SHAME Rental</span>
    </div>
    <ul class="nav-menu">
        <li class="<?php echo ($current_page == 'dashboard.php')? 'active': ''; ?>">
            <a href="dashboard.php" onclick="window.top.location.href='dashboard.php';"><i class="fas fa-th-large"></i> Dashboard</a>
        </li>
        <li class="<?php echo ($current_page == 'cars.php') ? 'active' : ''; ?>">
            <a href="cars.php" onclick="window.top.location.href='cars.php';"><i class="fas fa-search"></i> Browse Cars</a>
        </li>
        <li class="<?php echo ($current_page == 'mybookings.php')? 'active' : ''; ?>">
            <a href="mybookings.php" onclick="window.top.location.href='mybookings.php';"><i class="far fa-calendar-alt"></i> My Bookings</a>
        </li>
        <li class="<?php echo ($current_page == 'payment.php')? 'active': ''; ?>">
            <a href="payment.php"><i class="fas fa-wallet"></i> Payments</a>
        </li>
        <li class="<?php echo ($current_page == 'refund.php') ? 'active' : ''; ?>">
            <a href="refund.php"><i class="fas fa-hand-holding-usd"></i> Refunds</a>
        </li>
        <li class="<?php echo ($current_page == 'penalty.php')? 'active' : ''; ?>">
            <a href="penalty.php"><i class="fas fa-exclamation-circle"></i> Penalties</a>
        </li>
    </ul>
    <a href="#" class="logout-link" id="openLogoutModal">
    <i class="fas fa-sign-out-alt"></i> Logout
</a>
</div>