<?php
// Debug version of login.php with error display enabled
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Start session with error handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'db.php';

$alert_message = '';
$alert_type = '';

// Check database connection
if (!$conn || $conn->connect_error) {
    $alert_message = 'Database connection error: ' . ($conn ? $conn->connect_error : 'Connection object is null');
    $alert_type = 'danger';
    echo "<div style='background: red; color: white; padding: 20px; margin: 20px;'>";
    echo "<h2>Database Connection Error</h2>";
    echo "<p>Error: " . ($conn ? $conn->connect_error : 'Connection failed') . "</p>";
    echo "<p>Please check db.php configuration.</p>";
    echo "</div>";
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
            $alert_message = 'Database error: ' . $conn->error;
            $alert_type = 'danger';
            error_log("Prepare failed: " . $conn->error);
        } else {
            $stmt->bind_param("s", $username);
            
            if (!$stmt->execute()) {
                $alert_message = 'Execute error: ' . $stmt->error;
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
                            setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), '/');
                        } else {
                            setcookie('remember_username', '', time() - 3600, '/');
                        }

                        // Redirect based on role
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Debug - Booking System</title>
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
        .error-box {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login Debug Mode</h2>
        <p class="text-muted">This version shows all errors for debugging</p>
        
        <?php if ($alert_message): ?>
            <div class="alert alert-<?php echo $alert_type; ?>">
                <?php echo htmlspecialchars($alert_message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" 
                       value="<?php echo htmlspecialchars($remembered_username); ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        
        <hr>
        <p><a href="login.php">Back to normal login</a></p>
        <p><a href="test_simple.php">Run simple test</a></p>
    </div>
</body>
</html>
