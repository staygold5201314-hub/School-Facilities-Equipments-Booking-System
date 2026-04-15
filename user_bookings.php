<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];

$alert_message = '';
$alert_type = '';

// Handle Approve Booking
if (isset($_GET['approve'])) {
    $booking_id = intval($_GET['approve']);
    $update_query = "UPDATE bookings SET status = 'approved' WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        $alert_message = 'Booking approved successfully';
        $alert_type = 'success';
    } else {
        $alert_message = 'Failed to approve booking';
        $alert_type = 'danger';
    }
    $stmt->close();
}

// Handle Reject Booking
if (isset($_GET['reject'])) {
    $booking_id = intval($_GET['reject']);
    $update_query = "UPDATE bookings SET status = 'rejected' WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        $alert_message = 'Booking rejected successfully';
        $alert_type = 'success';
    } else {
        $alert_message = 'Failed to reject booking';
        $alert_type = 'danger';
    }
    $stmt->close();
}

// Handle Delete Booking
if (isset($_GET['delete'])) {
    $booking_id = intval($_GET['delete']);
    
    // Check booking status before deletion
    $check_query = "SELECT status FROM bookings WHERE id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        
        // Prevent deletion of approved and rejected bookings
        if ($booking['status'] == 'approved') {
            $alert_message = 'Cannot delete approved booking. Please reject it first if needed.';
            $alert_type = 'danger';
            $stmt->close();
        } elseif ($booking['status'] == 'rejected') {
            $alert_message = 'Cannot delete rejected booking.';
            $alert_type = 'danger';
            $stmt->close();
        } else {
            // Allow deletion for pending and cancelled bookings
            $delete_query = "DELETE FROM bookings WHERE id = ?";
            $stmt->close();
            $stmt = $conn->prepare($delete_query);
            $stmt->bind_param("i", $booking_id);
            
            if ($stmt->execute()) {
                $alert_message = 'Booking deleted successfully';
                $alert_type = 'success';
            } else {
                $alert_message = 'Failed to delete booking';
                $alert_type = 'danger';
            }
            $stmt->close();
        }
    } else {
        $alert_message = 'Booking not found';
        $alert_type = 'danger';
        $stmt->close();
    }
}

// Get filter/sort option
$sort = $_GET['sort'] ?? 'oldest';
$status_filter = $_GET['status'] ?? 'all';

$order_by = '';
switch ($sort) {
    case 'oldest':
        $order_by = 'ORDER BY b.created_at ASC';
        break;
    case 'newest':
        $order_by = 'ORDER BY b.created_at DESC';
        break;
    default:
        $order_by = 'ORDER BY b.created_at ASC';
}

// Build WHERE clause
$where_clause = "1=1";
if ($status_filter != 'all') {
    $where_clause .= " AND b.status = '$status_filter'";
}

// Pagination settings
$items_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM bookings b WHERE $where_clause";
$count_result = $conn->query($count_query);
$total_items = $count_result ? $count_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_items / $items_per_page);

// Get bookings with pagination
$query = "SELECT b.*, 
          u.username as user_username, u.fullname as user_fullname,
          f.name as facility_name, f.block as facility_block, f.image as facility_image,
          e.name as equipment_name, e.quantity as equipment_quantity, e.image as equipment_image
          FROM bookings b
          LEFT JOIN users u ON b.user_id = u.id
          LEFT JOIN facilities f ON b.facility_id = f.id
          LEFT JOIN equipments e ON b.equipment_id = e.id
          WHERE $where_clause $order_by LIMIT $items_per_page OFFSET $offset";
$bookings_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Bookings - Booking System</title>
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👨‍💼</text></svg>">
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
        .content-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        .page-title {
            color: #333;
            font-weight: 600;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        .filter-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .filter-select {
            max-width: 200px;
        }
        .booking-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .booking-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        .booking-info {
            flex: 1;
        }
        .booking-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .booking-details {
            color: #666;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .booking-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        .status-cancelled {
            background: #e2e3e5;
            color: #383d41;
        }
        .booking-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            margin-left: 20px;
        }
        .booking-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-approve {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-approve:hover {
            background: #218838;
            color: white;
        }
        .btn-reject {
            background: #ffc107;
            color: #000;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-reject:hover {
            background: #e0a800;
            color: #000;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-delete:hover {
            background: #c82333;
            color: white;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .pagination {
            margin-top: 30px;
        }
        .page-link {
            color: #667eea;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            margin: 0 2px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .page-link:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: #667eea;
            color: white;
        }
        .page-item.disabled .page-link {
            color: #ccc;
            cursor: not-allowed;
            background: #f5f5f5;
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
            .booking-header {
                flex-direction: column;
            }
            .booking-image {
                margin-left: 0;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-shield-check"></i>
            <h4>Admin Panel</h4>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="admin_dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="users_management.php">
                    <i class="bi bi-people"></i>
                    <span>Users Management</span>
                </a>
            </li>
            <li>
                <a href="facilities_management.php">
                    <i class="bi bi-building-add"></i>
                    <span>Add Facility</span>
                </a>
            </li>
            <li>
                <a href="facilities.php">
                    <i class="bi bi-building"></i>
                    <span>Facilities</span>
                </a>
            </li>
            <li>
                <a href="equipments_management.php">
                    <i class="bi bi-tools"></i>
                    <span>Add Equipment</span>
                </a>
            </li>
            <li>
                <a href="equipments.php">
                    <i class="bi bi-box-seam"></i>
                    <span>Equipments</span>
                </a>
            </li>
            <li>
                <a href="user_bookings.php" class="active">
                    <i class="bi bi-calendar-check"></i>
                    <span>All Bookings</span>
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
                    <small>Administrator</small>
                </div>
            </div>
            <a href="?logout=1" class="btn-logout" onclick="return confirm('Are you sure you want to logout?')">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if ($alert_message): ?>
            <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $alert_type == 'success' ? 'check-circle' : ($alert_type == 'danger' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
                <?php echo htmlspecialchars($alert_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Bookings List -->
        <div class="content-card">
            <div class="filter-section">
                <h3 class="page-title mb-0">
                    <i class="bi bi-calendar-check"></i> All Bookings
                </h3>
                <form method="GET" class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0">Status:</label>
                    <select name="status" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <label class="form-label mb-0">Sort:</label>
                    <select name="sort" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest</option>
                    </select>
                    <?php if ($status_filter != 'all'): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <?php endif; ?>
                </form>
            </div>

            <?php 
            // Check if bookings table exists
            $table_check = $conn->query("SHOW TABLES LIKE 'bookings'");
            if ($table_check && $table_check->num_rows > 0):
                if ($bookings_result && $bookings_result->num_rows > 0): ?>
                    <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div class="booking-info">
                                    <div class="booking-title">
                                        <?php 
                                        if (!empty($booking['facility_name'])) {
                                            echo htmlspecialchars($booking['facility_name']);
                                        } elseif (!empty($booking['equipment_name'])) {
                                            echo htmlspecialchars($booking['equipment_name']);
                                        } else {
                                            echo 'Booking #' . $booking['id'];
                                        }
                                        ?>
                                    </div>
                                    <div class="booking-details">
                                        <i class="bi bi-person"></i>
                                        <span><strong>User:</strong> <?php echo htmlspecialchars($booking['user_fullname'] ?? $booking['user_username'] ?? 'Unknown'); ?></span>
                                    </div>
                                    <div class="booking-details">
                                        <i class="bi bi-calendar"></i>
                                        <span><strong>Booking Date:</strong> <?php echo isset($booking['booking_date']) ? date('Y-m-d', strtotime($booking['booking_date'])) : 'N/A'; ?></span>
                                    </div>
                                    <?php if (isset($booking['booking_time'])): ?>
                                    <div class="booking-details">
                                        <i class="bi bi-clock"></i>
                                        <span><strong>Time:</strong> <?php echo htmlspecialchars($booking['booking_time']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($booking['facility_block'])): ?>
                                    <div class="booking-details">
                                        <i class="bi bi-geo-alt"></i>
                                        <span><strong>Block:</strong> <?php echo htmlspecialchars($booking['facility_block']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($booking['equipment_quantity'])): ?>
                                    <div class="booking-details">
                                        <i class="bi bi-123"></i>
                                        <span><strong>Available Quantity:</strong> <?php echo htmlspecialchars($booking['equipment_quantity']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (isset($booking['purpose'])): ?>
                                    <div class="booking-details">
                                        <i class="bi bi-info-circle"></i>
                                        <span><strong>Purpose:</strong> <?php echo htmlspecialchars($booking['purpose']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="booking-details">
                                        <i class="bi bi-calendar-event"></i>
                                        <span><strong>Created:</strong> <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <span class="booking-status status-<?php echo htmlspecialchars($booking['status']); ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                                <?php if (!empty($booking['facility_image']) || !empty($booking['equipment_image'])): ?>
                                <img src="<?php echo htmlspecialchars($booking['facility_image'] ?: $booking['equipment_image']); ?>" 
                                     alt="Booking Image" 
                                     class="booking-image"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 300 200\'%3E%3Crect fill=\'%23f0f0f0\' width=\'300\' height=\'200\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\' font-family=\'Arial\' font-size=\'16\'%3ENo Image%3C/text%3E%3C/svg%3E'">
                                <?php endif; ?>
                            </div>
                            <div class="booking-actions">
                                <?php if ($booking['status'] == 'pending'): ?>
                                    <a href="?approve=<?php echo $booking['id']; ?>&page=<?php echo $current_page; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>" 
                                       class="btn-approve"
                                       onclick="return confirm('Are you sure you want to approve this booking?')">
                                        <i class="bi bi-check-circle"></i> Approve
                                    </a>
                                    <a href="?reject=<?php echo $booking['id']; ?>&page=<?php echo $current_page; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>" 
                                       class="btn-reject"
                                       onclick="return confirm('Are you sure you want to reject this booking?')">
                                        <i class="bi bi-x-circle"></i> Reject
                                    </a>
                                <?php endif; ?>
                                <?php if ($booking['status'] != 'approved' && $booking['status'] != 'rejected'): ?>
                                    <a href="?delete=<?php echo $booking['id']; ?>&page=<?php echo $current_page; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>" 
                                       class="btn-delete"
                                       onclick="return confirm('Are you sure you want to delete this booking?')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <!-- Previous button -->
                            <li class="page-item <?php echo $current_page == 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <!-- Page numbers -->
                            <?php
                            $start_page = max(1, $current_page - 2);
                            $end_page = min($total_pages, $current_page + 2);
                            
                            if ($start_page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>">1</a>
                                </li>
                                <?php if ($start_page > 2): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($end_page < $total_pages): ?>
                                <?php if ($end_page < $total_pages - 1): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $total_pages; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>">
                                        <?php echo $total_pages; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Next button -->
                            <li class="page-item <?php echo $current_page == $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&sort=<?php echo $sort; ?>&status=<?php echo $status_filter; ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                        <div class="text-center mt-2 text-muted">
                            Showing <?php echo ($offset + 1); ?>-<?php echo min($offset + $items_per_page, $total_items); ?> of <?php echo $total_items; ?> bookings
                        </div>
                    </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h4>No bookings found</h4>
                        <p>There are no bookings in the system yet.</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>Bookings feature not available</h4>
                    <p>The bookings table has not been created yet. Please run database.sql to create it.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alert after 5 seconds
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    </script>
</body>
</html>

