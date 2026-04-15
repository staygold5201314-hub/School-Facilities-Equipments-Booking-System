<?php
// Debug script for login issues
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Login Debug Information</h2>";
echo "<hr>";

// Test 1: PHP Version
echo "<h3>1. PHP Version</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "✓ PHP is working<br><br>";

// Test 2: Session
echo "<h3>2. Session Test</h3>";
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    echo "✓ Session started successfully<br>";
    echo "Session ID: " . session_id() . "<br><br>";
} catch (Exception $e) {
    echo "✗ Session error: " . $e->getMessage() . "<br><br>";
}

// Test 3: Database Connection
echo "<h3>3. Database Connection Test</h3>";
try {
    require_once 'db.php';
    if ($conn && !$conn->connect_error) {
        echo "✓ Database connected successfully<br>";
        echo "Server info: " . $conn->server_info . "<br>";
        echo "Host info: " . $conn->host_info . "<br><br>";
    } else {
        echo "✗ Database connection failed<br>";
        if ($conn) {
            echo "Error: " . $conn->connect_error . "<br>";
        } else {
            echo "Connection object is null<br>";
        }
        echo "<br>";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br><br>";
}

// Test 4: Check if users table exists
echo "<h3>4. Users Table Check</h3>";
if ($conn && !$conn->connect_error) {
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Users table exists<br>";
        
        // Check user count
        $count_result = $conn->query("SELECT COUNT(*) as count FROM users");
        if ($count_result) {
            $count = $count_result->fetch_assoc()['count'];
            echo "✓ Users table has $count record(s)<br><br>";
        }
    } else {
        echo "✗ Users table does not exist<br><br>";
    }
} else {
    echo "✗ Cannot check table (database not connected)<br><br>";
}

// Test 5: Check POST data
echo "<h3>5. POST Request Test</h3>";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "✓ POST request received<br>";
    echo "Username: " . (isset($_POST['username']) ? htmlspecialchars($_POST['username']) : 'not set') . "<br>";
    echo "Password: " . (isset($_POST['password']) ? '***' : 'not set') . "<br><br>";
} else {
    echo "No POST request (this is normal if you just loaded the page)<br><br>";
}

// Test 6: File permissions
echo "<h3>6. File Permissions</h3>";
$files_to_check = ['login.php', 'db.php', 'user_dashboard.php', 'admin_dashboard.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = substr(sprintf('%o', fileperms($file)), -4);
        echo "✓ $file exists (permissions: $perms)<br>";
    } else {
        echo "✗ $file not found<br>";
    }
}
echo "<br>";

// Test 7: Required PHP extensions
echo "<h3>7. PHP Extensions</h3>";
$required_extensions = ['mysqli', 'session', 'mbstring'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ $ext extension loaded<br>";
    } else {
        echo "✗ $ext extension NOT loaded<br>";
    }
}
echo "<br>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If database connection failed, update db.php with correct credentials</li>";
echo "<li>If users table doesn't exist, run database.sql</li>";
echo "<li>If extensions are missing, contact your hosting provider</li>";
echo "<li>Try <a href='login.php'>login.php</a> again</li>";
echo "</ol>";
?>
