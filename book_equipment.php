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

$alert_message = '';
$alert_type = '';

// Get equipment ID from URL
$equipment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($equipment_id <= 0) {
    header("Location: view_equipments.php");
    exit();
}

// Get equipment information
$equipment_query = "SELECT id, name, quantity, image FROM equipments WHERE id = ?";
$stmt = $conn->prepare($equipment_query);
$stmt->bind_param("i", $equipment_id);
$stmt->execute();
$equipment_result = $stmt->get_result();
$equipment = $equipment_result->fetch_assoc();
$stmt->close();

if (!$equipment) {
    header("Location: view_equipments.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    
    // Validation
    if (empty($booking_date)) {
        $alert_message = 'Please select a booking date';
        $alert_type = 'danger';
    } else {
        // Check if bookings table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'bookings'");
        if ($table_check && $table_check->num_rows > 0) {
            // Insert booking
            $insert_query = "INSERT INTO bookings (user_id, equipment_id, booking_date, booking_time, purpose, status) VALUES (?, ?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("issss", $user_id, $equipment_id, $booking_date, $booking_time, $purpose);
            
            if ($stmt->execute()) {
                $alert_message = 'Booking submitted successfully! Waiting for admin approval.';
                $alert_type = 'success';
                // Clear form data
                $_POST = array();
                // Redirect after 2 seconds
                header("refresh:2;url=my_bookings.php");
            } else {
                $alert_message = 'Failed to submit booking. Please try again.';
                $alert_type = 'danger';
            }
            $stmt->close();
        } else {
            $alert_message = 'Bookings feature is not available yet. Please contact administrator.';
            $alert_type = 'danger';
        }
    }
}

// Set minimum date to today
$min_date = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Equipment - Booking System</title>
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
        .equipment-preview {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .equipment-preview-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .equipment-preview-info h4 {
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .equipment-preview-info p {
            color: #666;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .booking-form {
            max-width: 600px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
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
        .form-text {
            color: #666;
            font-size: 0.875rem;
            margin-top: 5px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
            width: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .btn-cancel {
            background: #6c757d;
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.4);
        }
        .required {
            color: #dc3545;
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
            .equipment-preview {
                flex-direction: column;
                text-align: center;
            }
            .equipment-preview-image {
                width: 100%;
                max-width: 300px;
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
                <a href="user_dashboard.php">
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
                    <small>Regular User</small>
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

        <!-- Booking Form -->
        <div class="content-card">
            <h3 class="page-title">
                <i class="bi bi-calendar-plus"></i> Book Equipment
            </h3>

            <!-- Equipment Preview -->
            <div class="equipment-preview">
                <img src="<?php echo htmlspecialchars($equipment['image']); ?>" 
                     alt="<?php echo htmlspecialchars($equipment['name']); ?>" 
                     class="equipment-preview-image"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 300 200\'%3E%3Crect fill=\'%23f0f0f0\' width=\'300\' height=\'200\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\' font-family=\'Arial\' font-size=\'16\'%3ENo Image%3C/text%3E%3C/svg%3E'">
                <div class="equipment-preview-info">
                    <h4><?php echo htmlspecialchars($equipment['name']); ?></h4>
                    <p>
                        <i class="bi bi-123"></i>
                        <span><strong>Available Quantity:</strong> <?php echo htmlspecialchars($equipment['quantity']); ?></span>
                    </p>
                </div>
            </div>

            <!-- Booking Form -->
            <form method="POST" class="booking-form">
                <div class="mb-4">
                    <label for="booking_date" class="form-label">
                        Booking Date <span class="required">*</span>
                    </label>
                    <input type="date" 
                           class="form-control" 
                           id="booking_date" 
                           name="booking_date" 
                           value="<?php echo isset($_POST['booking_date']) ? htmlspecialchars($_POST['booking_date']) : ''; ?>"
                           min="<?php echo $min_date; ?>" 
                           required>
                    <div class="form-text">Please select the date you want to book this equipment.</div>
                </div>

                <div class="mb-4">
                    <label for="booking_time" class="form-label">
                        Booking Time
                    </label>
                    <input type="time" 
                           class="form-control" 
                           id="booking_time" 
                           name="booking_time" 
                           value="<?php echo isset($_POST['booking_time']) ? htmlspecialchars($_POST['booking_time']) : ''; ?>">
                    <div class="form-text">Optional: Select the time for your booking.</div>
                </div>

                <div class="mb-4">
                    <label for="purpose" class="form-label">
                        Purpose
                    </label>
                    <textarea class="form-control" 
                              id="purpose" 
                              name="purpose" 
                              rows="4" 
                              placeholder="Please describe the purpose of your booking..."><?php echo isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : ''; ?></textarea>
                    <div class="form-text">Optional: Describe the purpose of your booking.</div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-check-circle"></i> Submit Booking Request
                    </button>
                    <a href="view_equipments.php" class="btn-cancel">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>
            </form>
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

        // Set minimum time to current time if today is selected
        const bookingDateInput = document.getElementById('booking_date');
        const bookingTimeInput = document.getElementById('booking_time');
        
        bookingDateInput.addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate.getTime() === today.getTime()) {
                // If today is selected, set minimum time to current time
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                bookingTimeInput.min = hours + ':' + minutes;
            } else {
                // For future dates, no time restriction
                bookingTimeInput.min = '';
            }
        });
    </script>
</body>
</html>

