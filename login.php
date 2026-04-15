<?php
// Enable error reporting temporarily for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 to see errors
ini_set('log_errors', 1);

// Start output buffering to prevent any accidental output before headers
if (!ob_get_level()) {
    @ob_start();
}

// Start session with error handling
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Include database connection
try {
    require_once 'db.php';
} catch (Exception $e) {
    error_log("Error including db.php: " . $e->getMessage());
    die("Database configuration error. Please contact administrator.");
}

$alert_message = '';
$alert_type = '';

// Check database connection
if (!$conn || $conn->connect_error) {
    $alert_message = 'Database connection error. Please contact administrator.';
    $alert_type = 'danger';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $conn && !$conn->connect_error) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);

    // Validation
    if (empty($username) || empty($password)) {
        $alert_message = 'Please insert information';
        $alert_type = 'warning';
    } else {
        // Check user credentials
        $query = "SELECT id, username, fullname, role, password FROM users WHERE username = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt === false) {
            $alert_message = 'Database error. Please try again later.';
            $alert_type = 'danger';
            error_log("Prepare failed: " . $conn->error);
        } else {
            $stmt->bind_param("s", $username);
            
            if (!$stmt->execute()) {
                $alert_message = 'Login failed. Please try again.';
                $alert_type = 'danger';
                error_log("Execute failed: " . $stmt->error);
                $stmt->close();
            } else {
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    
                    // Verify password
                    if (password_verify($password, $user['password'])) {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['fullname'] = $user['fullname'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['logged_in'] = true;

                        // Handle Remember Me
                        if ($remember_me) {
                            // Set cookie for 30 days
                            setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), '/');
                        } else {
                            // Clear cookie if not checked
                            setcookie('remember_username', '', time() - 3600, '/');
                        }

                        $alert_message = 'Login successfully';
                        $alert_type = 'success';

                        // Redirect based on role (use immediate redirect instead of refresh)
                        if (ob_get_level()) {
                            ob_end_clean(); // Clean and end buffer before redirect
                        }
                        if ($user['role'] == 'admin') {
                            header("Location: admin_dashboard.php");
                            exit();
                        } else {
                            header("Location: user_dashboard.php");
                            exit();
                        }
                    } else {
                        $alert_message = 'Login failed. Invalid username or password.';
                        $alert_type = 'danger';
                    }
                } else {
                    $alert_message = 'Login failed. Invalid username or password.';
                    $alert_type = 'danger';
                }
                $stmt->close();
            }
        }
    }
}

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if (ob_get_level()) {
        ob_end_clean(); // Clean and end buffer before redirect
    }
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    } else {
        header("Location: user_dashboard.php");
        exit();
    }
}

// Get remembered username from cookie
$remembered_username = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';

// Clean output buffer before HTML output to prevent Quirks Mode
if (ob_get_level()) {
    ob_clean();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Booking System</title>
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔐</text></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            margin: 20px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 15px;
        }
        .login-header h2 {
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .input-group {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            z-index: 10;
            padding: 5px;
        }
        .password-toggle:hover {
            color: #667eea;
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            font-size: 16px;
            width: 100%;
            color: white;
            transition: transform 0.2s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .user-manual {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        .user-manual h6 {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .user-manual ul {
            margin: 0;
            padding-left: 20px;
            color: #666;
            font-size: 14px;
        }
        .user-manual li {
            margin-bottom: 5px;
        }
        .form-check {
            margin-top: 10px;
            margin-bottom: 15px;
        }
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        .form-check-label {
            color: #555;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="bi bi-box-arrow-in-right"></i>
            <h2>Welcome Back</h2>
            <p class="text-muted">Sign in to your account</p>
        </div>

        <?php if ($alert_message): ?>
            <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $alert_type == 'success' ? 'check-circle' : ($alert_type == 'danger' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
                <?php echo htmlspecialchars($alert_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="user-manual">
            <h6><i class="bi bi-info-circle"></i> User Manual</h6>
            <ul>
                <li>Enter your username and password</li>
                <li>Check "Remember Me" to save your username</li>
                <li>Admin users will be redirected to admin dashboard</li>
                <li>Regular users will be redirected to user dashboard</li>
            </ul>
        </div>

        <form method="POST" action="" id="loginForm">
            <div class="mb-3">
                <label for="username" class="form-label">
                    <i class="bi bi-person"></i> Username
                </label>
                <input type="text" class="form-control" id="username" name="username" 
                       placeholder="Enter your username" required 
                       value="<?php echo htmlspecialchars($remembered_username); ?>">
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="bi bi-lock"></i> Password
                </label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me"
                       <?php echo $remembered_username ? 'checked' : ''; ?>>
                <label class="form-check-label" for="remember_me">
                    Remember Me
                </label>
            </div>

            <button type="submit" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Login
            </button>
        </form>

        <div class="register-link">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('bi-eye');
                eyeIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('bi-eye-slash');
                eyeIcon.classList.add('bi-eye');
            }
        }

        // Auto-dismiss alert after 5 seconds (except for success which redirects)
        <?php if ($alert_message && $alert_type != 'success'): ?>
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>

