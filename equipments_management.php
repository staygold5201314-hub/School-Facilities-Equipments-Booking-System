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

$alert_message = '';
$alert_type = '';

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/equipments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $image_path = '';

    // Validation
    if (empty($name) || empty($quantity)) {
        $alert_message = 'Please fill in all fields';
        $alert_type = 'warning';
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] == UPLOAD_ERR_NO_FILE) {
        $alert_message = 'Please select an image';
        $alert_type = 'warning';
    } else {
        // Handle image upload
        $file = $_FILES['image'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if ($file['error'] == UPLOAD_ERR_OK) {
            // Check file type - support all image formats
            $file_type = mime_content_type($file['tmp_name']);
            if (strpos($file_type, 'image/') !== 0) {
                $alert_message = 'Invalid file type. Please upload an image file.';
                $alert_type = 'danger';
            } elseif ($file['size'] > $max_size) {
                $alert_message = 'File size too large. Maximum size is 5MB.';
                $alert_type = 'danger';
            } else {
                // Generate unique filename
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('equipment_') . '_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    $image_path = $target_path;

                    // Insert into database
                    $insert_query = "INSERT INTO equipments (name, quantity, image) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($insert_query);
                    $stmt->bind_param("sis", $name, $quantity, $image_path);

                    if ($stmt->execute()) {
                        $alert_message = 'Equipment added successfully';
                        $alert_type = 'success';
                        // Clear form
                        $_POST = array();
                    } else {
                        $alert_message = 'Failed to add equipment';
                        $alert_type = 'danger';
                        // Delete uploaded file if database insert failed
                        if (file_exists($target_path)) {
                            unlink($target_path);
                        }
                    }
                    $stmt->close();
                } else {
                    $alert_message = 'Failed to upload image';
                    $alert_type = 'danger';
                }
            }
        } else {
            $alert_message = 'Error uploading file';
            $alert_type = 'danger';
        }
    }
}

$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Equipment - Booking System</title>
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
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #5568d3 0%, #653a91 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .form-label {
            font-weight: 500;
            color: #555;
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
        .image-preview {
            margin-top: 15px;
            text-align: center;
        }
        .image-preview img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        .file-input-label {
            display: block;
            padding: 40px;
            border: 2px dashed #667eea;
            border-radius: 10px;
            text-align: center;
            background: #f8f9ff;
            cursor: pointer;
            transition: all 0.3s;
        }
        .file-input-label:hover {
            background: #f0f2ff;
            border-color: #5568d3;
        }
        .file-input-label i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 10px;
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
                <a href="equipments_management.php" class="active">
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
                <a href="user_bookings.php">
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

        <!-- Add Equipment Form -->
        <div class="content-card">
            <h3 class="page-title">
                <i class="bi bi-tools"></i> Add New Equipment
            </h3>
            <form method="POST" action="" enctype="multipart/form-data" id="equipmentForm">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            <i class="bi bi-image"></i> Equipment Image
                        </label>
                        <div class="file-input-wrapper">
                            <input type="file" class="form-control" id="image" name="image" accept="image/*" required onchange="previewImage(this)">
                            <label for="image" class="file-input-label">
                                <i class="bi bi-cloud-upload"></i>
                                <div>Click to upload image</div>
                                <small class="text-muted">All image formats (Max 5MB)</small>
                            </label>
                        </div>
                        <div class="image-preview" id="imagePreview" style="display: none;">
                            <img id="previewImg" src="" alt="Preview">
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <label for="name" class="form-label">
                            <i class="bi bi-box-seam"></i> Equipment Name
                        </label>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="Enter equipment name" required
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label for="quantity" class="form-label">
                            <i class="bi bi-123"></i> Quantity
                        </label>
                        <input type="number" class="form-control" id="quantity" name="quantity" 
                               placeholder="Enter quantity" required min="1"
                               value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : ''; ?>">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-plus-circle"></i> Add Equipment
                    </button>
                    <button type="reset" class="btn btn-secondary ms-2" onclick="resetForm()">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }

        function resetForm() {
            document.getElementById('equipmentForm').reset();
            document.getElementById('imagePreview').style.display = 'none';
        }

        // Auto-dismiss alert after 5 seconds
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert && alert.classList.contains('alert-success')) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    </script>
</body>
</html>

