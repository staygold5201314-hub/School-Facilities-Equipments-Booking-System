<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Redirect admin to admin dashboard
if ($_SESSION['role'] == 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];

// Get user's booking statistics
$my_bookings = 0;
$pending_bookings = 0;
$approved_bookings = 0;
$rejected_bookings = 0;

// Check if bookings table exists
$bookings_check = $conn->query("SHOW TABLES LIKE 'bookings'");
if ($bookings_check && $bookings_check->num_rows > 0) {
    // Total bookings
    $bookings_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ?";
    $stmt = $conn->prepare($bookings_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $my_bookings = $result->fetch_assoc()['total'];
    $stmt->close();
    
    // Pending bookings
    $pending_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($pending_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending_bookings = $result->fetch_assoc()['total'];
    $stmt->close();
    
    // Approved bookings
    $approved_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'approved'";
    $stmt = $conn->prepare($approved_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $approved_bookings = $result->fetch_assoc()['total'];
    $stmt->close();
    
    // Rejected bookings
    $rejected_query = "SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'rejected'";
    $stmt = $conn->prepare($rejected_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rejected_bookings = $result->fetch_assoc()['total'];
    $stmt->close();
}

// Get available facilities and equipments count
$facilities_query = "SELECT COUNT(*) as total FROM facilities";
$facilities_result = $conn->query($facilities_query);
$total_facilities = $facilities_result ? $facilities_result->fetch_assoc()['total'] : 0;

$equipments_query = "SELECT COUNT(*) as total FROM equipments";
$equipments_result = $conn->query($equipments_query);
$total_equipments = $equipments_result ? $equipments_result->fetch_assoc()['total'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Booking System</title>
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👤</text></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
            z-index: 1000;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 20px;
        }
        .sidebar-header i {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .sidebar-header h4 {
            font-weight: 600;
            margin: 0;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
        }
        .sidebar-menu li {
            margin: 5px 0;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: white;
        }
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.2);
            border-left-color: white;
        }
        .sidebar-menu a i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px;
            min-height: 100vh;
        }
        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-info i {
            font-size: 24px;
            color: #667eea;
        }
        .user-details h5 {
            margin: 0;
            color: #333;
            font-weight: 600;
        }
        .user-details small {
            color: #666;
        }
        .btn-logout {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .dashboard-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .dashboard-title {
            color: #333;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stats-card h3 {
            font-size: 32px;
            font-weight: 700;
            margin: 10px 0;
        }
        .stats-card p {
            margin: 0;
            opacity: 0.9;
        }
        .stats-card i {
            font-size: 40px;
            opacity: 0.8;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-person-circle"></i>
            <h4>User Panel</h4>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="user_dashboard.php" class="active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="view_facilities.php">
                    <i class="bi bi-building"></i>
                    <span>View Facilities</span>
                </a>
            </li>
            <li>
                <a href="view_equipments.php">
                    <i class="bi bi-box-seam"></i>
                    <span>View Equipments</span>
                </a>
            </li>
            <li>
                <a href="my_bookings.php">
                    <i class="bi bi-calendar-check"></i>
                    <span>My Bookings</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="user-info">
                <i class="bi bi-person-circle"></i>
                <div class="user-details">
                    <h5><?php echo htmlspecialchars($fullname); ?></h5>
                    <small>User</small>
                </div>
            </div>
            <a href="?logout=1" class="btn-logout" onclick="return confirm('Are you sure you want to logout?')">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <h2 class="dashboard-title">
                <i class="bi bi-speedometer2"></i> Dashboard Overview
            </h2>

            <div class="row">
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-calendar-check"></i>
                        <h3><?php echo number_format($my_bookings); ?></h3>
                        <p>My Bookings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-clock-history"></i>
                        <h3><?php echo number_format($pending_bookings); ?></h3>
                        <p>Pending Bookings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-check-circle"></i>
                        <h3><?php echo number_format($approved_bookings); ?></h3>
                        <p>Approved Bookings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-building"></i>
                        <h3><?php echo number_format($total_facilities); ?></h3>
                        <p>Available Facilities</p>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                        <i class="bi bi-x-circle"></i>
                        <h3><?php echo number_format($rejected_bookings); ?></h3>
                        <p>Rejected Bookings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-box-seam"></i>
                        <h3><?php echo number_format($total_equipments); ?></h3>
                        <p>Available Equipments</p>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <h5 class="mb-3">Welcome, <?php echo htmlspecialchars($fullname); ?>!</h5>
                <p class="text-muted">Use the navigation menu on the left to browse facilities, make bookings, and manage your reservations.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

