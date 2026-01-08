<?php
    // profile.php - Enhanced User Profile with Upload & Edit
    include 'header.php'; 
    include 'config/database.php';

    // Protect page
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $current_user_id = $_SESSION['user_id'];
    $user = null;
    $error = '';
    $success = '';
    $stats = [
        'total_cattle' => 0,
        'listed_cattle' => 0,
        'total_value' => 0,
        'pending_transactions' => 0,
        'completed_transactions' => 0
    ];

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            $database = new Database();
            $db = $database->getConnection();
            
            switch ($_POST['action']) {
                case 'list_on_market':
                    $cattle_id = intval($_POST['cattle_id']);
                    $listing_type = $_POST['listing_type'];
                    $price = ($listing_type === 'For Sale') ? floatval($_POST['price']) : 0;
                    $description = trim($_POST['description'] ?? '');
                    
                    // Validate price for sale
                    if ($listing_type === 'For Sale' && $price <= 0) {
                        $error = "Please enter a valid price for sale listings.";
                        break;
                    }
                    
                    try {
                        // Check if cattle belongs to user
                        $stmt = $db->prepare("SELECT cattle_id FROM cattle WHERE cattle_id = ? AND farmer_id = ?");
                        $stmt->execute([$cattle_id, $current_user_id]);
                        
                        if ($stmt->fetch()) {
                            // Create market listing - FIXED: Use proper status and expires_at
                            $expires_at = date('Y-m-d', strtotime('+30 days'));
                            
                            $stmt = $db->prepare("
                                INSERT INTO tbl_market_listings 
                                (cattle_id, seller_id, price, listing_type, description, status, created_at, expires_at)
                                VALUES (?, ?, ?, ?, ?, 'Active', NOW(), ?)
                            ");
                            $stmt->execute([
                                $cattle_id, 
                                $current_user_id, 
                                $price, 
                                $listing_type, 
                                $description,
                                $expires_at
                            ]);
                            
                            $listing_id = $db->lastInsertId();
                            
                            // Update cattle table with listing reference
                            $stmt = $db->prepare("
                                UPDATE cattle 
                                SET market_listed = 1, 
                                    market_listed_by = ?,
                                    listing_id = ?,
                                    last_listed_at = NOW(),
                                    market_status = ?,
                                    market_price = ?
                                WHERE cattle_id = ?
                            ");
                            $stmt->execute([
                                $current_user_id,
                                $listing_id,
                                $listing_type,
                                $price,
                                $cattle_id
                            ]);
                            
                            // Create notification
                            $stmt = $db->prepare("
                                INSERT INTO tbl_notifications 
                                (user_id, type, title, message, related_id)
                                VALUES (?, 'Listing', 'Listing Published', 'Your cattle listing has been published on the market.', ?)
                            ");
                            $stmt->execute([$current_user_id, $listing_id]);
                            
                            $success = "Cattle listed on market successfully!";
                        } else {
                            $error = "Cattle not found or you don't have permission.";
                        }
                    } catch (Exception $e) {
                        $error = "Error listing cattle: " . $e->getMessage();
                    }
                    break;
                    
                case 'unlist_from_market':
                    $cattle_id = intval($_POST['cattle_id']);
                    
                    try {
                        // Check ownership
                        $stmt = $db->prepare("
                            SELECT c.cattle_id, ml.listing_id 
                            FROM cattle c
                            LEFT JOIN tbl_market_listings ml ON c.listing_id = ml.listing_id
                            WHERE c.cattle_id = ? AND c.farmer_id = ?
                        ");
                        $stmt->execute([$cattle_id, $current_user_id]);
                        
                        if ($row = $stmt->fetch()) {
                            // Update listing status to Cancelled
                            if ($row['listing_id']) {
                                $stmt = $db->prepare("
                                    UPDATE tbl_market_listings 
                                    SET status = 'Cancelled', updated_at = NOW() 
                                    WHERE listing_id = ?
                                ");
                                $stmt->execute([$row['listing_id']]);
                            }
                            
                            // Update cattle table
                            $stmt = $db->prepare("
                                UPDATE cattle 
                                SET market_listed = 0, 
                                    market_listed_by = NULL,
                                    listing_id = NULL,
                                    market_status = 'Not Listed',
                                    market_price = NULL
                                WHERE cattle_id = ?
                            ");
                            $stmt->execute([$cattle_id]);
                            
                            $success = "Cattle removed from market successfully!";
                        } else {
                            $error = "Cattle not found or you don't have permission.";
                        }
                    } catch (Exception $e) {
                        $error = "Error removing from market: " . $e->getMessage();
                    }
                    break;
                    
                case 'update_profile':
                    $first_name = trim($_POST['first_name']);
                    $last_name = trim($_POST['last_name']);
                    $middle_name = trim($_POST['middle_name'] ?? '');
                    $contact_number = trim($_POST['contact_number']);
                    $address_street = trim($_POST['address_street']);
                    $address_barangay = trim($_POST['address_barangay']);
                    $address_city = trim($_POST['address_city']);
                    $address_province = trim($_POST['address_province']);
                    $address_postal_code = trim($_POST['address_postal_code']);
                    
                    try {
                        $stmt = $db->prepare("
                            UPDATE tbl_users 
                            SET first_name = ?, last_name = ?, middle_name = ?, 
                                contact_number = ?, address_street = ?, address_barangay = ?,
                                address_city = ?, address_province = ?, address_postal_code = ?,
                                updated_at = NOW()
                            WHERE user_id = ?
                        ");
                        $stmt->execute([
                            $first_name, $last_name, $middle_name, $contact_number,
                            $address_street, $address_barangay, $address_city,
                            $address_province, $address_postal_code, $current_user_id
                        ]);
                        
                        // Handle profile picture upload
                        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                            $max_size = 5 * 1024 * 1024; // 5MB
                            
                            $file_type = $_FILES['profile_picture']['type'];
                            $file_size = $_FILES['profile_picture']['size'];
                            
                            if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                                $upload_dir = 'uploads/profile_pictures/';
                                if (!file_exists($upload_dir)) {
                                    mkdir($upload_dir, 0777, true);
                                }
                                
                                // Generate unique filename
                                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                                $filename = 'user_' . $current_user_id . '_' . time() . '.' . $file_extension;
                                $destination = $upload_dir . $filename;
                                
                                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
                                    // Delete old picture if exists
                                    $stmt = $db->prepare("SELECT profile_picture FROM tbl_users WHERE user_id = ?");
                                    $stmt->execute([$current_user_id]);
                                    $old_picture = $stmt->fetchColumn();
                                    
                                    if ($old_picture && file_exists($old_picture) && $old_picture != $destination) {
                                        unlink($old_picture);
                                    }
                                    
                                    // Update database with new picture path
                                    $stmt = $db->prepare("UPDATE tbl_users SET profile_picture = ? WHERE user_id = ?");
                                    $stmt->execute([$destination, $current_user_id]);
                                }
                            }
                        }
                        
                        $success = "Profile updated successfully!";
                    } catch (Exception $e) {
                        $error = "Error updating profile: " . $e->getMessage();
                    }
                    break;
            }
        }
    }

    // Fetch user data
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            // User details with profile picture
            $stmt = $db->prepare("
                SELECT u.*, 
                    (SELECT COUNT(*) FROM cattle WHERE farmer_id = u.user_id) as cattle_count,
                    (SELECT COUNT(*) FROM tbl_market_listings ml 
                        JOIN cattle c ON ml.cattle_id = c.cattle_id 
                        WHERE c.farmer_id = u.user_id AND ml.status = 'Active') as active_listings
                FROM tbl_users u 
                WHERE u.user_id = ?
            ");
            $stmt->execute([$current_user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Fetch cattle with market status and images - FIXED QUERY
                $stmt = $db->prepare("
                    SELECT 
                        c.*,
                        cb.breed_name,
                        cc.color_name,
                        ml.listing_id,
                        ml.listing_type,
                        ml.price as market_price,
                        ml.description as market_description,
                        ml.status as market_listing_status,
                        ml.created_at as listed_date,
                        ml.expires_at,
                        ml.view_count,
                        DATEDIFF(ml.expires_at, CURDATE()) as days_remaining,
                        (SELECT image_path FROM cattle_images WHERE cattle_id = c.cattle_id AND is_primary = 1 LIMIT 1) as primary_image
                    FROM cattle c
                    LEFT JOIN cattle_breeds cb ON c.breed_id = cb.breed_id
                    LEFT JOIN cattle_colors cc ON c.color_id = cc.color_id
                    LEFT JOIN tbl_market_listings ml ON c.cattle_id = ml.cattle_id AND ml.status = 'Active'
                    WHERE c.farmer_id = ?
                    ORDER BY 
                        CASE WHEN ml.status = 'Active' THEN 0 ELSE 1 END,
                        c.created_at DESC
                ");
                $stmt->execute([$current_user_id]);
                $cattle_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Calculate stats
                $stats['total_cattle'] = count($cattle_list);
                $stats['listed_cattle'] = count(array_filter($cattle_list, function($c) { 
                    return isset($c['market_listing_status']) && $c['market_listing_status'] === 'Active'; 
                }));
                
                $total_value = 0;
                foreach ($cattle_list as $cattle) {
                    if (isset($cattle['market_listing_status']) && $cattle['market_listing_status'] === 'Active') {
                        $total_value += $cattle['market_price'] ?? 0;
                    }
                }
                $stats['total_value'] = $total_value;
                
                // Transaction stats
                $stmt = $db->prepare("
                    SELECT 
                        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed
                    FROM tbl_transactions 
                    WHERE seller_id = ? OR buyer_id = ?
                ");
                $stmt->execute([$current_user_id, $current_user_id]);
                $tx_stats = $stmt->fetch();
                $stats['pending_transactions'] = $tx_stats['pending'] ?? 0;
                $stats['completed_transactions'] = $tx_stats['completed'] ?? 0;
            }
        }
    } catch (Exception $e) {
        $error = "Database error: " . $e->getMessage();
    }
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Profile | InCOWgnito Cattle Trading</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
        <link rel="stylesheet" href="assets/css/index.css">
        <link rel="stylesheet" href="assets/css/profile.css">
        <style>
/* Minimal inline styles for profile page - MAROON THEME */
body {
    background: #fdf2f2; /* Using actual color instead of undefined variable */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
    padding-bottom: 2rem;
}

.container {
    max-width: 1200px;
}

/* Profile picture preview */
.profile-preview {
    width: 200px;
    height: 200px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #fdf2f2;
    box-shadow: 0 6px 20px rgba(128, 0, 0, 0.12);
}

.upload-btn {
    position: relative;
    overflow: hidden;
    display: inline-block;
}

.upload-btn input[type=file] {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
}

/* Image gallery styles */
.image-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 10px;
    margin-top: 15px;
}

.gallery-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
}

.gallery-item img {
    width: 100%;
    height: 150px;
    object-fit: cover;
    transition: transform 0.3s;
}

.gallery-item:hover img {
    transform: scale(1.05);
}

.gallery-item .badge {
    position: absolute;
    top: 5px;
    right: 5px;
}

.delete-image-btn {
    position: absolute;
    top: 5px;
    left: 5px;
    background: rgba(220, 53, 69, 0.8);
    color: white;
    border: none;
    border-radius: 50%;
    width: 25px;
    height: 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

/* Health status colors */
.health-excellent { background-color: #28a745; color: white; }
.health-good { background-color: #17a2b8; color: white; }
.health-fair { background-color: #ffc107; color: black; }
.health-poor { background-color: #dc3545; color: white; }
.health-sick { background-color: #dc3545; color: white; }

/* Color utility classes for text */
.text-maroon-dark { color: #5c0000; }
.text-maroon { color: #800000; }

/* Background utility classes */
.bg-maroon { background-color: #800000; }
.bg-maroon-light { background-color: #fdf2f2; }
.bg-info-light { background-color: #d1ecf1; }
.bg-success-light { background-color: #d4edda; }

/* Border utility classes */
.border-maroon { border-color: #800000; }
.border-info { border-color: #0c5460; }
.border-success { border-color: #155724; }

/* Quick stats cards */
.stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    border: 1px solid #eee;
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: #800000;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Alert variations */
.alert.bg-info-light {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

.alert.bg-maroon-light {
    background-color: #fdf2f2;
    border-color: #800000;
    color: #5c0000;
}

.alert.bg-success-light {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}
</style>
    </head>
    <body>

    <!-- Toast Notifications -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <?php if ($success): ?>
            <div class="toast show align-items-center text-white bg-success border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast show align-items-center text-white bg-danger border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="container py-4">
        <div class="profile-container animate__animated animate__fadeIn">
            
            <!-- Profile Header -->
            <div class="profile-header text-center">
                <div class="user-avatar">
                    <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                            alt="Profile Picture" 
                            class="profile-preview">
                    <?php else: ?>
                        <i class="fas fa-user-circle" style="font-size: 120px; color: var(--primary-maroon);"></i>
                    <?php endif; ?>
                </div>
                <h1 class="display-5 fw-bold mb-2"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                <p class="lead opacity-75 mb-3"><?php echo htmlspecialchars($user['user_role']); ?> | Member since <?php echo date("F Y", strtotime($user['created_at'])); ?></p>
                <div class="user-id-badge d-inline-block">
                    <i class="fas fa-id-card me-2"></i> User ID: <strong><?php echo htmlspecialchars($user['user_id']); ?></strong>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="row g-4 p-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_cattle']; ?></div>
                        <div class="stat-label">Total Cattle</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['listed_cattle']; ?></div>
                        <div class="stat-label">Listed</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-value">₱<?php echo number_format($stats['total_value'], 0); ?></div>
                        <div class="stat-label">Total Value</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['completed_transactions']; ?></div>
                        <div class="stat-label">Completed Trades</div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Tabs -->
            <div class="profile-tabs">
                <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="cattle-tab" data-bs-toggle="tab" data-bs-target="#cattle" type="button">
                            <i class="fas fa-cow me-2"></i> My Cattle
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button">
                            <i class="fas fa-user me-2"></i> Profile Details
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button">
                            <i class="fas fa-chart-line me-2"></i> Activity
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="profileTabsContent">
                    
                    <!-- Cattle Tab -->
                    <div class="tab-pane fade show active" id="cattle" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3 class="mb-0 text-maroon-dark">My Cattle Inventory</h3>
                            <span class="badge bg-maroon px-3 py-2 fs-6"><?php echo $stats['total_cattle']; ?> heads</span>
                        </div>
                        
                        <?php if (empty($cattle_list)): ?>
                            <div class="empty-state text-center py-5">
                                <i class="fas fa-cow fa-4x text-muted mb-4"></i>
                                <h3 class="text-muted mb-3">No Cattle Registered</h3>
                                <p class="text-muted mb-4">You haven't registered any cattle yet.</p>
                                <a href="register_cattle.php" class="btn btn-maroon">
                                    <i class="fas fa-plus-circle me-2"></i> Register New Cattle
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($cattle_list as $cattle): ?>
                                    <?php 
                                    $is_listed = isset($cattle['market_listing_status']) && $cattle['market_listing_status'] === 'Active';
                                    ?>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="cattle-card card border-0 shadow-sm h-100 <?php echo $is_listed ? 'border-success border-2' : ''; ?>">
                                            <!-- Image -->
                                            <div class="position-relative overflow-hidden" style="height: 200px;">
                                                <?php if (!empty($cattle['primary_image'])): ?>
                                                    <img src="<?php echo htmlspecialchars($cattle['primary_image']); ?>" 
                                                        class="img-fluid w-100 h-100" 
                                                        alt="<?php echo htmlspecialchars($cattle['name'] ?? 'Cattle'); ?>"
                                                        style="object-fit: cover;">
                                                <?php elseif (!empty($cattle['img_profile'])): ?>
                                                    <img src="<?php echo htmlspecialchars($cattle['img_profile']); ?>" 
                                                        class="img-fluid w-100 h-100" 
                                                        alt="<?php echo htmlspecialchars($cattle['name'] ?? 'Cattle'); ?>"
                                                        style="object-fit: cover;">
                                                <?php else: ?>
                                                    <img src="assets/images/cattle-placeholder.jpg" 
                                                        class="img-fluid w-100 h-100" 
                                                        alt="Cattle Placeholder"
                                                        style="object-fit: cover;">
                                                <?php endif; ?>
                                                
                                                <!-- Status Badges -->
                                                <div class="position-absolute top-0 end-0 m-2">
                                                    <?php if ($is_listed): ?>
                                                        <span class="badge bg-success px-3 py-2">
                                                            <i class="fas fa-store me-1"></i> Listed
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary px-3 py-2">
                                                            <i class="fas fa-home me-1"></i> Unlisted
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <!-- Health Indicator -->
                                                <div class="position-absolute bottom-0 start-0 m-2">
                                                    <?php 
                                                        $health_status = $cattle['health_status'] ?? 'Good';
                                                        $health_class = 'health-good';
                                                        if ($health_status === 'Excellent') {
                                                            $health_class = 'health-excellent';
                                                        } elseif ($health_status === 'Fair') {
                                                            $health_class = 'health-fair';
                                                        } elseif ($health_status === 'Poor') {
                                                            $health_class = 'health-poor';
                                                        } elseif ($health_status === 'Sick') {
                                                            $health_class = 'health-sick';
                                                        }
                                                    ?>
                                                    <span class="badge <?php echo $health_class; ?> px-3 py-1">
                                                        <i class="fas fa-heartbeat me-1"></i><?php echo htmlspecialchars($health_status); ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <!-- Card Body -->
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($cattle['name'] ?? 'Unnamed Cattle'); ?></h5>
                                                    <span class="badge bg-maroon"><?php echo htmlspecialchars($cattle['breed_name'] ?? 'Unknown'); ?></span>
                                                </div>
                                                
                                                <!-- ID & Gender -->
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <small class="text-muted">
                                                        <i class="fas fa-hashtag me-1"></i>
                                                        <?php echo htmlspecialchars($cattle['cattle_code'] ?? 'N/A'); ?>
                                                    </small>
                                                    <span class="badge bg-<?php echo ($cattle['gender'] === 'Bull' ? 'primary' : ($cattle['gender'] === 'Cow' ? 'danger' : 'secondary')); ?>">
                                                        <i class="fas fa-<?php echo ($cattle['gender'] === 'Bull' ? 'mars' : ($cattle['gender'] === 'Cow' ? 'venus' : 'child')); ?> me-1"></i>
                                                        <?php echo htmlspecialchars($cattle['gender'] ?? 'Unknown'); ?>
                                                    </span>
                                                </div>
                                                
                                                <!-- Stats -->
                                                <div class="row g-2 mb-3">
                                                    <div class="col-6">
                                                        <div class="text-center p-2 bg-maroon-light rounded">
                                                            <small class="text-muted d-block">Weight</small>
                                                            <strong><?php echo htmlspecialchars($cattle['weight_kg'] ?? $cattle['weight'] ?? '0'); ?> kg</strong>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="text-center p-2 bg-maroon-light rounded">
                                                            <small class="text-muted d-block">Age</small>
                                                            <strong>
                                                                <?php 
                                                                    if (!empty($cattle['birth_date']) && $cattle['birth_date'] !== '0000-00-00') {
                                                                        $age = date_diff(date_create($cattle['birth_date']), date_create('today'))->y;
                                                                        echo $age . ' years';
                                                                    } else {
                                                                        echo 'N/A';
                                                                    }
                                                                ?>
                                                            </strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Market Price (if listed) -->
                                                <?php if ($is_listed): ?>
                                                    <div class="alert bg-success-light border-success py-2 mb-3">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <strong class="d-block">₱<?php echo number_format($cattle['market_price'], 2); ?></strong>
                                                                <small class="text-muted"><?php echo htmlspecialchars($cattle['listing_type']); ?></small>
                                                            </div>
                                                            <?php if (isset($cattle['days_remaining']) && $cattle['days_remaining']): ?>
                                                                <span class="badge bg-<?php echo $cattle['days_remaining'] < 7 ? 'danger' : 'warning'; ?>">
                                                                    <?php echo $cattle['days_remaining']; ?> days left
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (!empty($cattle['market_description'])): ?>
                                                            <p class="mb-0 mt-2 small"><?php echo htmlspecialchars($cattle['market_description']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Actions -->
                                                <div class="d-grid gap-2">
                                                    <a href="view_cattle.php?id=<?php echo $cattle['cattle_id']; ?>" 
                                                    class="btn btn-outline-maroon">
                                                        <i class="fas fa-eye me-2"></i> View Details
                                                    </a>
                                                    
                                                    <?php if ($is_listed): ?>
                                                        <form method="POST" class="d-grid">
                                                            <input type="hidden" name="cattle_id" value="<?php echo $cattle['cattle_id']; ?>">
                                                            <input type="hidden" name="action" value="unlist_from_market">
                                                            <button type="submit" 
                                                                    class="btn btn-outline-danger"
                                                                    onclick="return confirm('Remove this cattle from market?')">
                                                                <i class="fas fa-times me-2"></i> Unlist from Market
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <button type="button" 
                                                                class="btn btn-maroon btn-list-market"
                                                                data-cattle-id="<?php echo $cattle['cattle_id']; ?>"
                                                                data-cattle-name="<?php echo htmlspecialchars($cattle['name'] ?? 'Cattle'); ?>">
                                                            <i class="fas fa-store me-2"></i> List on Market
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Profile Details Tab -->
                    <div class="tab-pane fade" id="profile" role="tabpanel">
                        <h3 class="mb-4 text-maroon-dark">Profile Information</h3>
                        <div class="row">
                            <div class="col-md-8 offset-md-2">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-maroon-light">
                                        <h5 class="mb-0 text-maroon-dark"><i class="fas fa-user-edit me-2"></i> Edit Profile</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="action" value="update_profile">
                                            
                                            <!-- Profile Picture Upload -->
                                            <div class="text-center mb-4">
                                                <div class="position-relative d-inline-block">
                                                    <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                                                        <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                                            alt="Current Profile" 
                                                            class="profile-preview mb-3" 
                                                            id="profilePreview">
                                                    <?php else: ?>
                                                        <div class="profile-preview mb-3 bg-light d-flex align-items-center justify-content-center" 
                                                            id="profilePreview"
                                                            style="border: 2px dashed #ccc;">
                                                            <i class="fas fa-user text-muted" style="font-size: 80px;"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="upload-btn-wrapper">
                                                        <button type="button" class="btn btn-outline-maroon upload-btn">
                                                            <i class="fas fa-camera me-2"></i> Change Photo
                                                            <input type="file" name="profile_picture" 
                                                                accept="image/*" 
                                                                id="profilePictureInput"
                                                                onchange="previewProfileImage(this)">
                                                        </button>
                                                    </div>
                                                    <small class="text-muted d-block mt-2">Max 5MB. JPG, PNG, or GIF.</small>
                                                </div>
                                            </div>
                                            
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">First Name *</label>
                                                    <input type="text" name="first_name" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Last Name *</label>
                                                    <input type="text" name="last_name" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Middle Name</label>
                                                    <input type="text" name="middle_name" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Contact Number *</label>
                                                    <input type="tel" name="contact_number" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['contact_number']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <label class="form-label fw-bold text-maroon-dark">Email Address</label>
                                                    <input type="email" class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['email']); ?>" 
                                                        readonly>
                                                    <small class="text-muted">Email cannot be changed</small>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <label class="form-label fw-bold text-maroon-dark">Street Address *</label>
                                                    <input type="text" name="address_street" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['address_street']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Barangay *</label>
                                                    <input type="text" name="address_barangay" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['address_barangay']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">City/Municipality *</label>
                                                    <input type="text" name="address_city" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['address_city']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Province *</label>
                                                    <input type="text" name="address_province" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['address_province']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-maroon-dark">Postal Code *</label>
                                                    <input type="text" name="address_postal_code" 
                                                        class="form-control" 
                                                        value="<?php echo htmlspecialchars($user['address_postal_code']); ?>" 
                                                        required>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <div class="alert bg-info-light border-info mt-3">
                                                        <h6 class="text-info"><i class="fas fa-info-circle me-2"></i> Account Information</h6>
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <strong>User Role:</strong> 
                                                                <span class="badge bg-maroon"><?php echo htmlspecialchars($user['user_role']); ?></span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong>Member Since:</strong> 
                                                                <?php echo date("F j, Y", strtotime($user['created_at'])); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-12 text-center mt-4">
                                                    <button type="submit" class="btn btn-maroon px-5">
                                                        <i class="fas fa-save me-2"></i> Save Changes
                                                    </button>
                                                    <a href="profile.php" class="btn btn-outline-maroon ms-2">
                                                        <i class="fas fa-times me-2"></i> Cancel
                                                    </a>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Activity Tab -->
                    <div class="tab-pane fade" id="activity" role="tabpanel">
                        <h3 class="mb-4 text-maroon-dark">Recent Activity</h3>
                        <?php 
                        try {
                            $stmt = $db->prepare("
                                SELECT 
                                    al.log_id,
                                    al.activity_type,
                                    al.description,
                                    al.created_at,
                                    c.name as cattle_name,
                                    c.cattle_code
                                FROM activity_log al
                                LEFT JOIN cattle c ON al.cattle_id = c.cattle_id
                                WHERE al.user_id = ?
                                ORDER BY al.created_at DESC
                                LIMIT 10
                            ");
                            $stmt->execute([$current_user_id]);
                            $activities = $stmt->fetchAll();
                            
                            if ($activities && count($activities) > 0): ?>
                                <div class="list-group border-0">
                                    <?php foreach ($activities as $activity): ?>
                                        <div class="list-group-item activity-item border-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">
                                                    <span class="badge bg-<?php 
                                                        echo match($activity['activity_type']) {
                                                            'Registration', 'Transfer', 'Government Transfer' => 'info',
                                                            'login' => 'success',
                                                            'logout' => 'secondary',
                                                            default => 'primary'
                                                        }; 
                                                    ?> me-2">
                                                        <?php echo htmlspecialchars($activity['activity_type']); ?>
                                                    </span>
                                                    <?php if (!empty($activity['cattle_name'])): ?>
                                                        <?php echo htmlspecialchars($activity['cattle_name']); ?>
                                                        <small class="text-muted">(<?php echo htmlspecialchars($activity['cattle_code']); ?>)</small>
                                                    <?php endif; ?>
                                                </h6>
                                                <small class="text-muted"><?php echo date("M d, H:i", strtotime($activity['created_at'])); ?></small>
                                            </div>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state text-center py-5">
                                    <i class="fas fa-history fa-4x text-muted mb-4"></i>
                                    <h4 class="text-muted">No Activity Yet</h4>
                                    <p class="text-muted">Your activity history will appear here.</p>
                                </div>
                            <?php endif;
                        } catch (Exception $e) { ?>
                            <div class="alert alert-warning">Unable to load activity: <?php echo htmlspecialchars($e->getMessage()); ?></div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Market Listing Modal -->
    <div class="modal fade" id="marketListingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="marketListingForm">
                    <input type="hidden" name="action" value="list_on_market">
                    <input type="hidden" name="cattle_id" id="modal_cattle_id">
                    
                    <div class="modal-header bg-maroon text-white">
                        <h5 class="modal-title">List Cattle on Market</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="alert bg-maroon-light border-maroon mb-4">
                            <i class="fas fa-info-circle me-2 text-maroon"></i>
                            List your cattle for sale or trade on the marketplace. Buyers can contact you directly.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-maroon-dark">Cattle</label>
                            <input type="text" class="form-control" id="modal_cattle_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-maroon-dark">Listing Type *</label>
                            <select name="listing_type" class="form-select" required onchange="togglePriceField(this)">
                                <option value="">Select Type</option>
                                <option value="For Sale">For Sale</option>
                                <option value="For Trade">For Trade</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="priceField">
                            <label class="form-label fw-bold text-maroon-dark">Price (₱) *</label>
                            <div class="input-group">
                                <span class="input-group-text">₱</span>
                                <input type="number" name="price" class="form-control" 
                                    min="1" step="0.01" 
                                    placeholder="Enter price">
                            </div>
                            <small class="text-muted">Enter your asking price for this cattle.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-maroon-dark">Description</label>
                            <textarea name="description" class="form-control" rows="4" 
                                placeholder="Describe the cattle, any special features, health conditions, etc."></textarea>
                            <small class="text-muted">Optional. Help buyers understand what makes this cattle special.</small>
                        </div>
                        
                        <div class="alert bg-info-light border-info">
                            <h6 class="text-info"><i class="fas fa-shield-alt me-2"></i> Marketplace Rules</h6>
                            <ul class="mb-0 small">
                                <li>Listings expire after 30 days</li>
                                <li>Be honest about cattle condition and health</li>
                                <li>Respond to inquiries within 48 hours</li>
                                <li>Complete transactions securely through the platform</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-maroon" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-maroon">List on Market</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Profile image preview
        window.previewProfileImage = function(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePreview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // Replace div with img
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = 'Profile Preview';
                        img.className = 'profile-preview mb-3';
                        img.style.objectFit = 'cover';
                        preview.parentNode.replaceChild(img, preview);
                        img.id = 'profilePreview';
                    }
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Market listing modal
        const listingModal = new bootstrap.Modal(document.getElementById('marketListingModal'));
        const listingForm = document.getElementById('marketListingForm');
        
        // Handle list button clicks
        document.querySelectorAll('.btn-list-market').forEach(btn => {
            btn.addEventListener('click', function() {
                const cattleId = this.getAttribute('data-cattle-id');
                const cattleName = this.getAttribute('data-cattle-name');
                
                document.getElementById('modal_cattle_id').value = cattleId;
                document.getElementById('modal_cattle_name').value = cattleName;
                
                // Reset form
                listingForm.reset();
                document.getElementById('priceField').style.display = 'block';
                
                listingModal.show();
            });
        });
        
        // Toggle price field based on listing type
        window.togglePriceField = function(select) {
            const priceField = document.getElementById('priceField');
            const priceInput = listingForm.querySelector('[name="price"]');
            
            if (select.value === 'For Sale') {
                priceField.style.display = 'block';
                priceInput.required = true;
                priceInput.disabled = false;
            } else if (select.value === 'For Trade') {
                priceField.style.display = 'none';
                priceInput.required = false;
                priceInput.disabled = true;
                priceInput.value = '';
            }
        }
        
        // Form validation
        if (listingForm) {
            listingForm.addEventListener('submit', function(e) {
                const listingType = listingForm.querySelector('[name="listing_type"]').value;
                const priceInput = listingForm.querySelector('[name="price"]');
                const price = parseFloat(priceInput.value);
                
                if (!listingType) {
                    e.preventDefault();
                    alert('Please select a listing type.');
                    return false;
                }
                
                if (listingType === 'For Sale' && (isNaN(price) || price <= 0)) {
                    e.preventDefault();
                    alert('Please enter a valid price for sale listings.');
                    priceInput.focus();
                    return false;
                }
                
                return true;
            });
        }
        
        // Auto-dismiss toasts
        setTimeout(() => {
            document.querySelectorAll('.toast').forEach(toast => {
                const toastInstance = bootstrap.Toast.getInstance(toast);
                if (toastInstance) {
                    toastInstance.hide();
                }
            });
        }, 5000);
        
        // Tab animations
        const tabTriggers = document.querySelectorAll('button[data-bs-toggle="tab"]');
        tabTriggers.forEach(trigger => {
            trigger.addEventListener('shown.bs.tab', () => {
                const target = document.querySelector(trigger.getAttribute('data-bs-target'));
                if (target) {
                    target.classList.add('animate__animated', 'animate__fadeIn');
                    setTimeout(() => {
                        target.classList.remove('animate__animated', 'animate__fadeIn');
                    }, 500);
                }
            });
        });
    });
    </script>
    </body>
    </html>