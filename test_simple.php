<?php
// Simple test to check if PHP is working and database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br><br>";

echo "Testing database connection...<br>";

try {
    require_once 'db.php';
    
    if ($conn && !$conn->connect_error) {
        echo "✓ Database connected!<br>";
        echo "Server: " . $conn->server_info . "<br>";
    } else {
        echo "✗ Database connection failed<br>";
        if ($conn) {
            echo "Error: " . $conn->connect_error . "<br>";
        }
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

echo "<br>Test complete!";
?>
