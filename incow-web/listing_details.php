<?php
// listing_details.php - FIXED VERSION
include 'config/database.php';
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$listing_id = intval($_GET['id'] ?? 0);
$listing = null;
$similar_listings = [];
$cattle_images = [];

if ($listing_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Increment view count
        $db->prepare("UPDATE tbl_market_listings SET view_count = view_count + 1 WHERE listing_id = ?")
           ->execute([$listing_id]);
        
        // Fetch listing details
        $stmt = $db->prepare("
            SELECT 
                ml.*,
                c.*,
                cb.breed_name,
                cc.color_name,
                u.*,
                DATEDIFF(ml.expires_at, CURDATE()) as days_remaining,
                -- Get primary cattle image
                COALESCE(
                    (SELECT ci.image_path FROM cattle_images ci WHERE ci.cattle_id = c.cattle_id AND ci.is_primary = 1 LIMIT 1),
                    c.img_profile,
                    'assets/images/cattle-detail.jpg'
                ) as display_image
            FROM tbl_market_listings ml
            JOIN cattle c ON ml.cattle_id = c.cattle_id
            JOIN cattle_breeds cb ON c.breed_id = cb.breed_id
            JOIN cattle_colors cc ON c.color_id = cc.color_id
            JOIN tbl_users u ON ml.seller_id = u.user_id
            WHERE ml.listing_id = ? AND ml.status = 'Active'
        ");
        $stmt->execute([$listing_id]);
        $listing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($listing) {
            // Fetch all cattle images for gallery
            $stmt = $db->prepare("
                SELECT image_path, is_primary, image_description
                FROM cattle_images 
                WHERE cattle_id = ?
                ORDER BY is_primary DESC, captured_at DESC
            ");
            $stmt->execute([$listing['cattle_id']]);
            $cattle_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add profile image if no cattle images
            if (empty($cattle_images) && !empty($listing['img_profile'])) {
                $cattle_images[] = [
                    'image_path' => $listing['img_profile'],
                    'is_primary' => 1,
                    'image_description' => 'Main Image'
                ];
            }
            
            // If still no images, use display_image
            if (empty($cattle_images)) {
                $cattle_images[] = [
                    'image_path' => $listing['display_image'],
                    'is_primary' => 1,
                    'image_description' => 'Main Image'
                ];
            }
            
            // Fetch similar listings
            $stmt = $db->prepare("
                SELECT 
                    ml.listing_id, 
                    c.name, 
                    cb.breed_name, 
                    ml.price,
                    COALESCE(
                        (SELECT ci.image_path FROM cattle_images ci WHERE ci.cattle_id = c.cattle_id AND ci.is_primary = 1 LIMIT 1),
                        c.img_profile,
                        'assets/images/cattle-thumb.jpg'
                    ) as display_image
                FROM tbl_market_listings ml
                JOIN cattle c ON ml.cattle_id = c.cattle_id
                JOIN cattle_breeds cb ON c.breed_id = cb.breed_id
                WHERE ml.status = 'Active' 
                AND ml.listing_id != ?
                AND (cb.breed_name = ? OR ml.listing_type = ?)
                LIMIT 4
            ");
            $stmt->execute([$listing_id, $listing['breed_name'], $listing['listing_type']]);
            $similar_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        error_log("Listing details error: " . $e->getMessage());
    }
}

if (!$listing) {
    header("Location: market.php?error=Listing not found");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($listing['name']); ?> | InCOWgnito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .listing-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            background-color: #f5f5f5;
        }
        
        .image-gallery {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .thumbnail:hover,
        .thumbnail.active {
            border-color: #800000;
        }
        
        .seller-avatar {
            width: 80px;
            height: 80px;
            background: #800000;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            border-radius: 50%;
            margin: 0 auto 1rem;
        }
        
        .price-tag {
            font-size: 3rem;
            font-weight: 800;
            color: #5c0000;
        }
        
        .stat-box {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            border: 1px solid #fdf2f2;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #800000;
        }
        
        .similar-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            background-color: #f5f5f5;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="market.php">Marketplace</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($listing['name']); ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <!-- Main Listing -->
        <div class="col-lg-8">
            <div class="card shadow-lg border-0 mb-4">
                <!-- Image Gallery -->
                <div class="position-relative">
                    <!-- Main image -->
                    <img src="<?php echo htmlspecialchars($cattle_images[0]['image_path']); ?>" 
                         class="card-img-top listing-image" 
                         alt="<?php echo htmlspecialchars($listing['name']); ?>"
                         id="mainImage"
                         loading="eager"
                         onerror="this.src='assets/images/cattle-detail.jpg'">
                    
                    <!-- Badges -->
                    <div class="position-absolute top-0 start-0 m-3">
                        <?php if ($listing['is_featured']): ?>
                            <span class="badge bg-warning fs-6 p-2">
                                <i class="fas fa-star me-1"></i> Featured Listing
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="position-absolute top-0 end-0 m-3">
                        <span class="badge bg-<?php echo $listing['listing_type'] === 'For Sale' ? 'success' : 'info'; ?> fs-6 p-2">
                            <?php echo htmlspecialchars($listing['listing_type']); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Image Gallery Thumbnails -->
                <?php if (count($cattle_images) > 1): ?>
                    <div class="card-body pt-0">
                        <div class="image-gallery">
                            <?php foreach ($cattle_images as $index => $img): ?>
                                <img src="<?php echo htmlspecialchars($img['image_path']); ?>" 
                                     class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     alt="Thumbnail <?php echo $index + 1; ?>"
                                     onclick="changeMainImage('<?php echo htmlspecialchars($img['image_path']); ?>', this)"
                                     onerror="this.style.display='none'">
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Listing Body -->
                <div class="card-body">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h1 class="display-6 fw-bold text-maroon-dark"><?php echo htmlspecialchars($listing['name']); ?></h1>
                            <p class="lead text-muted">
                                <i class="fas fa-cow me-2 text-maroon"></i>
                                <?php echo htmlspecialchars($listing['breed_name']); ?> • 
                                <?php echo htmlspecialchars($listing['color_name']); ?>
                            </p>
                        </div>
                        
                        <?php if ($listing['listing_type'] === 'For Sale'): ?>
                            <div class="text-end">
                                <div class="price-tag">₱<?php echo number_format($listing['price'], 2); ?></div>
                                <small class="text-muted">Negotiable</small>
                            </div>
                        <?php else: ?>
                            <div class="text-end">
                                <div class="display-6 fw-bold text-info">For Trade</div>
                                <small class="text-muted">Looking for exchange</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Key Specifications -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-3 col-6">
                            <div class="stat-box">
                                <div class="stat-value text-maroon"><?php echo htmlspecialchars($listing['gender']); ?></div>
                                <small class="text-muted">Gender</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-box">
                                <div class="stat-value text-maroon"><?php echo htmlspecialchars($listing['weight_kg']); ?> kg</div>
                                <small class="text-muted">Weight</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-box">
                                <div class="stat-value text-maroon">
                                    <?php 
                                        if (!empty($listing['birth_date']) && $listing['birth_date'] !== '0000-00-00') {
                                            $age = date_diff(date_create($listing['birth_date']), date_create('today'))->y;
                                            echo $age . ' years';
                                        } else {
                                            echo 'N/A';
                                        }
                                    ?>
                                </div>
                                <small class="text-muted">Age</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-box">
                                <div class="stat-value text-<?php 
                                    echo match($listing['health_status']) {
                                        'Excellent' => 'success',
                                        'Good' => 'info',
                                        'Fair' => 'warning',
                                        default => 'danger'
                                    };
                                ?>">
                                    <?php echo htmlspecialchars($listing['health_status']); ?>
                                </div>
                                <small class="text-muted">Health Status</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <?php if (!empty($listing['description'])): ?>
                        <div class="mb-4">
                            <h4 class="mb-3 text-maroon-dark"><i class="fas fa-file-alt me-2"></i> Description</h4>
                            <div class="p-3 bg-light rounded">
                                <?php echo nl2br(htmlspecialchars($listing['description'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Additional Details -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <h5 class="text-maroon-dark"><i class="fas fa-info-circle me-2"></i> Additional Information</h5>
                            <table class="table table-sm">
                                <tr>
                                    <th>Cattle ID:</th>
                                    <td><?php echo htmlspecialchars($listing['cattle_code']); ?></td>
                                </tr>
                                <tr>
                                    <th>Listed On:</th>
                                    <td><?php echo date("F j, Y", strtotime($listing['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Listing Expires:</th>
                                    <td>
                                        <?php if ($listing['days_remaining'] > 0): ?>
                                            In <?php echo $listing['days_remaining']; ?> days
                                        <?php else: ?>
                                            <span class="text-danger">Expired</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Views:</th>
                                    <td><?php echo $listing['view_count']; ?> views</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-maroon-dark"><i class="fas fa-map-marker-alt me-2"></i> Location Details</h5>
                            <div class="p-3 bg-light rounded">
                                <p class="mb-2">
                                    <strong>Seller Location:</strong><br>
                                    <?php echo htmlspecialchars($listing['address_city'] . ', ' . $listing['address_province']); ?>
                                </p>
                                <p class="mb-0">
                                    <strong>Available for:</strong><br>
                                    Local pickup • Nationwide delivery (arranged)
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Seller Card - FIXED to show seller's profile picture -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-maroon text-white">
                    <h5 class="mb-0"><i class="fas fa-user-tie me-2"></i> Seller Information</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if (!empty($listing['profile_picture']) && file_exists($listing['profile_picture'])): ?>
                            <img src="<?php echo htmlspecialchars($listing['profile_picture']); ?>" 
                                 alt="Seller Profile" 
                                 class="seller-avatar"
                                 style="object-fit: cover; border: 3px solid white;">
                        <?php else: ?>
                            <div class="seller-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h5 class="text-maroon-dark"><?php echo htmlspecialchars($listing['first_name'] . ' ' . $listing['last_name']); ?></h5>
                    <p class="text-muted mb-2">
                        <i class="fas fa-briefcase me-1 text-maroon"></i>
                        <?php echo htmlspecialchars($listing['user_role']); ?>
                    </p>
                    <p class="text-muted mb-3">
                        <i class="fas fa-map-marker-alt me-1 text-maroon"></i>
                        <?php echo htmlspecialchars($listing['address_city'] . ', ' . $listing['address_province']); ?>
                    </p>
                    
                    <!-- Contact Info -->
                    <div class="border-top pt-3">
                        <h6 class="mb-3 text-maroon-dark">Contact Information</h6>
                        <div class="text-start">
                            <p class="mb-2">
                                <i class="fas fa-phone me-2 text-maroon"></i>
                                <?php echo htmlspecialchars($listing['contact_number']); ?>
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-envelope me-2 text-maroon"></i>
                                <?php echo htmlspecialchars($listing['email']); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Seller Stats -->
                    <div class="border-top mt-3 pt-3">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="fw-bold text-maroon">
                                    <?php
                                    // Get actual listing count
                                    $stmt = $db->prepare("SELECT COUNT(*) FROM tbl_market_listings WHERE seller_id = ? AND status = 'Active'");
                                    $stmt->execute([$listing['seller_id']]);
                                    echo $stmt->fetchColumn();
                                    ?>
                                </div>
                                <small class="text-muted">Listings</small>
                            </div>
                            <div class="col-6">
                                <div class="fw-bold text-maroon">Member</div>
                                <small class="text-muted">
                                    <?php echo date("M Y", strtotime($listing['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <?php if ($listing['seller_id'] != $_SESSION['user_id']): ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <h5 class="mb-3 text-maroon-dark">Interested in this cattle?</h5>
                        
                        <?php if ($listing['listing_type'] === 'For Sale'): ?>
                            <button class="btn btn-success btn-lg w-100 mb-2" data-bs-toggle="modal" data-bs-target="#buyModal">
                                <i class="fas fa-shopping-cart me-2"></i> Make Offer
                            </button>
                        <?php else: ?>
                            <button class="btn btn-info btn-lg w-100 mb-2" data-bs-toggle="modal" data-bs-target="#tradeModal">
                                <i class="fas fa-exchange-alt me-2"></i> Propose Trade
                            </button>
                        <?php endif; ?>
                        
                        <button class="btn btn-outline-maroon btn-lg w-100" data-bs-toggle="modal" data-bs-target="#inquiryModal">
                            <i class="fas fa-question-circle me-2"></i> Ask Question
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info bg-light border-info">
                    <i class="fas fa-info-circle me-2 text-info"></i>
                    This is your own listing. Manage it from your profile.
                </div>
            <?php endif; ?>
            
            <!-- Similar Listings -->
            <?php if (!empty($similar_listings)): ?>
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 text-maroon-dark"><i class="fas fa-cow me-2"></i> Similar Listings</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($similar_listings as $similar): ?>
                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                <img src="<?php echo htmlspecialchars($similar['display_image']); ?>" 
                                     class="similar-thumb me-3" 
                                     alt="<?php echo htmlspecialchars($similar['name']); ?>"
                                     onerror="this.src='assets/images/cattle-thumb.jpg'">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($similar['name']); ?></h6>
                                    <p class="text-muted mb-0 small"><?php echo htmlspecialchars($similar['breed_name']); ?></p>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success">₱<?php echo number_format($similar['price'], 2); ?></div>
                                    <a href="listing_details.php?id=<?php echo $similar['listing_id']; ?>" class="small text-maroon">View</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <a href="market.php?breed=<?php echo urlencode($listing['breed_name']); ?>" 
                           class="btn btn-outline-maroon w-100">
                            Browse More <?php echo htmlspecialchars($listing['breed_name']); ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Image gallery functionality
function changeMainImage(src, element) {
    document.getElementById('mainImage').src = src;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    element.classList.add('active');
}

document.addEventListener('DOMContentLoaded', function() {
    // Preload all images in gallery
    const thumbnails = document.querySelectorAll('.thumbnail');
    thumbnails.forEach(thumb => {
        const img = new Image();
        img.src = thumb.src;
    });
});
</script>
</body>
</html>
<?php include 'footer.php'; ?>