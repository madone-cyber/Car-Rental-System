<?php 
// admin_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']); 
?>
<div class="sidebar">
    <div class="logo">
        <img src="images/logo.png" alt="Logo">
        <span>SHAME Rental</span>
    </div>
    
    <ul class="nav-menu">
        <li class="<?php echo ($current_page == 'admin_dashboard.php') ? 'active' : ''; ?>">
            <a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_users.php') ? 'active' : ''; ?>">
            <a href="admin_users.php"><i class="fas fa-users"></i> Users</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_cars.php') ? 'active' : ''; ?>">
            <a href="admin_cars.php"><i class="fas fa-car"></i> Cars</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_bookings.php') ? 'active' : ''; ?>">
            <a href="admin_bookings.php"><i class="fas fa-book"></i> Bookings</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_payments.php') ? 'active' : ''; ?>">
            <a href="admin_payments.php"><i class="fas fa-credit-card"></i> Payments</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_penalties.php') ? 'active' : ''; ?>">
            <a href="admin_penalties.php"><i class="fas fa-exclamation-triangle"></i> Penalties</a>
        </li>
        <li class="<?php echo ($current_page == 'admin_refunds.php') ? 'active' : ''; ?>">
            <a href="admin_refunds.php"><i class="fas fa-hand-holding-usd"></i> Refunds</a>
        </li>
    </ul>
    
    <a href="#" class="logout-link" id="openLogoutModal"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>