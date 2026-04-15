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

// Handle Delete Equipment
if (isset($_GET['delete'])) {
    $equipment_id = intval($_GET['delete']);
    
    // Get equipment image path
    $query = "SELECT image FROM equipments WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $equipment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $equipment = $result->fetch_assoc();
    $stmt->close();
    
    // Delete from database
    $delete_query = "DELETE FROM equipments WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $equipment_id);

    if ($stmt->execute()) {
        // Delete image file
        if ($equipment && !empty($equipment['image']) && file_exists($equipment['image'])) {
            unlink($equipment['image']);
        }
        $alert_message = 'Equipment deleted successfully';
        $alert_type = 'success';
    } else {
        $alert_message = 'Failed to delete equipment';
        $alert_type = 'danger';
    }
    $stmt->close();
}

// Handle Edit Equipment
$edit_equipment = null;
if (isset($_GET['edit'])) {
    $equipment_id = intval($_GET['edit']);
    $query = "SELECT id, name, quantity, image FROM equipments WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $equipment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_equipment = $result->fetch_assoc();
    $stmt->close();
}

// Handle Update Equipment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $equipment_id = intval($_POST['equipment_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    
    if (empty($name) || empty($quantity)) {
        $alert_message = 'Please fill in all fields';
        $alert_type = 'warning';
    } else {
        // Handle image upload if new image is provided
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            // Check file type - support all image formats
            $file_type = mime_content_type($file['tmp_name']);
            if (strpos($file_type, 'image/') !== 0) {
                $alert_message = 'Invalid file type. Please upload an image file.';
                $alert_type = 'danger';
            } elseif ($file['size'] > $max_size) {
                $alert_message = 'File size too large. Maximum size is 5MB.';
                $alert_type = 'danger';
            } else {
                // Get old image path
                $old_query = "SELECT image FROM equipments WHERE id = ?";
                $old_stmt = $conn->prepare($old_query);
                $old_stmt->bind_param("i", $equipment_id);
                $old_stmt->execute();
                $old_result = $old_stmt->get_result();
                $old_equipment = $old_result->fetch_assoc();
                $old_stmt->close();
                
                // Generate unique filename
                $upload_dir = 'uploads/equipments/';
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('equipment_') . '_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    $image_path = $target_path;
                    // Delete old image
                    if ($old_equipment && !empty($old_equipment['image']) && file_exists($old_equipment['image'])) {
                        unlink($old_equipment['image']);
                    }
                } else {
                    $alert_message = 'Failed to upload image';
                    $alert_type = 'danger';
                }
            }
        }
        
        if (empty($alert_message)) {
            if (!empty($image_path)) {
                $update_query = "UPDATE equipments SET name = ?, quantity = ?, image = ? WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("sisi", $name, $quantity, $image_path, $equipment_id);
            } else {
                $update_query = "UPDATE equipments SET name = ?, quantity = ? WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("sii", $name, $quantity, $equipment_id);
            }
            
            if ($stmt->execute()) {
                $alert_message = 'Equipment updated successfully';
                $alert_type = 'success';
                $edit_equipment = null; // Clear edit mode
                $redirect_page = isset($_GET['page']) ? $_GET['page'] : 1;
                $redirect_sort = isset($_GET['sort']) ? $_GET['sort'] : 'oldest';
                header("Location: equipments.php?page=$redirect_page&sort=$redirect_sort");
                exit();
            } else {
                $alert_message = 'Failed to update equipment';
                $alert_type = 'danger';
            }
            $stmt->close();
        }
    }
}

// Get filter/sort option
$sort = $_GET['sort'] ?? 'oldest';
$order_by = '';
switch ($sort) {
    case 'oldest':
        $order_by = 'ORDER BY created_at ASC';
        break;
    case 'newest':
        $order_by = 'ORDER BY created_at DESC';
        break;
    case 'a-z':
        $order_by = 'ORDER BY name ASC';
        break;
    case 'z-a':
        $order_by = 'ORDER BY name DESC';
        break;
    default:
        $order_by = 'ORDER BY created_at ASC';
}

// Pagination settings
$items_per_page = 4;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM equipments";
$count_result = $conn->query($count_query);
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get equipments with pagination
$query = "SELECT id, name, quantity, image, created_at FROM equipments $order_by LIMIT $items_per_page OFFSET $offset";
$equipments_result = $conn->query($query);

$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipments - Booking System</title>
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
        }
        .filter-select {
            max-width: 200px;
        }
        .equipments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        .equipment-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }
        .equipment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }
        .equipment-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f0f0f0;
        }
        .equipment-body {
            padding: 20px;
        }
        .equipment-name {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .equipment-quantity {
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .equipment-actions {
            display: flex;
            gap: 10px;
        }
        .btn-edit {
            flex: 1;
            background: #ffc107;
            color: #000;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        .btn-edit:hover {
            background: #e0a800;
            color: #000;
        }
        .btn-delete {
            flex: 1;
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        .btn-delete:hover {
            background: #c82333;
            color: white;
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
            max-height: 200px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .file-input-wrapper {
            position: relative;
            display: inline-quantity;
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
            display: quantity;
            padding: 30px;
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
            font-size: 36px;
            color: #667eea;
            margin-bottom: 10px;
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
            .equipments-grid {
                grid-template-columns: 1fr;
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
                <a href="equipments.php" class="active">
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

        <!-- Edit Equipment Form -->
        <?php if ($edit_equipment): ?>
        <div class="content-card">
            <h3 class="page-title">
                <i class="bi bi-pencil"></i> Edit Equipment
            </h3>
            <form method="POST" action="" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="equipment_id" value="<?php echo $edit_equipment['id']; ?>">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            <i class="bi bi-image"></i> Equipment Image
                        </label>
                        <div class="file-input-wrapper">
                            <input type="file" class="form-control" id="image" name="image" accept="image/*" onchange="previewImage(this)">
                            <label for="image" class="file-input-label">
                                <i class="bi bi-cloud-upload"></i>
                                <div>Click to change image</div>
                                <small class="text-muted">All image formats (Max 5MB). Leave empty to keep current image</small>
                            </label>
                        </div>
                        <div class="image-preview" id="imagePreview">
                            <img src="<?php echo htmlspecialchars($edit_equipment['image']); ?>" alt="Current Image" id="previewImg">
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <label for="name" class="form-label">
                            <i class="bi bi-box-seam"></i> Equipment Name
                        </label>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="Enter equipment name" required
                               value="<?php echo htmlspecialchars($edit_equipment['name']); ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label for="quantity" class="form-label">
                            <i class="bi bi-123"></i> Quantity
                        </label>
                        <input type="number" class="form-control" id="quantity" name="quantity" 
                               placeholder="Enter quantity" required min="1"
                               value="<?php echo htmlspecialchars($edit_equipment['quantity']); ?>">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-check"></i> Update Equipment
                    </button>
                    <a href="equipments.php?page=<?php echo isset($_GET['page']) ? $_GET['page'] : 1; ?>&sort=<?php echo isset($_GET['sort']) ? $_GET['sort'] : 'oldest'; ?>" class="btn btn-secondary ms-2">
                        <i class="bi bi-x"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Equipments List -->
        <div class="content-card">
            <div class="filter-section">
                <h3 class="page-title mb-0">
                    <i class="bi bi-box-seam"></i> All Equipments
                </h3>
                <form method="GET" class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0">Sort by:</label>
                    <select name="sort" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest</option>
                        <option value="a-z" <?php echo $sort == 'a-z' ? 'selected' : ''; ?>>A-Z</option>
                        <option value="z-a" <?php echo $sort == 'z-a' ? 'selected' : ''; ?>>Z-A</option>
                    </select>
                </form>
            </div>

            <?php if ($equipments_result && $equipments_result->num_rows > 0): ?>
                <div class="equipments-grid">
                    <?php while ($equipment = $equipments_result->fetch_assoc()): ?>
                        <div class="equipment-card">
                            <img src="<?php echo htmlspecialchars($equipment['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($equipment['name']); ?>" 
                                 class="equipment-image"
                                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 300 200\'%3E%3Crect fill=\'%23f0f0f0\' width=\'300\' height=\'200\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\' font-family=\'Arial\' font-size=\'16\'%3ENo Image%3C/text%3E%3C/svg%3E'">
                            <div class="equipment-body">
                                <div class="equipment-name"><?php echo htmlspecialchars($equipment['name']); ?></div>
                                <div class="equipment-quantity">
                                    <i class="bi bi-123"></i>
                                    Quantity: <?php echo htmlspecialchars($equipment['quantity']); ?>
                                </div>
                                <div class="equipment-actions">
                                    <a href="?edit=<?php echo $equipment['id']; ?>&page=<?php echo $current_page; ?>&sort=<?php echo $sort; ?>" class="btn-edit">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="?delete=<?php echo $equipment['id']; ?>&page=<?php echo $current_page; ?>&sort=<?php echo $sort; ?>" 
                                       class="btn-delete"
                                       onclick="return confirm('Are you sure you want to delete this equipment?')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <!-- Previous button -->
                        <li class="page-item <?php echo $current_page == 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&sort=<?php echo $sort; ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <!-- Page numbers -->
                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        if ($start_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=1&sort=<?php echo $sort; ?>">1</a>
                            </li>
                            <?php if ($start_page > 2): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&sort=<?php echo $sort; ?>">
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
                                <a class="page-link" href="?page=<?php echo $total_pages; ?>&sort=<?php echo $sort; ?>">
                                    <?php echo $total_pages; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Next button -->
                        <li class="page-item <?php echo $current_page == $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&sort=<?php echo $sort; ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                    <div class="text-center mt-2 text-muted">
                        Showing <?php echo ($offset + 1); ?>-<?php echo min($offset + $items_per_page, $total_items); ?> of <?php echo $total_items; ?> equipments
                    </div>
                </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>No equipments found</h4>
                    <p>Start by adding a new equipment</p>
                    <a href="equipments_management.php" class="btn btn-primary-custom mt-3">
                        <i class="bi bi-plus-circle"></i> Add Equipment
                    </a>
                </div>
            <?php endif; ?>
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
                    preview.style.display = 'quantity';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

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

