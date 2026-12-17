<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

$admin_id = $_SESSION['user_id'] ?? '060220040077'; 

$admin_q = $conn->prepare("SELECT user_name FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id); 
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();

$adminName = $admin_data['user_name'] ?? $_SESSION['admin_name'] ?? 'Admin';
$firstName = htmlspecialchars(explode(' ', $adminName)[0]);

$totalUsers = $conn->query("SELECT COUNT(*) total FROM user")->fetch_assoc()['total'];
$totalCars = $conn->query("SELECT COUNT(*) total FROM car")->fetch_assoc()['total'];
$totalBookings = $conn->query("SELECT COUNT(*) total FROM booking")->fetch_assoc()['total'];
$totalPayments = $conn->query("SELECT COUNT(*) total FROM payment")->fetch_assoc()['total'];

/* ADMIN ANALYTICS */

// Monthly Revenue
$monthlyRevenue = $conn->query("
    SELECT DATE_FORMAT(payment_date, '%b %Y') AS month_name,
           SUM(payment_amount) AS total_revenue
    FROM payment
    WHERE payment_status = 'Paid'
    GROUP BY YEAR(payment_date), MONTH(payment_date)
    ORDER BY YEAR(payment_date), MONTH(payment_date)
");

$revenue_labels = [];
$revenue_values = [];

while ($row = $monthlyRevenue->fetch_assoc()) {
    $revenue_labels[] = $row['month_name'];
    $revenue_values[] = (float)$row['total_revenue'];
}

// Monthly Bookings
$monthlyBookings = $conn->query("
    SELECT DATE_FORMAT(booking_date, '%b %Y') AS month_name,
           COUNT(*) AS total_bookings
    FROM booking
    GROUP BY YEAR(booking_date), MONTH(booking_date)
    ORDER BY YEAR(booking_date), MONTH(booking_date)
");

$booking_month_labels = [];
$booking_month_values = [];

while ($row = $monthlyBookings->fetch_assoc()) {
    $booking_month_labels[] = $row['month_name'];
    $booking_month_values[] = (int)$row['total_bookings'];
}

// Most Rented Cars
$popularCars = $conn->query("
    SELECT CONCAT(c.car_brand, ' ', c.car_model) AS car_name,
           COUNT(b.booking_id) AS total_rented
    FROM booking b
    JOIN car c ON b.car_id = c.car_id
    GROUP BY b.car_id
    ORDER BY total_rented DESC
    LIMIT 5
");

$car_labels = [];
$car_values = [];

while ($row = $popularCars->fetch_assoc()) {
    $car_labels[] = $row['car_name'];
    $car_values[] = (int)$row['total_rented'];
}

// Financial Distribution
$normalPayments = $conn->query("
    SELECT SUM(payment_amount) AS total
    FROM payment
    WHERE payment_status = 'Paid'
")->fetch_assoc()['total'] ?? 0;

$penaltyIncome = $conn->query("
    SELECT SUM(penalty_amount) AS total
    FROM penalty
    WHERE payment_status = 'Paid'
")->fetch_assoc()['total'] ?? 0;

$financial_labels = ['Rental Payments', 'Penalties'];
$financial_values = [
    (float)$normalPayments,
    (float)$penaltyIncome
];

// Recent bookings
$recentBookings = $conn->query("
    SELECT b.booking_id, u.user_name, c.car_brand, c.car_model, b.booking_date, b.status
    FROM booking b
    JOIN user u ON b.user_id = u.user_id
    JOIN car c ON b.car_id = c.car_id
    ORDER BY b.booking_date DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - SHAME Rental</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dashboard-layout">

<?php include 'admin_sidebar.php'; ?>

<div class="main-content">
    <div class="header">
        <h1>Admin Dashboard Overview</h1>
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?= $firstName ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="admin_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="#" class="delete-opt" id="openDeleteModal"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </div>
        </div>
    </div>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon icon-blue"><i class="fas fa-users"></i></div>
            <div class="metric-info">
                <h3><?= htmlspecialchars($totalUsers) ?></h3>
                <p>Total Users</p>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon icon-green"><i class="fas fa-car"></i></div>
            <div class="metric-info">
                <h3><?= htmlspecialchars($totalCars) ?></h3>
                <p>Total Cars</p>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon icon-yellow"><i class="fas fa-book"></i></div>
            <div class="metric-info">
                <h3><?= htmlspecialchars($totalBookings) ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon icon-red"><i class="fas fa-credit-card"></i></div>
            <div class="metric-info">
                <h3><?= htmlspecialchars($totalPayments) ?></h3>
                <p>Total Payments</p>
            </div>
        </div>
    </div>

    <div class="analytics-grid admin-analytics-grid">
        <div class="analytics-card">
            <h2>Monthly Revenue</h2>
            <canvas id="monthlyRevenueChart"></canvas>
        </div>

        <div class="analytics-card">
            <h2>Monthly Bookings</h2>
            <canvas id="monthlyBookingsChart"></canvas>
        </div>

        <div class="analytics-card">
            <h2>Most Rented Cars</h2>
            <canvas id="popularCarsChart"></canvas>
        </div>

        <div class="analytics-card">
            <h2>Financial Distribution</h2>
            <canvas id="financialChart"></canvas>
        </div>
    </div>

    <div class="data-table-section">
        <h2>Recent Bookings Log</h2>
        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if($recentBookings && $recentBookings->num_rows > 0): ?>
                <?php while($row = $recentBookings->fetch_assoc()): 
                    $statusClass = 'badge-pending';
                    $cleanStatus = strtolower(trim($row['status']));
                    if ($cleanStatus === 'active') $statusClass = 'badge-active';
                    elseif ($cleanStatus === 'completed') $statusClass = 'badge-completed';
                    elseif ($cleanStatus === 'cancelled') $statusClass = 'badge-cancelled';
                ?>
                <tr>
                    <td>#<?= str_pad($row['booking_id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($row['user_name']) ?></td>
                    <td><?= htmlspecialchars($row['car_brand'] . ' ' . $row['car_model']) ?></td>
                    <td><?= date('d M Y', strtotime($row['booking_date'])) ?></td>
                    <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:#9ca3af;">No record data found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleDropdown() { 
    document.getElementById("myDropdown").classList.toggle("show"); 
}

const revenueLabels = <?php echo json_encode($revenue_labels); ?>;
const revenueValues = <?php echo json_encode($revenue_values); ?>;

const bookingMonthLabels = <?php echo json_encode($booking_month_labels); ?>;
const bookingMonthValues = <?php echo json_encode($booking_month_values); ?>;

const carLabels = <?php echo json_encode($car_labels); ?>;
const carValues = <?php echo json_encode($car_values); ?>;

const financialLabels = <?php echo json_encode($financial_labels); ?>;
const financialValues = <?php echo json_encode($financial_values); ?>;

new Chart(document.getElementById('monthlyRevenueChart'), {
    type: 'bar',
    data: {
        labels: revenueLabels,
        datasets: [{
            label: 'Revenue (RM)',
            data: revenueValues
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});

new Chart(document.getElementById('monthlyBookingsChart'), {
    type: 'line',
    data: {
        labels: bookingMonthLabels,
        datasets: [{
            label: 'Bookings',
            data: bookingMonthValues,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});

new Chart(document.getElementById('popularCarsChart'), {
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
            x: { beginAtZero: true }
        }
    }
});

new Chart(document.getElementById('financialChart'), {
    type: 'pie',
    data: {
        labels: financialLabels,
        datasets: [{
            data: financialValues
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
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