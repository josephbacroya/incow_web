<?php
// market.php - CLEANED VERSION
include 'config/database.php';
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='container py-5'>
        <div class='card shadow-lg border-0 p-5 text-center' style='max-width: 600px; margin: 0 auto;'>
            <div class='card-body'>
                <i class='fas fa-lock fa-4x text-maroon mb-4'></i>
                <h1 class='text-maroon mb-3'>Access Restricted</h1>
                <p class='lead text-muted mb-4'>Please log in to access the cattle marketplace.</p>
                <a href='login.php' class='btn btn-maroon btn-lg px-4'>
                    <i class='fas fa-sign-in-alt me-2'></i> Log In
                </a>
            </div>
        </div>
    </div>";
    include 'footer.php';
    exit;
}

// Get filters
$search = $_GET['search'] ?? '';
$gender = $_GET['gender'] ?? '';
$type = $_GET['type'] ?? '';
$breed = $_GET['breed'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Fetch listings
$database = new Database();
$db = $database->getConnection();
$listings = [];
$stats = ['total_listings' => 0, 'for_sale' => 0, 'for_trade' => 0, 'avg_price' => 0];
$breeds = [];

if ($db) {
    try {
        // Get breeds
        $stmt = $db->query("SELECT breed_id, breed_name FROM cattle_breeds ORDER BY breed_name");
        $breeds = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Main listings query - FIXED
        $sql = "
            SELECT 
                ml.listing_id,
                ml.listing_type,
                ml.price,
                ml.description,
                ml.created_at,
                ml.view_count,
                ml.is_featured,
                ml.expires_at,
                ml.status as listing_status,
                c.cattle_id,
                c.cattle_tag,
                c.name as cattle_name,
                c.cattle_code,
                c.gender,
                c.weight_kg,
                c.birth_date,
                c.health_status,
                c.img_profile,
                b.breed_name,
                col.color_name,
                u.first_name,
                u.last_name,
                u.profile_picture,
                -- Get primary image or fallback to profile image
                COALESCE(
                    (SELECT ci.image_path FROM cattle_images ci WHERE ci.cattle_id = c.cattle_id AND ci.is_primary = 1 LIMIT 1),
                    c.img_profile,
                    'assets/images/cattle-market.jpg'
                ) as display_image,
                DATEDIFF(ml.expires_at, CURDATE()) as days_remaining
            FROM tbl_market_listings ml
            JOIN cattle c ON ml.cattle_id = c.cattle_id
            LEFT JOIN cattle_breeds b ON c.breed_id = b.breed_id
            LEFT JOIN cattle_colors col ON c.color_id = col.color_id
            JOIN tbl_users u ON ml.seller_id = u.user_id
            WHERE ml.status = 'Active'
        ";
        
        $params = [];
        $conditions = [];
        
        if (!empty($search)) {
            $conditions[] = "(c.name LIKE ? OR c.cattle_tag LIKE ? OR b.breed_name LIKE ? OR ml.description LIKE ?)";
            $search_term = "%$search%";
            array_push($params, $search_term, $search_term, $search_term, $search_term);
        }
        
        if (!empty($gender)) {
            if ($gender === 'Male') {
                $conditions[] = "c.gender = 'Bull'";
            } elseif ($gender === 'Female') {
                $conditions[] = "c.gender = 'Cow'";
            } else {
                $conditions[] = "c.gender = ?";
                $params[] = $gender;
            }
        }
        
        if (!empty($type)) {
            $conditions[] = "ml.listing_type = ?";
            $params[] = $type;
        }
        
        if (!empty($breed)) {
            $conditions[] = "b.breed_name = ?";
            $params[] = $breed;
        }
        
        if (!empty($min_price) && is_numeric($min_price)) {
            $conditions[] = "ml.price >= ?";
            $params[] = $min_price;
        }
        
        if (!empty($max_price) && is_numeric($max_price)) {
            $conditions[] = "ml.price <= ?";
            $params[] = $max_price;
        }
        
        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        
        // Apply sorting
        switch ($sort) {
            case 'price_low': $sql .= " ORDER BY ml.price ASC"; break;
            case 'price_high': $sql .= " ORDER BY ml.price DESC"; break;
            case 'age': $sql .= " ORDER BY c.birth_date ASC"; break;
            case 'weight': $sql .= " ORDER BY c.weight_kg DESC"; break;
            case 'popular': $sql .= " ORDER BY ml.view_count DESC"; break;
            default: $sql .= " ORDER BY ml.is_featured DESC, ml.created_at DESC";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get stats
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total_listings,
                SUM(CASE WHEN listing_type = 'For Sale' THEN 1 ELSE 0 END) as for_sale,
                SUM(CASE WHEN listing_type = 'For Trade' THEN 1 ELSE 0 END) as for_trade,
                ROUND(AVG(price), 2) as avg_price
            FROM tbl_market_listings 
            WHERE status = 'Active'
        ");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: $stats;
        
    } catch (Exception $e) {
        error_log("Market query error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cattle Marketplace | InCOWgnito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/market.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .marketplace-header {
            background: white;
            color: #5c0000;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-bottom: 3px solid #fdf2f2;
        }
        
        .market-stats {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-top: -40px;
            position: relative;
            z-index: 10;
            border: 1px solid #fdf2f2;
        }
        
        .listing-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background-color: #f5f5f5;
        }
        
        .listing-card {
            height: 100%;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            background: white;
            overflow: hidden;
        }
        
        .listing-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        
        .listing-card.featured {
            border: 2px solid #d4af37;
        }
        
        .filter-sidebar {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 1.5rem;
        }
        
        .price-tag {
            font-size: 1.5rem;
            font-weight: bold;
            color: #ffffffff;
        }
    </style>
</head>
<body>

<!-- Marketplace Header -->
<div class="marketplace-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-3">Cattle Marketplace</h1>
                <p class="lead mb-4">Discover premium cattle from trusted sellers. Buy, sell, or trade with confidence.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="profile.php" class="btn btn-maroon btn-lg">
                    <i class="fas fa-plus-circle me-2"></i> List Your Cattle
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Market Statistics -->
<div class="container">
    <div class="market-stats">
        <div class="row text-center">
            <div class="col-md-3 col-6 mb-3">
                <div class="display-6 fw-bold text-maroon"><?php echo $stats['total_listings']; ?></div>
                <small class="text-muted">Active Listings</small>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="display-6 fw-bold text-maroon"><?php echo $stats['for_sale']; ?></div>
                <small class="text-muted">For Sale</small>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="display-6 fw-bold text-maroon"><?php echo $stats['for_trade']; ?></div>
                <small class="text-muted">For Trade</small>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="display-6 fw-bold text-maroon">₱<?php echo number_format($stats['avg_price'], 0); ?></div>
                <small class="text-muted">Average Price</small>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container py-4">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="filter-sidebar">
                <h4 class="mb-4 text-maroon-dark"><i class="fas fa-filter me-2"></i> Filters</h4>
                
                <form method="GET" id="marketFilters">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search listings..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Price Range (₱)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control" placeholder="Min" value="<?php echo htmlspecialchars($min_price); ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control" placeholder="Max" value="<?php echo htmlspecialchars($max_price); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Gender -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">All Genders</option>
                            <option value="Male" <?php echo $gender === 'Male' ? 'selected' : ''; ?>>Male (Bull)</option>
                            <option value="Female" <?php echo $gender === 'Female' ? 'selected' : ''; ?>>Female (Cow)</option>
                            <option value="Calf" <?php echo $gender === 'Calf' ? 'selected' : ''; ?>>Calf</option>
                        </select>
                    </div>
                    
                    <!-- Listing Type -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Listing Type</label>
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="For Sale" <?php echo $type === 'For Sale' ? 'selected' : ''; ?>>For Sale</option>
                            <option value="For Trade" <?php echo $type === 'For Trade' ? 'selected' : ''; ?>>For Trade</option>
                        </select>
                    </div>
                    
                    <!-- Breed -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Breed</label>
                        <select name="breed" class="form-select">
                            <option value="">All Breeds</option>
                            <?php foreach ($breeds as $breed_option): ?>
                                <option value="<?php echo htmlspecialchars($breed_option['breed_name']); ?>" <?php echo $breed === $breed_option['breed_name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($breed_option['breed_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Sort -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-maroon">
                            <i class="fas fa-filter me-2"></i> Apply Filters
                        </button>
                        <a href="market.php" class="btn btn-outline-maroon">
                            <i class="fas fa-undo me-2"></i> Clear All
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Listings Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="mb-0">Available Listings</h3>
                <div class="text-muted">
                    Showing <strong class="text-maroon"><?php echo count($listings); ?></strong> of <?php echo $stats['total_listings']; ?> results
                </div>
            </div>
            
            <?php if (empty($listings)): ?>
                <div class="empty-state text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h3 class="text-muted mb-3">No Listings Found</h3>
                    <p class="text-muted mb-4">Try adjusting your filters or check back later for new listings.</p>
                    <a href="market.php" class="btn btn-maroon">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($listings as $listing): ?>
                        <div class="col-xl-4 col-lg-6 col-md-6">
                            <div class="listing-card <?php echo $listing['is_featured'] ? 'featured' : ''; ?>">
                                <!-- Image -->
                                <div class="position-relative">
                                    <img src="<?php echo htmlspecialchars($listing['display_image']); ?>" 
                                         class="listing-image" 
                                         alt="<?php echo htmlspecialchars($listing['cattle_name']); ?>"
                                         loading="lazy"
                                         onerror="this.src='assets/images/cattle-market.jpg'">
                                    
                                    <!-- Badges -->
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <?php if ($listing['is_featured']): ?>
                                            <span class="badge bg-warning mb-1 d-block">
                                                <i class="fas fa-star me-1"></i> Featured
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge bg-<?php echo $listing['listing_type'] === 'For Sale' ? 'success' : 'info'; ?>">
                                            <?php echo $listing['listing_type']; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Card Body -->
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($listing['cattle_name']); ?></h5>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">
                                            <i class="fas fa-cow me-1"></i>
                                            <?php echo htmlspecialchars($listing['breed_name'] ?? 'Unknown'); ?>
                                        </span>
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($listing['first_name']); ?>
                                        </small>
                                    </div>
                                    
                                    <!-- Quick Stats -->
                                    <div class="row g-2 mb-3">
                                        <div class="col-4">
                                            <div class="text-center p-2 bg-light rounded">
                                                <small class="text-muted d-block">Age</small>
                                                <strong>
                                                    <?php 
                                                        if (!empty($listing['birth_date']) && $listing['birth_date'] !== '0000-00-00') {
                                                            $age = date_diff(date_create($listing['birth_date']), date_create('today'))->y;
                                                            echo $age . 'y';
                                                        } else {
                                                            echo 'N/A';
                                                        }
                                                    ?>
                                                </strong>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-center p-2 bg-light rounded">
                                                <small class="text-muted d-block">Weight</small>
                                                <strong><?php echo htmlspecialchars($listing['weight_kg'] ?? 'N/A'); ?> kg</strong>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-center p-2 bg-light rounded">
                                                <small class="text-muted d-block">Health</small>
                                                <strong><?php echo htmlspecialchars($listing['health_status'] ?? 'Good'); ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Price & Actions -->
                                    <div class="d-flex justify-content-between align-items-center">
                                        <?php if ($listing['listing_type'] === 'For Sale'): ?>
                                            <div class="price-tag">₱<?php echo number_format($listing['price'], 2); ?></div>
                                        <?php else: ?>
                                            <div class="text-info fw-bold">For Trade</div>
                                        <?php endif; ?>
                                        
                                        <a href="listing_details.php?id=<?php echo $listing['listing_id']; ?>" 
                                           class="btn btn-sm btn-maroon">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- Card Footer -->
                                <div class="card-footer bg-light">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="far fa-eye me-1"></i>
                                            <?php echo $listing['view_count']; ?> views
                                        </small>
                                        <small class="text-muted">
                                            Listed <?php echo date("M d", strtotime($listing['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Price validation
    const filterForm = document.getElementById('marketFilters');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            const minPrice = this.querySelector('[name="min_price"]');
            const maxPrice = this.querySelector('[name="max_price"]');
            
            if (minPrice.value && maxPrice.value && parseFloat(minPrice.value) > parseFloat(maxPrice.value)) {
                e.preventDefault();
                alert('Minimum price cannot be greater than maximum price.');
                minPrice.focus();
            }
        });
    }
});
</script>
</body>
</html>
<?php include 'footer.php'; ?>