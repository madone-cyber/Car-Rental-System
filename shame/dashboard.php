<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// FETCH METRICS
$stats_query = "
    SELECT 
        COUNT(booking_id) as total_bookings,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_rentals
    FROM booking 
    WHERE user_id = ?";

$stmt = $conn->prepare($stats_query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$main_stats = $stmt->get_result()->fetch_assoc();
$total_bookings = $main_stats['total_bookings'] ?? 0;
$active_rentals = $main_stats['active_rentals'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(r.refund_amount) as total FROM refund r JOIN booking b ON r.booking_id = b.booking_id WHERE b.user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$refund_amount = $stmt->get_result()->fetch_assoc()['total'] ?? 0.00;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM penalty p JOIN booking b ON p.booking_id = b.booking_id WHERE b.user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$penalty_count = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Monthly spending analytics
$stmt = $conn->prepare("
    SELECT DATE_FORMAT(payment_date, '%b %Y') AS month_name,
           SUM(payment_amount) AS total_spent
    FROM payment p
    JOIN booking b ON p.booking_id = b.booking_id
    WHERE b.user_id = ?
    AND p.payment_status IN ('Paid', 'Partially Refunded')
    GROUP BY YEAR(payment_date), MONTH(payment_date)
    ORDER BY YEAR(payment_date), MONTH(payment_date)
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$spending_result = $stmt->get_result();

$month_labels = [];
$spending_values = [];

while ($row = $spending_result->fetch_assoc()) {
    $month_labels[] = $row['month_name'];
    $spending_values[] = (float)$row['total_spent'];
}
$stmt->close();


// Most rented car analytics
$stmt = $conn->prepare("
    SELECT CONCAT(c.car_brand, ' ', c.car_model) AS car_name,
           COUNT(b.booking_id) AS total_rented
    FROM booking b
    JOIN car c ON b.car_id = c.car_id
    WHERE b.user_id = ?
    GROUP BY b.car_id
    ORDER BY total_rented DESC
    LIMIT 5
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$car_result = $stmt->get_result();

$car_labels = [];
$car_values = [];

while ($row = $car_result->fetch_assoc()) {
    $car_labels[] = $row['car_name'];
    $car_values[] = (int)$row['total_rented'];
}
$stmt->close();
// RECENT TRANSACTIONS LEDGER
$stmt = $conn->prepare("SELECT b.*, c.car_model, c.car_brand, c.price_per_hour, p.payment_status,
                               COALESCE(p.payment_amount, CEIL(TIMESTAMPDIFF(SECOND, b.start_time, b.end_time) / 3600) * c.price_per_hour) AS display_price 
                        FROM booking b 
                        JOIN car c ON b.car_id = c.car_id 
                        LEFT JOIN payment p ON b.booking_id = p.booking_id 
                        WHERE b.user_id = ? 
                        ORDER BY b.booking_date DESC LIMIT 5"); 
$stmt->bind_param("s", $user_id);
$stmt->execute();
$recent_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content">
    <div class="header">
        <h1>Dashboard Overview</h1>
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="profile_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="#" class="delete-opt" id="openDeleteModal"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </div>
        </div>
    </div>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon icon-blue"><i class="fas fa-book"></i></div>
            <div class="metric-info"><h3><?php echo $total_bookings; ?></h3><p>Total Bookings</p></div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-green"><i class="fas fa-car"></i></div>
            <div class="metric-info"><h3><?php echo $active_rentals; ?></h3><p>Active Rentals</p></div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-yellow"><i class="fas fa-hand-holding-usd"></i></div>
            <div class="metric-info"><h3>RM <?php echo number_format($refund_amount, 2); ?></h3><p>Total Refunds</p></div>
        </div>
        <div class="metric-card">
            <div class="metric-icon icon-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="metric-info"><h3><?php echo $penalty_count; ?></h3><p>Penalties Hit</p></div>
        </div>
    </div>
    <div class="analytics-grid">
    <div class="analytics-card">
        <h2>Monthly Spending</h2>
        <canvas id="monthlySpendingChart"></canvas>
    </div>

    <div class="analytics-card">
        <h2>Cars Booked</h2>
        <canvas id="mostRentedChart"></canvas>
    </div>
</div>
    <div class="data-table-section">
        <h2>Recent Transactions Ledger</h2>
        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Vehicle Model</th>
                    <th>Pick-up Date & Time</th> 
                    <th>Return Date & Time</th>  
                    <th>Payment</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if($recent_result && $recent_result->num_rows > 0): ?>
                    <?php while($row = $recent_result->fetch_assoc()): 
                        $displayStatus = $row['status'];
                        if ($row['status'] === 'Pending' && isset($row['payment_status']) && $row['payment_status'] === 'Paid') {
                            $displayStatus = 'Active';
                        }

                        $statusClass = 'badge-completed';
                        if ($displayStatus === 'Active') $statusClass = 'badge-active';
                        if ($displayStatus === 'Pending') $statusClass = 'badge-pending';
                        if ($displayStatus === 'Cancelled') $statusClass = 'badge-cancelled';
                    ?>
                    <tr>
                        <td>#<?php echo str_pad($row['booking_id'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($row['car_brand'] . ' ' . $row['car_model']); ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($row['start_time'])); ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($row['end_time'])); ?></td>
                        <td>RM <?php echo number_format($row['display_price'], 2); ?></td>
                        <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($displayStatus); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; color:#9ca3af;">No record data found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="deleteAccountModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h2>Delete Account Permanently?</h2>
        <p>Are you absolutely sure? This action cannot be undone. All your bookings, active configurations, profiles, and transactional data will be completely erased from our databases.</p>
        
        <div class="delete-modal-btns">
            <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeDeleteModal">Cancel</button>
            <form action="delete_account.php" method="POST" style="flex: 1; margin: 0;">
                <button type="submit" name="confirm_delete" class="delete-modal-btn btn-confirm-delete">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<div id="logoutConfirmationModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap" style="background: #fee2e2;">
            <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i>
        </div>
        <h2>Confirm Logout</h2>
        <p>Are you sure you want to log out?</p>
        
        <div class="delete-modal-btns">
            <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeLogoutModal">Stay Logged In</button>
            <a href="logout.php" class="delete-modal-btn btn-confirm-delete" style="flex: 1; text-align: center; text-decoration: none; background: #ef4444;">Log Out</a>
        </div>
    </div>
</div>

<script>
    function toggleDropdown() { document.getElementById("myDropdown").classList.toggle("show"); }
    
    window.onclick = function(event) {
        if (!event.target.closest('.profile-btn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) dropdowns[i].classList.remove('show');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // --- DELETE ACCOUNT MODAL LOGIC ---
        const openDeleteBtn = document.getElementById('openDeleteModal');
        const closeDeleteBtn = document.getElementById('closeDeleteModal');
        const deleteModal = document.getElementById('deleteAccountModal');

        if (openDeleteBtn && deleteModal) {
            openDeleteBtn.addEventListener('click', function(e) {
                e.preventDefault(); 
                document.getElementById("myDropdown").classList.remove("show");
                deleteModal.style.display = 'flex';
            });
        }
        if (closeDeleteBtn) {
            closeDeleteBtn.addEventListener('click', function() {
                deleteModal.style.display = 'none';
            });
        }

        // --- LOGOUT CONFIRMATION MODAL LOGIC ---
        const openLogoutBtn = document.getElementById('openLogoutModal');
        const closeLogoutBtn = document.getElementById('closeLogoutModal');
        const logoutModal = document.getElementById('logoutConfirmationModal');

        if (openLogoutBtn && logoutModal) {
            openLogoutBtn.addEventListener('click', function(e) {
                e.preventDefault(); // Stop instant execution redirect route
                logoutModal.style.display = 'flex';
            });
        }
        if (closeLogoutBtn) {
            closeLogoutBtn.addEventListener('click', function() {
                logoutModal.style.display = 'none';
            });
        }

        // --- GLOBAL OVERLAY CLICK TO CLOSE ---
        window.addEventListener('click', function(e) {
            if (e.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
            if (e.target === logoutModal) {
                logoutModal.style.display = 'none';
            }
        });
    });
</script>







<script>
const monthLabels = <?php echo json_encode($month_labels); ?>;
const spendingValues = <?php echo json_encode($spending_values); ?>;

const carLabels = <?php echo json_encode($car_labels); ?>;
const carValues = <?php echo json_encode($car_values); ?>;


new Chart(document.getElementById('monthlySpendingChart'), {
    type: 'bar',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Total Spent (RM)',
            data: spendingValues
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

new Chart(document.getElementById('mostRentedChart'), {
    type: 'bar',
    data: {
        labels: carLabels,
        datasets: [{
            label: 'Times Rented',
            data: carValues
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
            x: {
                beginAtZero: true
            }
        }
    }
});
</script>
</body>
</html>
<?php 
$conn->close();
?>