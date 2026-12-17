<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "2006";
$db   = "mydb";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$remember_email = isset($_COOKIE['remember_user']) ? $_COOKIE['remember_user'] : "";

// Status Tracking Variables
$login_error = "";
$reg_error = "";
$reg_success = "";
$show_register_view = false;
$selected_role = $_POST['login_role'] ?? $_GET['role'] ?? '';
if (!in_array($selected_role, ['admin', 'customer'], true)) {
    $selected_role = '';
}

if (isset($_POST['register_submit'])) {
    $selected_role = 'customer';
    $show_register_view = true; 
    $user_id = trim($_POST["user_id"] ?? "");
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["reg_email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");       
    $password_raw = $_POST["reg_password"] ?? "";

    $password_regex = '/^(?=.*[A-Z])(?=.*[\W_]).{8,}$/';
    $phone = preg_replace('/\D/', '', $phone);

    if (!preg_match("/^[0-9]{10,11}$/", $phone)) {
        $reg_error = "Invalid phone number format.";
    }
    elseif (!preg_match("/^[0-9]{12}$/", $user_id)) {
        $reg_error = "Invalid IC format.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $reg_error = "Invalid email format.";
    }
    elseif (!preg_match($password_regex, $password_raw)) {
        $reg_error = "Password must meet requirements.";
    }
    // Check if the file was actually uploaded without errors
    elseif (!isset($_FILES['license_image']) || $_FILES['license_image']['error'] !== UPLOAD_ERR_OK) {
        $reg_error = "Please upload a valid driving license image.";
    }
    else {
        $checkEmail = $conn->prepare("SELECT user_id FROM user WHERE user_email = ? OR user_id = ?");
        $checkEmail->bind_param("ss", $email, $user_id);
        $checkEmail->execute();

        if ($checkEmail->get_result()->num_rows > 0) {
            $reg_error = "Email or IC number has already been registered.";
        } else {
            // Process and Save License Image
            $uploadDir = "uploads/licenses/";
            
            // Create the directory if it doesn't exist yet
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = time() . "_" . basename($_FILES['license_image']['name']);
            $targetFile = $uploadDir . $fileName;
            $allowed = ['jpg','jpeg','png'];

            $ext = strtolower(pathinfo($_FILES['license_image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $reg_error = "Only JPG, JPEG and PNG files are allowed.";
            } else {
                if (move_uploaded_file($_FILES['license_image']['tmp_name'], $targetFile)) {
                    $license_image = $targetFile;
                    $password = password_hash($password_raw, PASSWORD_DEFAULT);

                    // --- INTEGRATED YOUR CUSTOM INSERT QUERY HERE ---
                    $stmt = $conn->prepare("INSERT INTO user 
                        (user_name, user_email, user_password, user_phone, user_id, license_image, verify_status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'PENDING')");
                    
                    // Binding the 6 parameters (Using $user_id as your license_number entry)
                    $stmt->bind_param("ssssss", $name, $email, $password, $phone, $user_id, $license_image);

                    if ($stmt->execute()) {
                        $reg_success = "Registration successful! Please login below.";
                        $show_register_view = false;
                        $remember_email = $email;
                        $_POST = array(); 
                    } else {
                        $reg_error = "An error occurred while setting up your credentials. Please try again.";
                    }
                    $stmt->close();
                } else {
                    $reg_error = "Failed to upload license image. Please try again.";
                }
            } // <--- Added missing closing brace for the else statement here
        }
        $checkEmail->close();
    }
}

if (isset($_POST['login_submit'])) {
    $email = trim($_POST["login_email"] ?? '');
    if (!in_array($selected_role, ['admin', 'customer'], true)) {
        $login_error = "Please select Admin or Customer before signing in.";
    }
    $password = $_POST["login_password"];
    
    $stmt = $conn->prepare("SELECT * FROM user WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (empty($login_error) && password_verify($password, $row["user_password"]) && strtolower((string)($row['role'] ?? 'customer')) === $selected_role) {
            
            if (isset($_POST['remember_me'])) {
               setcookie("remember_user", $email, time() + (86400 * 30), "/", "", true, true);
            } else {
                setcookie("remember_user", "", time() - 3600, "/");
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['user_name'] = $row['user_name'];
            $_SESSION['role'] = $row['role']; 

            $stmt->close();
            $conn->close();

            if ($_SESSION['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                $_SESSION['just_logged_in'] = true;
                header("Location: homepage.php");
            }
            exit();
        }
    }
    if (empty($login_error)) {
        $login_error = "Invalid credentials or incorrect account type. Please try again.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHAME Car Rental - Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-layout">

<div class="main-container">
    <div class="left-panel">
        <div class="brand-box">
            <img src="images/logo.png?v=2" alt="Brand Logo" onerror="this.style.display='none'">
        </div>
        <h1 style="color: white;">Your Journey <br> Starts Here</h1>
        <p>Good condition. Affordable prices. Seamless experience with SHAME Car Rental.</p>
    </div>

    <div class="right-panel">
        <div class="form-content">
            
            <div id="roleForm" class="form <?php echo $selected_role === '' && !$show_register_view ? 'active' : ''; ?>">
                <h2>Welcome Back</h2>
                <p class="subtitle">How would you like to sign in?</p>
                <div class="role-options">
                    <button type="button" class="role-option" onclick="selectRole('admin')">
                        <i class="fas fa-user-shield"></i><strong>Admin</strong><span>Manage the rental system</span>
                    </button>
                    <button type="button" class="role-option" onclick="selectRole('customer')">
                        <i class="fas fa-user"></i><strong>Customer</strong><span>Browse and book cars</span>
                    </button>
                </div>
            </div>

            <div id="loginForm" class="form <?php echo $selected_role !== '' && !$show_register_view ? 'active' : ''; ?>">
                <button type="button" class="role-back" onclick="showRoles()"><i class="fas fa-arrow-left"></i> Change role</button>
                <h2 id="loginHeading"><?php echo $selected_role === 'admin' ? 'Admin Sign In' : 'Customer Sign In'; ?></h2>
                <p class="subtitle">Welcome back! Please enter your details.</p>

                <?php if (!empty($reg_success)): ?>
                    <div class="success-box" style="background-color: #e6f4ea !important; border: 1px solid #b7e1cd !important; padding: 12px 15px !important; border-radius: 6px !important; margin-bottom: 20px !important; font-size: 0.9rem !important; display: flex !important; align-items: center !important; gap: 10px !important;">
                        <i class="fas fa-check-circle" style="color: #137333 !important;"></i>
                        <span style="color: #137333 !important; font-weight: 500 !important;"><?php echo htmlspecialchars($reg_success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="login_role" id="loginRole" value="<?php echo htmlspecialchars($selected_role); ?>">
                    <div class="input-group">
                        <label>Email Address</label>
                        <div class="field-wrap">
                            <i class="far fa-envelope left-icon"></i>
                            <input type="email" id="login_email" name="login_email" placeholder="Enter your email" value="<?php echo htmlspecialchars($remember_email); ?>" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Password</label>
                        <div class="field-wrap">
                            <i class="fas fa-lock left-icon"></i>
                            <input type="password" name="login_password" id="login_pass" placeholder="••••••••" required>
                            <i class="far fa-eye toggle-password" onclick="togglePass('login_pass', this)"></i>
                        </div>
                    </div>

                    <div class="options-row">
                        <label class="checkbox-group">
                            <input type="checkbox" name="remember_me" <?php echo isset($_COOKIE['remember_user']) ? 'checked' : ''; ?>> Remember me
                        </label>
                    </div>

                    <button type="submit" name="login_submit" class="btn-main">Sign In</button>
                </form>
                <p class="switch-text" id="customerSignup" <?php echo $selected_role === 'admin' ? 'style="display:none"' : ''; ?>>Don't have an account? <span onclick="showRegister()">Sign up</span></p>
            </div>

            <div id="registerForm" class="form <?php echo $show_register_view ? 'active' : ''; ?>">
                <h2>Create Account</h2>
                <p class="subtitle">Join us to start booking your next ride.</p>

                <form method="POST" enctype="multipart/form-data">
                    <div class="input-group">
                        <label>IC Number (12 Digits)</label>
                        <div class="field-wrap">
                            <i class="far fa-id-card left-icon"></i>
                            <input type="text" id="reg_ic" name="user_id" maxlength="12" pattern="[0-9]{12}" title="Please enter 12 digits only." placeholder="e.g. 000101101234" value="<?php echo htmlspecialchars($_POST['user_id'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Full Name</label>
                        <div class="field-wrap">
                            <i class="far fa-user left-icon"></i>
                            <input type="text" name="name" placeholder="John Doe" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Email</label>
                        <div class="field-wrap">
                            <i class="far fa-envelope left-icon"></i>
                            <input type="email" id="reg_email" name="reg_email" placeholder="john@example.com" value="<?php echo htmlspecialchars($_POST['reg_email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <div class="field-wrap">
                            <i class="fas fa-phone-alt left-icon"></i>
                            <input type="text" id="reg_phone" name="phone" pattern="[0-9]{10,11}" title="Please enter 10 or 11 digits only." placeholder="0123456789" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required> 
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Driving License Image</label>
                        <div class="field-wrap">
                            <i class="far fa-address-card left-icon"></i>
                            <input type="file" id="license_image" name="license_image" accept=".jpg,.jpeg,.png" style="padding-left: 45px; padding-top: 12px;" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="field-wrap">
                            <i class="fas fa-lock left-icon"></i>
                            <input type="password" 
                                   name="reg_password" 
                                   id="reg_pass" 
                                   placeholder="Please Enter Password bodo" 
                                   pattern="^(?=.*[A-Z])(?=.*[\W_]).{8,}$"
                                   title="Password must be at least 8 characters long, contain at least 1 uppercase letter, and at least 1 symbol."
                                   required>
                            <i class="far fa-eye toggle-password" onclick="togglePass('reg_pass', this)"></i>
                        </div>
                        <span class="password-hint" style="font-size: 0.75rem; color: #666; margin-top: 5px; display: block;">
                            <i class="fas fa-info-circle"></i> Password must contain a minimum of 8 characters, 1 uppercase letter, and 1 symbol.
                        </span>
                    </div>
                    <button type="submit" name="register_submit" class="btn-main">Create Account</button>
                </form>
                <p class="switch-text">Already have an account? <span onclick="showLogin()">Login</span></p>
            </div>

        </div>
    </div>
</div>

<script>
    function togglePass(inputId, icon) {
        const input = document.getElementById(inputId);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        }
    }
    function selectRole(role) {
        document.getElementById('loginRole').value = role;
        document.getElementById('loginHeading').textContent = role === 'admin' ? 'Admin Sign In' : 'Customer Sign In';
        document.getElementById('customerSignup').style.display = role === 'admin' ? 'none' : '';
        document.getElementById('roleForm').classList.remove('active');
        document.getElementById('registerForm').classList.remove('active');
        document.getElementById('loginForm').classList.add('active');
    }
    function showRoles() {
        document.getElementById('loginForm').classList.remove('active');
        document.getElementById('registerForm').classList.remove('active');
        document.getElementById('roleForm').classList.add('active');
        document.getElementById('loginRole').value = '';
    }
    function showRegister() {
        document.getElementById("loginForm").classList.remove("active");
        document.getElementById("registerForm").classList.add("active");
    }
    function showLogin() {
        selectRole('customer');
        document.getElementById("registerForm").classList.remove("active");
        document.getElementById("loginForm").classList.add("active");
    }
    <?php if (!empty($login_error)): ?>
    const loginPass = document.getElementById("login_pass");
    loginPass.setCustomValidity("<?php echo addslashes($login_error); ?>");
    loginPass.reportValidity();

    loginPass.addEventListener("input", function () {
        loginPass.setCustomValidity("");
    });
<?php endif; ?>

<?php if (!empty($reg_error)): ?>
    const regErrorMessage = "<?php echo addslashes($reg_error); ?>";

    let regTarget = document.getElementById("reg_email");

    if (regErrorMessage.includes("phone")) {
    regTarget = document.getElementById("reg_phone");
    } else if (regErrorMessage.includes("IC")) {
    regTarget = document.getElementById("reg_ic");
    } else if (regErrorMessage.includes("license") || regErrorMessage.includes("JPG") || regErrorMessage.includes("PNG")) {
    regTarget = document.getElementById("license_image");
    } else if (regErrorMessage.includes("Password")) {
    regTarget = document.getElementById("reg_pass");
    } else if (regErrorMessage.includes("Email")) {
    regTarget = document.getElementById("reg_email");
    }

    regTarget.setCustomValidity(regErrorMessage);
    regTarget.reportValidity();

    regTarget.addEventListener("input", function () {
        regTarget.setCustomValidity("");
    });
    regTarget.addEventListener("change", function () {
        regTarget.setCustomValidity("");
    });
<?php endif; ?>
</script>
</body>
</html>