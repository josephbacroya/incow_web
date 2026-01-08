<?php
// view_cattle.php - Detailed Cattle View with Image Gallery
include 'header.php';
include 'config/database.php';

// Check if cattle ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: profile.php");
    exit;
}

$cattle_id = intval($_GET['id']);
$current_user_id = $_SESSION['user_id'] ?? 0;
$error = '';
$success = '';

// Initialize variables
$cattle = null;
$images = [];
$transactions = [];
$tracking = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $database = new Database();
        $db = $database->getConnection();
        
        switch ($_POST['action']) {
            case 'upload_image':
                if (isset($_FILES['cattle_images']) && !empty($_FILES['cattle_images']['name'][0])) {
                    $upload_dir = 'uploads/cattle/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $max_size = 10 * 1024 * 1024; // 10MB
                    
                    foreach ($_FILES['cattle_images']['tmp_name'] as $key => $tmp_name) {
                        $file_name = $_FILES['cattle_images']['name'][$key];
                        $file_type = $_FILES['cattle_images']['type'][$key];
                        $file_size = $_FILES['cattle_images']['size'][$key];
                        $file_error = $_FILES['cattle_images']['error'][$key];
                        
                        if ($file_error === 0 && in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                            $unique_name = 'cattle_' . $cattle_id . '_' . time() . '_' . $key . '.' . $file_extension;
                            $destination = $upload_dir . $unique_name;
                            
                            if (move_uploaded_file($tmp_name, $destination)) {
                                $image_type = $_POST['image_type'][$key] ?? 'other';
                                $caption = $_POST['caption'][$key] ?? '';
                                $is_primary = (isset($_POST['set_as_primary']) && $_POST['set_as_primary'] == $key) ? 1 : 0;
                                
                                // If setting as primary, remove primary status from other images
                                if ($is_primary) {
                                    $stmt = $db->prepare("UPDATE cattle_images SET is_primary = 0 WHERE cattle_id = ?");
                                    $stmt->execute([$cattle_id]);
                                }
                                
                                // Insert into database
                                $stmt = $db->prepare("
                                    INSERT INTO cattle_images (cattle_id, image_path, image_type, image_description, is_primary, uploaded_by, captured_at)
                                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                                ");
                                $stmt->execute([$cattle_id, $destination, $image_type, $caption, $is_primary, $current_user_id]);
                            }
                        }
                    }
                    $success = "Images uploaded successfully!";
                }
                break;
                
            case 'delete_image':
                $image_id = intval($_POST['image_id']);
                
                // Verify ownership
                $stmt = $db->prepare("
                    SELECT ci.image_path, ci.is_primary
                    FROM cattle_images ci
                    JOIN cattle c ON ci.cattle_id = c.cattle_id
                    WHERE ci.image_id = ? AND c.farmer_id = ?
                ");
                $stmt->execute([$image_id, $current_user_id]);
                
                if ($row = $stmt->fetch()) {
                    // Check if it's primary image
                    $is_primary = $row['is_primary'];
                    
                    // Delete file
                    if (file_exists($row['image_path'])) {
                        unlink($row['image_path']);
                    }
                    
                    // Delete from database
                    $stmt = $db->prepare("DELETE FROM cattle_images WHERE image_id = ?");
                    $stmt->execute([$image_id]);
                    
                    // If deleted image was primary, set another image as primary if available
                    if ($is_primary) {
                        $stmt = $db->prepare("SELECT image_id FROM cattle_images WHERE cattle_id = ? LIMIT 1");
                        $stmt->execute([$cattle_id]);
                        if ($new_primary = $stmt->fetch()) {
                            $stmt = $db->prepare("UPDATE cattle_images SET is_primary = 1 WHERE image_id = ?");
                            $stmt->execute([$new_primary['image_id']]);
                        }
                    }
                    
                    $success = "Image deleted successfully!";
                } else {
                    $error = "Image not found or you don't have permission to delete it.";
                }
                break;
                
            case 'set_primary':
                $image_id = intval($_POST['image_id']);
                
                // Verify ownership
                $stmt = $db->prepare("
                    SELECT ci.cattle_id 
                    FROM cattle_images ci
                    JOIN cattle c ON ci.cattle_id = c.cattle_id
                    WHERE ci.image_id = ? AND c.farmer_id = ?
                ");
                $stmt->execute([$image_id, $current_user_id]);
                
                if ($stmt->fetch()) {
                    // Remove primary status from all images of this cattle
                    $stmt = $db->prepare("UPDATE cattle_images SET is_primary = 0 WHERE cattle_id = ?");
                    $stmt->execute([$cattle_id]);
                    
                    // Set this image as primary
                    $stmt = $db->prepare("UPDATE cattle_images SET is_primary = 1 WHERE image_id = ?");
                    $stmt->execute([$image_id]);
                    
                    $success = "Primary image updated!";
                } else {
                    $error = "Image not found or you don't have permission.";
                }
                break;
        }
    }
}

// Fetch cattle details
try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    // Verify ownership and fetch cattle details
    $stmt = $db->prepare("
        SELECT 
            c.*,
            cb.breed_name,
            cc.color_name,
            u.first_name as owner_first,
            u.last_name as owner_last,
            u.user_id as owner_id,
            ml.listing_id,
            ml.status as market_status,
            ml.price as market_price,
            ml.listing_type
        FROM cattle c
        LEFT JOIN cattle_breeds cb ON c.breed_id = cb.breed_id
        LEFT JOIN cattle_colors cc ON c.color_id = cc.color_id
        LEFT JOIN tbl_users u ON c.farmer_id = u.user_id
        LEFT JOIN tbl_market_listings ml ON c.cattle_id = ml.cattle_id AND ml.status = 'Active'
        WHERE c.cattle_id = ? AND c.farmer_id = ?
    ");
    $stmt->execute([$cattle_id, $current_user_id]);
    $cattle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cattle) {
        header("Location: profile.php?error=Cattle not found or no permission");
        exit;
    }
    
    // Fetch cattle images - FIXED QUERY
    try {
        $stmt = $db->prepare("
            SELECT * FROM cattle_images 
            WHERE cattle_id = ? 
            ORDER BY is_primary DESC, captured_at DESC
        ");
        $stmt->execute([$cattle_id]);
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table might not exist yet, create it
        error_log("Images query error: " . $e->getMessage());
        $images = [];
    }
    
    // If no images but has img_profile, add it to images array
    if (empty($images) && !empty($cattle['img_profile'])) {
        $images[] = [
            'image_id' => 0,
            'image_path' => $cattle['img_profile'],
            'is_primary' => 1,
            'image_description' => 'Profile Image'
        ];
    }
    
    // Fetch cattle transactions
    try {
        $stmt = $db->prepare("
            SELECT t.*, 
                   u1.first_name as seller_first, u1.last_name as seller_last,
                   u2.first_name as buyer_first, u2.last_name as buyer_last
            FROM transactions t
            LEFT JOIN tbl_users u1 ON t.seller_id = u1.user_id
            LEFT JOIN tbl_users u2 ON t.buyer_id = u2.user_id
            WHERE t.cattle_id = ?
            ORDER BY t.transaction_date DESC
        ");
        $stmt->execute([$cattle_id]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Transactions query error: " . $e->getMessage());
        $transactions = [];
    }
    
    // Fetch tracking data
    try {
        $stmt = $db->prepare("
            SELECT * FROM cattle_tracking 
            WHERE cattle_id = ? 
            ORDER BY recorded_at DESC
            LIMIT 10
        ");
        $stmt->execute([$cattle_id]);
        $tracking = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Tracking query error: " . $e->getMessage());
        $tracking = [];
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
    <title><?php echo htmlspecialchars($cattle['name'] ?? 'Cattle Details'); ?> | InCOWgnito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <style>
        .cattle-detail-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .main-image-container {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .main-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
        }
        
        .image-badge {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .thumbnail-container {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .thumbnail {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: var(--maroon-primary);
            transform: scale(1.05);
        }
        
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border: 1px solid #eee;
        }
        
        .info-label {
            color: #666;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: #333;
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        
        .health-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: var(--maroon-primary);
            background: #fff;
        }
        
        .upload-area.dragover {
            border-color: var(--maroon-primary);
            background: rgba(128, 0, 0, 0.05);
        }
        
        .gallery-item {
            position: relative;
            margin-bottom: 1rem;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .gallery-actions {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            padding: 0.5rem;
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .gallery-item:hover .gallery-actions {
            opacity: 1;
        }
        
        /* Health status colors */
        .bg-health-excellent { background-color: #28a745 !important; }
        .bg-health-good { background-color: #17a2b8 !important; }
        .bg-health-fair { background-color: #ffc107 !important; }
        .bg-health-poor { background-color: #dc3545 !important; }
        .bg-health-sick { background-color: #dc3545 !important; }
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

<div class="cattle-detail-container">
    <!-- Back Button -->
    <a href="profile.php" class="btn btn-outline-maroon mb-4">
        <i class="fas fa-arrow-left me-2"></i> Back to Profile
    </a>
    
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="display-5 fw-bold text-maroon-dark mb-2">
                <?php echo htmlspecialchars($cattle['name'] ?? 'Unnamed Cattle'); ?>
            </h1>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-maroon fs-6"><?php echo htmlspecialchars($cattle['cattle_code'] ?? 'N/A'); ?></span>
                <?php if (isset($cattle['gender']) && $cattle['gender']): ?>
                    <span class="badge bg-<?php echo $cattle['gender'] === 'Bull' ? 'primary' : ($cattle['gender'] === 'Cow' ? 'danger' : 'secondary'); ?> fs-6">
                        <i class="fas fa-<?php echo $cattle['gender'] === 'Bull' ? 'mars' : ($cattle['gender'] === 'Cow' ? 'venus' : 'child'); ?> me-1"></i>
                        <?php echo htmlspecialchars($cattle['gender']); ?>
                    </span>
                <?php endif; ?>
                <?php if (isset($cattle['market_status']) && $cattle['market_status'] === 'Active'): ?>
                    <span class="badge bg-success fs-6">
                        <i class="fas fa-store me-1"></i> Listed
                    </span>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!isset($cattle['market_status']) || $cattle['market_status'] !== 'Active'): ?>
            <a href="profile.php" class="btn btn-maroon">
                <i class="fas fa-store me-2"></i> List on Market
            </a>
        <?php endif; ?>
    </div>
    
    <div class="row">
        <!-- Left Column: Images -->
        <div class="col-lg-8">
            <!-- Main Image Display -->
            <div class="main-image-container">
                <?php 
                $primary_image = null;
                if (!empty($images) && is_array($images)) {
                    foreach ($images as $img) {
                        if (isset($img['is_primary']) && $img['is_primary']) {
                            $primary_image = $img;
                            break;
                        }
                    }
                    if (!$primary_image && count($images) > 0) {
                        $primary_image = $images[0];
                    }
                }
                ?>
                
                <?php if ($primary_image): ?>
                    <img src="<?php echo htmlspecialchars($primary_image['image_path']); ?>" 
                         alt="<?php echo htmlspecialchars($cattle['name']); ?>" 
                         class="main-image"
                         id="mainImage">
                    <?php if (isset($primary_image['is_primary']) && $primary_image['is_primary']): ?>
                        <span class="badge bg-success image-badge px-3 py-2">
                            <i class="fas fa-star me-1"></i> Primary
                        </span>
                    <?php endif; ?>
                <?php elseif (!empty($cattle['img_profile'])): ?>
                    <img src="<?php echo htmlspecialchars($cattle['img_profile']); ?>" 
                         alt="<?php echo htmlspecialchars($cattle['name']); ?>" 
                         class="main-image"
                         id="mainImage">
                <?php else: ?>
                    <img src="assets/images/cattle-placeholder.jpg" 
                         alt="Cattle Placeholder" 
                         class="main-image"
                         id="mainImage">
                <?php endif; ?>
            </div>
            
            <!-- Image Thumbnails -->
            <?php if (!empty($images) && is_array($images) && count($images) > 1): ?>
                <div class="thumbnail-container">
                    <?php foreach ($images as $index => $img): ?>
                        <img src="<?php echo htmlspecialchars($img['image_path']); ?>" 
                             alt="Thumbnail <?php echo $index + 1; ?>"
                             class="thumbnail <?php echo (isset($img['is_primary']) && $img['is_primary']) ? 'active' : ''; ?>"
                             onclick="changeMainImage('<?php echo htmlspecialchars($img['image_path']); ?>', this)">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Image Upload Section -->
            <div class="info-card mt-4">
                <h4 class="text-maroon-dark mb-3"><i class="fas fa-images me-2"></i> Upload Cattle Images</h4>
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="action" value="upload_image">
                    
                    <div class="upload-area" id="dropZone" onclick="document.getElementById('imageFiles').click()">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Drag & Drop Images Here</h5>
                        <p class="text-muted mb-3">or click to browse</p>
                        <p class="small text-muted">Supports JPG, PNG, GIF (Max 10MB each)</p>
                    </div>
                    
                    <input type="file" name="cattle_images[]" 
                           id="imageFiles" 
                           multiple 
                           accept="image/*"
                           style="display: none;"
                           onchange="previewFiles()">
                    
                    <div id="filePreview" class="mt-3"></div>
                    
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-maroon px-4">
                            <i class="fas fa-upload me-2"></i> Upload Images
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Image Gallery -->
            <?php if (!empty($images) && is_array($images)): ?>
                <div class="info-card mt-4">
                    <h4 class="text-maroon-dark mb-3"><i class="fas fa-th me-2"></i> Image Gallery</h4>
                    <div class="row" id="imageGallery">
                        <?php foreach ($images as $img): ?>
                            <div class="col-md-4 col-sm-6 mb-3">
                                <div class="gallery-item">
                                    <img src="<?php echo htmlspecialchars($img['image_path']); ?>" 
                                         alt="Cattle Image"
                                         class="img-fluid">
                                    <div class="gallery-actions">
                                        <?php if (!isset($img['is_primary']) || !$img['is_primary']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="set_primary">
                                                <input type="hidden" name="image_id" value="<?php echo $img['image_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-light" 
                                                        title="Set as Primary">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($img['image_id'] != 0): // Don't show delete for profile image ?>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Delete this image?')">
                                                <input type="hidden" name="action" value="delete_image">
                                                <input type="hidden" name="image_id" value="<?php echo $img['image_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                        title="Delete Image">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (isset($img['is_primary']) && $img['is_primary']): ?>
                                        <span class="badge bg-success position-absolute top-0 start-0 m-2">
                                            <i class="fas fa-star me-1"></i> Primary
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo isset($img['image_type']) ? ucfirst($img['image_type']) : 'Image'; ?>
                                    <?php if (!empty($img['image_description'])): ?>
                                        - <?php echo htmlspecialchars($img['image_description']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Right Column: Details -->
        <div class="col-lg-4">
            <!-- Basic Information -->
            <div class="info-card">
                <h4 class="text-maroon-dark mb-3"><i class="fas fa-info-circle me-2"></i> Basic Information</h4>
                
                <div class="mb-3">
                    <div class="info-label">Breed</div>
                    <div class="info-value">
                        <span class="badge bg-maroon"><?php echo htmlspecialchars($cattle['breed_name'] ?? 'Unknown'); ?></span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="info-label">Color</div>
                    <div class="info-value">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($cattle['color_name'] ?? 'Unknown'); ?></span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="info-label">Weight</div>
                    <div class="info-value fw-bold">
                        <?php echo htmlspecialchars($cattle['weight_kg'] ?? $cattle['weight'] ?? '0'); ?> kg
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="info-label">Birth Date</div>
                    <div class="info-value">
                        <?php 
                        if (!empty($cattle['birth_date']) && $cattle['birth_date'] !== '0000-00-00') {
                            echo date("F j, Y", strtotime($cattle['birth_date']));
                            
                            $birth_date = new DateTime($cattle['birth_date']);
                            $today = new DateTime();
                            $age = $birth_date->diff($today);
                            echo " <small class='text-muted'>(" . $age->y . " years old)</small>";
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="info-label">Health Status</div>
                    <div class="info-value">
                        <?php 
                        $health_status = $cattle['health_status'] ?? 'Good';
                        $health_class = 'bg-health-good';
                        if ($health_status === 'Excellent') $health_class = 'bg-health-excellent';
                        if ($health_status === 'Good') $health_class = 'bg-health-good';
                        if ($health_status === 'Fair') $health_class = 'bg-health-fair';
                        if ($health_status === 'Poor' || $health_status === 'Sick') $health_class = 'bg-health-poor';
                        ?>
                        <span class="badge <?php echo $health_class; ?> health-status">
                            <i class="fas fa-heartbeat me-1"></i> <?php echo htmlspecialchars($health_status); ?>
                        </span>
                    </div>
                </div>
                
                <?php if (!empty($cattle['unique_marks'])): ?>
                    <div class="mb-3">
                        <div class="info-label">Unique Marks</div>
                        <div class="info-value"><?php echo htmlspecialchars($cattle['unique_marks']); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($cattle['notes'])): ?>
                    <div class="mb-3">
                        <div class="info-label">Notes</div>
                        <div class="info-value"><?php echo htmlspecialchars($cattle['notes']); ?></div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Market Information -->
            <?php if (isset($cattle['market_status']) && $cattle['market_status'] === 'Active'): ?>
                <div class="info-card">
                    <h4 class="text-maroon-dark mb-3"><i class="fas fa-store me-2"></i> Market Listing</h4>
                    <div class="alert bg-success-light border-success">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="text-success mb-1">₱<?php echo number_format($cattle['market_price'], 2); ?></h5>
                                <small class="text-muted">Listed Price</small>
                            </div>
                            <span class="badge bg-success">Active</span>
                        </div>
                        <?php if (!empty($cattle['listing_type'])): ?>
                            <small class="text-muted d-block mt-1">Type: <?php echo htmlspecialchars($cattle['listing_type']); ?></small>
                        <?php endif; ?>
                    </div>
                    <form method="POST" action="unlist_cattle.php" class="d-grid">
                        <input type="hidden" name="cattle_id" value="<?php echo $cattle_id; ?>">
                        <input type="hidden" name="listing_id" value="<?php echo $cattle['listing_id']; ?>">
                        <button type="submit" class="btn btn-outline-danger"
                                onclick="return confirm('Remove this cattle from market?')">
                            <i class="fas fa-times me-2"></i> Unlist from Market
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="info-card">
                    <h4 class="text-maroon-dark mb-3"><i class="fas fa-store me-2"></i> Market Status</h4>
                    <div class="alert bg-secondary-light border-secondary">
                        <p class="mb-2">This cattle is not listed on the market.</p>
                        <a href="profile.php" class="btn btn-maroon btn-sm">
                            <i class="fas fa-store me-2"></i> List on Market
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Transaction History -->
            <?php if (!empty($transactions) && is_array($transactions)): ?>
                <div class="info-card">
                    <h4 class="text-maroon-dark mb-3"><i class="fas fa-exchange-alt me-2"></i> Transaction History</h4>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($transactions as $tx): ?>
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($tx['transaction_type']); ?></strong>
                                    <small class="text-muted"><?php echo date("M d, Y", strtotime($tx['transaction_date'])); ?></small>
                                </div>
                                <small class="text-muted">
                                    <?php if ($tx['price']): ?>
                                        ₱<?php echo number_format($tx['price'], 2); ?> • 
                                    <?php endif; ?>
                                    <?php 
                                    if (isset($tx['seller_id']) && $tx['seller_id'] == $current_user_id) {
                                        echo "To: " . htmlspecialchars(($tx['buyer_first'] ?? '') . ' ' . ($tx['buyer_last'] ?? ''));
                                    } else {
                                        echo "From: " . htmlspecialchars(($tx['seller_first'] ?? '') . ' ' . ($tx['seller_last'] ?? ''));
                                    }
                                    ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Function to change main image when thumbnail is clicked
function changeMainImage(src, element) {
    document.getElementById('mainImage').src = src;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    element.classList.add('active');
}

// File upload handling
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('imageFiles');
const filePreview = document.getElementById('filePreview');

// Drag and drop functionality
if (dropZone) {
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            previewFiles();
        }
    });
}

function previewFiles() {
    filePreview.innerHTML = '';
    
    if (fileInput.files.length > 0) {
        const fileList = document.createElement('div');
        fileList.className = 'alert alert-info';
        
        const fileCount = document.createElement('p');
        fileCount.innerHTML = `<strong>${fileInput.files.length} file(s) selected:</strong>`;
        fileList.appendChild(fileCount);
        
        const list = document.createElement('ul');
        list.className = 'mb-0';
        
        Array.from(fileInput.files).forEach((file, index) => {
            const listItem = document.createElement('li');
            listItem.className = 'mb-2';
            listItem.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <span>${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)</span>
                    <span class="badge bg-secondary">${file.type.split('/')[1] || 'unknown'}</span>
                </div>
                <div class="mt-1">
                    <select name="image_type[]" class="form-select form-select-sm">
                        <option value="profile">Profile</option>
                        <option value="side_view">Side View</option>
                        <option value="front_view">Front View</option>
                        <option value="back_view">Back View</option>
                        <option value="ear_tag">Ear Tag</option>
                        <option value="other">Other</option>
                    </select>
                    <input type="text" name="caption[]" class="form-control form-control-sm mt-1" 
                           placeholder="Caption (optional)">
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="radio" 
                               name="set_as_primary" value="${index}" id="primary${index}">
                        <label class="form-check-label" for="primary${index}">
                            Set as primary image
                        </label>
                    </div>
                </div>
            `;
            list.appendChild(listItem);
        });
        
        fileList.appendChild(list);
        filePreview.appendChild(fileList);
    }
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

// Form validation for file size
const uploadForm = document.getElementById('uploadForm');
if (uploadForm) {
    uploadForm.addEventListener('submit', function(e) {
        const maxSize = 10 * 1024 * 1024; // 10MB
        let valid = true;
        
        if (fileInput.files.length > 0) {
            Array.from(fileInput.files).forEach(file => {
                if (file.size > maxSize) {
                    alert(`File "${file.name}" is too large. Maximum size is 10MB.`);
                    valid = false;
                }
            });
        }
        
        if (!valid) {
            e.preventDefault();
        }
    });
}
</script>
</body>
</html>