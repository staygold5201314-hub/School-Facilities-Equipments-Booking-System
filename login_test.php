<?php
// Simplified test version without output buffering
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'db.php';

$alert_message = '';
$alert_type = '';

// Check database connection
if (!$conn || $conn->connect_error) {
    $alert_message = 'Database connection error: ' . ($conn ? $conn->connect_error : 'Connection failed');
    $alert_type = 'danger';
    echo "<div style='background: red; color: white; padding: 20px;'>";
    echo "<h2>Database Error</h2>";
    echo "<p>" . htmlspecialchars($alert_message) . "</p>";
    echo "<p>Please check db.php configuration.</p>";
    echo "</div>";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);

    if (empty($username) || empty($password)) {
        $alert_message = 'Please insert information';
        $alert_type = 'warning';
    } else {
        $query = "SELECT id, username, fullname, role, password FROM users WHERE username = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt === false) {
            $alert_message = 'Database error: ' . $conn->error;
            $alert_type = 'danger';
        } else {
            $stmt->bind_param("s", $username);
            
            if (!$stmt->execute()) {
                $alert_message = 'Execute error: ' . $stmt->error;
                $alert_type = 'danger';
                $stmt->close();
            } else {
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['fullname'] = $user['fullname'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['logged_in'] = true;

                        if ($remember_me) {
                            setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), '/');
                        } else {
                            setcookie('remember_username', '', time() - 3600, '/');
                        }

                        // Redirect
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

// Check if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    } else {
        header("Location: user_dashboard.php");
        exit();
    }
}

$remembered_username = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Test - Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h2>Login Test (Simplified)</h2>
                
                <?php if ($alert_message): ?>
                    <div class="alert alert-<?php echo $alert_type; ?>">
                        <?php echo htmlspecialchars($alert_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($remembered_username); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Login</button>
                </form>
                
                <hr>
                <p><a href="login.php">Back to normal login</a></p>
            </div>
        </div>
    </div>
</body>
</html>
