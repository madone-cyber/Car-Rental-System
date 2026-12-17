<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

// Fetch Admin Name for Profile Dropdown
$admin_id = $_SESSION['user_id'] ?? '060220040077';
$admin_q = $conn->prepare("SELECT user_name FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id);
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();

$adminName = $admin_data['user_name'] ?? $_SESSION['admin_name'] ?? 'Admin';
$firstName = htmlspecialchars(explode(' ', $adminName)[0]);

// Add Car
if (isset($_POST['add_car'])) {
    $car_id = trim($_POST['car_id']);
    $car_name = trim($_POST['car_name']);
    $brand = trim($_POST['car_brand']);
    $model = trim($_POST['car_model']);
    $price_per_hour = $_POST['price_per_hour'];
    $availability_status = $_POST['availability_status'];

    $image_name = "";

    if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === 0) {
        $upload_dir = "uploads/cars/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_tmp = $_FILES['car_image']['tmp_name'];
        $file_name = basename($_FILES['car_image']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_ext, $allowed_ext)) {
            $image_name = time() . "_" . uniqid() . "." . $file_ext;
            move_uploaded_file($file_tmp, $upload_dir . $image_name);
        }
    }

    $stmt = $conn->prepare("INSERT INTO car 
        (car_id, car_name, car_brand, car_model, price_per_hour, availability_status, car_image) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param(
        "ssssdss",
        $car_id,
        $car_name,
        $brand,
        $model,
        $price_per_hour,
        $availability_status,
        $image_name
    );

    $stmt->execute();
    $stmt->close();

    header("Location: admin_cars.php");
    exit();
}

// Update Car Details
if (isset($_POST['edit_car'])) {
    $car_id = $_POST['car_id'];
    $car_name = trim($_POST['car_name']);
    $brand = trim($_POST['car_brand']);
    $model = trim($_POST['car_model']);
    $price_per_hour = $_POST['price_per_hour'];
    $availability_status = $_POST['availability_status'];

    $stmt = $conn->prepare("UPDATE car 
        SET car_name=?, car_brand=?, car_model=?, price_per_hour=?, availability_status=? 
        WHERE car_id=?");

    $stmt->bind_param(
        "sssdss",
        $car_name,
        $brand,
        $model,
        $price_per_hour,
        $availability_status,
        $car_id
    );

    $stmt->execute();
    $stmt->close();

    header("Location: admin_cars.php");
    exit();
}

// Delete Car
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];

    $stmt = $conn->prepare("DELETE FROM car WHERE car_id = ?");
    $stmt->bind_param("s", $del_id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin_cars.php");
    exit();
}

$cars = $conn->query("SELECT * FROM car ORDER BY car_brand ASC, car_model ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Fleet - SHAME Rental</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="dashboard-layout">

<?php include 'admin_sidebar.php'; ?>

<div class="main-content">

    <div class="header">
        <h1>Fleet Operations Management</h1>

        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?= $firstName ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>

            <div id="myDropdown" class="dropdown-content">
                <a href="admin_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="#" class="delete-opt" id="openDeleteModal">
                    <i class="fas fa-trash-alt"></i> Delete Account
                </a>
            </div>
        </div>
    </div>

    <div class="add-car-toolbar">
        <button class="btn-main" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Accession New Car
        </button>
    </div>

    <div class="data-table-section fleet-table-section">
        <h2>Active Rental Fleet</h2>

        <table>
            <thead>
                <tr>
                    <th>Car ID</th>
                    <th>Name</th>
                    <th>Brand / Model</th>
                    <th>Hourly Rate</th>
                    <th>Status</th>
                    <th>Action Control</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($cars && $cars->num_rows > 0): ?>
                <?php while ($c = $cars->fetch_assoc()): ?>
                    <tr>

                        <td><strong><?php echo htmlspecialchars($c['car_id']); ?></strong></td>

                        <td><?php echo htmlspecialchars($c['car_name']); ?></td>

                        <td>
                            <?php echo htmlspecialchars($c['car_brand'] . ' ' . $c['car_model']); ?>
                        </td>

                        <td>
                            RM <?php echo number_format($c['price_per_hour'], 2); ?>/hr
                        </td>

                        <td>
                            <span class="badge <?php echo ($c['availability_status'] == 'Available') ? 'badge-completed' : (($c['availability_status'] == 'Rented') ? 'badge-warning' : 'badge-cancelled'); ?>">
                                <?php echo htmlspecialchars($c['availability_status']); ?>
                            </span>
                        </td>

                        <td>
                            <button class="btn-action btn-approve"
                                    onclick='openEditModal(<?php echo json_encode($c); ?>)'
                                    title="Edit Car">
                                <i class="fas fa-edit"></i>
                            </button>

                            <a href="#"
                               class="btn-action btn-cancel"
                               onclick="openDeleteCarModal('<?php echo htmlspecialchars($c['car_id'], ENT_QUOTES); ?>')"
                               title="Delete Car">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; color:#9ca3af;">
                        No record data found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD CAR MODAL -->
<div id="addCarModal" class="delete-modal-overlay">
    <div class="delete-modal-box car-modal-box">
        <h2 style="margin-top:0;">Add Fleet Vehicle</h2>

        <form method="POST" enctype="multipart/form-data">

            <div class="input-group" style="margin-bottom:12px;">
                <label>Car ID</label>
                <input type="text"
                       name="car_id"
                       placeholder="e.g. C001"
                       required
                       class="modal-form-input">
            </div>

            <div class="input-group" style="margin-bottom:12px;">
                <label>Car Custom Name</label>
                <input type="text"
                       name="car_name"
                       placeholder="e.g. Myvi Advance"
                       required
                       class="modal-form-input">
            </div>

            <div class="input-group" style="margin-bottom:12px;">
                <label>Vehicle Image</label>
                <input type="file"
                       name="car_image"
                       accept="image/*"
                       required
                       class="modal-form-input">
            </div>

            <div class="modal-form-row">
                <div class="modal-form-col">
                    <label>Brand</label>
                    <input type="text"
                           name="car_brand"
                           placeholder="e.g. Perodua"
                           required
                           class="modal-form-input">
                </div>

                <div class="modal-form-col">
                    <label>Model</label>
                    <input type="text"
                           name="car_model"
                           placeholder="e.g. Myvi"
                           required
                           class="modal-form-input">
                </div>
            </div>

            <div class="modal-form-row">
                <div class="modal-form-col">
                    <label>Price Per Hour (RM)</label>
                    <input type="number"
                           step="0.01"
                           name="price_per_hour"
                           required
                           class="modal-form-input">
                </div>

                <div class="modal-form-col">
                    <label>Initial Status</label>
                    <select name="availability_status" class="modal-form-select">
                        <option value="Available">Available</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
            </div>

            <div class="modal-action-row">
                <button type="button"
                        class="btn-main"
                        onclick="closeAddModal()"
                        style="background:#9ca3af;">
                    Cancel
                </button>

                <button type="submit"
                        name="add_car"
                        class="btn-main">
                    Register Car
                </button>
            </div>

        </form>
    </div>
</div>

<!-- EDIT CAR MODAL -->
<div id="editCarModal" class="delete-modal-overlay">
    <div class="delete-modal-box" style="text-align:left; max-width:500px;">
        <h2 style="margin-top:0;">Modify Fleet Details</h2>

        <form method="POST">
            <input type="hidden" name="car_id" id="edit_car_id">

            <div class="input-group" style="margin-bottom:12px;">
                <label>Car Distinct Name</label>
                <input type="text"
                       name="car_name"
                       id="edit_car_name"
                       required
                       class="modal-form-input">
            </div>

            <div class="modal-form-row">
                <div class="modal-form-col">
                    <label>Brand</label>
                    <input type="text"
                           name="car_brand"
                           id="edit_car_brand"
                           required
                           class="modal-form-input">
                </div>

                <div class="modal-form-col">
                    <label>Model</label>
                    <input type="text"
                           name="car_model"
                           id="edit_car_model"
                           required
                           class="modal-form-input">
                </div>
            </div>

            <div class="modal-form-row">
                <div class="modal-form-col">
                    <label>Price Per Hour (RM)</label>
                    <input type="number"
                           step="0.01"
                           name="price_per_hour"
                           id="edit_price_per_hour"
                           required
                           class="modal-form-input">
                </div>

                <div class="modal-form-col">
                    <label>Availability Condition</label>
                    <select name="availability_status"
                            id="edit_availability_status"
                            class="modal-form-select">
                        <option value="Available">Available</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
            </div>

            <div class="modal-action-row">
                <button type="button"
                        class="btn-main"
                        onclick="closeEditModal()"
                        style="background:#9ca3af;">
                    Cancel
                </button>

                <button type="submit"
                        name="edit_car"
                        class="btn-main">
                    Update Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CAR MODAL -->
<div id="deleteCarModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap" style="background:#fee2e2;">
            <i class="fas fa-trash-alt" style="color:#ef4444;"></i>
        </div>

        <h2>Remove Car From Database?</h2>
        <p>Are you sure you want to remove this vehicle safely from the fleet?</p>

        <div class="delete-modal-btns">
            <button type="button"
                    class="delete-modal-btn btn-cancel-delete"
                    onclick="closeDeleteCarModal()">
                Cancel
            </button>

            <a id="confirmCarDeleteBtn"
               href="#"
               class="delete-modal-btn btn-confirm-delete"
               style="flex:1; text-align:center; text-decoration:none; background:#ef4444;">
                Yes, Remove
            </a>
        </div>
    </div>
</div>

<!-- DELETE ACCOUNT MODAL -->
<div id="deleteAccountModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <h2>Delete Admin Account Permanently?</h2>
        <p>Are you absolutely sure? This action cannot be undone.</p>

        <div class="delete-modal-btns">
            <button type="button"
                    class="delete-modal-btn btn-cancel-delete"
                    id="closeDeleteModal">
                Cancel
            </button>

            <form action="delete_account.php" method="POST" style="flex:1; margin:0;">
                <button type="submit"
                        name="confirm_delete"
                        class="delete-modal-btn btn-confirm-delete">
                    Yes, Delete
                </button>
            </form>
        </div>
    </div>
</div>

<!-- LOGOUT MODAL -->
<div id="logoutConfirmationModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap" style="background:#fee2e2;">
            <i class="fas fa-sign-out-alt" style="color:#ef4444;"></i>
        </div>

        <h2>Confirm Logout</h2>
        <p>Are you sure you want to log out?</p>

        <div class="delete-modal-btns">
            <button type="button"
                    class="delete-modal-btn btn-cancel-delete"
                    id="closeLogoutModal">
                Cancel
            </button>

            <a href="logout.php"
               class="delete-modal-btn btn-confirm-delete"
               style="flex:1; text-align:center; text-decoration:none; background:#ef4444;">
                Log Out
            </a>
        </div>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('addCarModal').style.display = 'flex';
    }

    function closeAddModal() {
        document.getElementById('addCarModal').style.display = 'none';
    }

    function openEditModal(car) {
        document.getElementById('edit_car_id').value = car.car_id;
        document.getElementById('edit_car_name').value = car.car_name;
        document.getElementById('edit_car_brand').value = car.car_brand;
        document.getElementById('edit_car_model').value = car.car_model;
        document.getElementById('edit_price_per_hour').value = car.price_per_hour;
        document.getElementById('edit_availability_status').value = car.availability_status;
        document.getElementById('editCarModal').style.display = 'flex';
    }

    function closeEditModal() {
        document.getElementById('editCarModal').style.display = 'none';
    }

    function openDeleteCarModal(carId) {
        const encodedId = encodeURIComponent(carId);
        document.getElementById('confirmCarDeleteBtn').href = 'admin_cars.php?delete_id=' + encodedId;
        document.getElementById('deleteCarModal').style.display = 'flex';
    }

    function closeDeleteCarModal() {
        document.getElementById('deleteCarModal').style.display = 'none';
    }

    function toggleDropdown() {
        document.getElementById("myDropdown").classList.toggle("show");
    }

    window.onclick = function(event) {
        if (!event.target.closest('.profile-btn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");

            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) {
                    dropdowns[i].classList.remove('show');
                }
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const openDeleteBtn = document.getElementById('openDeleteModal');
        const closeDeleteBtn = document.getElementById('closeDeleteModal');
        const deleteModal = document.getElementById('deleteAccountModal');

        const openLogoutBtn = document.getElementById('openLogoutModal');
        const closeLogoutBtn = document.getElementById('closeLogoutModal');
        const logoutModal = document.getElementById('logoutConfirmationModal');

        if (openDeleteBtn && deleteModal) {
            openDeleteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                deleteModal.style.display = 'flex';
            });
        }

        if (closeDeleteBtn) {
            closeDeleteBtn.addEventListener('click', function() {
                deleteModal.style.display = 'none';
            });
        }

        if (openLogoutBtn && logoutModal) {
            openLogoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                logoutModal.style.display = 'flex';
            });
        }

        if (closeLogoutBtn) {
            closeLogoutBtn.addEventListener('click', function() {
                logoutModal.style.display = 'none';
            });
        }
    });
</script>

</body>
</html>

<?php $conn->close(); ?>