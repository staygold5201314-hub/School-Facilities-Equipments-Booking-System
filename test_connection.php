<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Test 1: Check if db.php can be included
echo "<h3>Test 1: Including db.php</h3>";
try {
    require_once 'db.php';
    echo "✓ db.php included successfully<br>";
    echo "✓ Connection variable \$conn is set: " . (isset($conn) ? 'Yes' : 'No') . "<br>";
} catch (Exception $e) {
    echo "✗ Error including db.php: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check database connection
echo "<h3>Test 2: Database Connection</h3>";
if (isset($conn)) {
    if ($conn->connect_error) {
        echo "✗ Connection failed: " . $conn->connect_error . "<br>";
    } else {
        echo "✓ Database connected successfully<br>";
        echo "✓ Server info: " . $conn->server_info . "<br>";
    }
} else {
    echo "✗ Connection variable not set<br>";
}

// Test 3: Check if database exists
echo "<h3>Test 3: Database Check</h3>";
if (isset($conn) && !$conn->connect_error) {
    $db_name = 'bookingtrue';
    $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Database '$db_name' exists<br>";
    } else {
        echo "✗ Database '$db_name' does not exist. Please run database.sql first.<br>";
    }
}

// Test 4: Check if users table exists
echo "<h3>Test 4: Users Table Check</h3>";
if (isset($conn) && !$conn->connect_error) {
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Users table exists<br>";
        
        // Check if table has data
        $count_result = $conn->query("SELECT COUNT(*) as count FROM users");
        if ($count_result) {
            $count = $count_result->fetch_assoc()['count'];
            echo "✓ Users table has $count record(s)<br>";
        }
    } else {
        echo "✗ Users table does not exist. Please run database.sql to create it.<br>";
    }
}

// Test 5: Test login.php accessibility
echo "<h3>Test 5: Login.php File Check</h3>";
if (file_exists('login.php')) {
    echo "✓ login.php file exists<br>";
    $file_size = filesize('login.php');
    echo "✓ File size: $file_size bytes<br>";
} else {
    echo "✗ login.php file not found<br>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If database connection failed, check your MySQL server is running</li>";
echo "<li>If database doesn't exist, run database.sql in phpMyAdmin</li>";
echo "<li>If users table doesn't exist, run database.sql in phpMyAdmin</li>";
echo "<li>Check XAMPP Apache and MySQL services are running</li>";
echo "<li>Try accessing: <a href='login.php'>login.php</a></li>";
echo "</ol>";
?>

