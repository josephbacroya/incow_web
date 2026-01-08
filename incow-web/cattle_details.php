<?php
// cattle_details.php - View details for both admin and user listings
include 'config/database.php';
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$cattle_id = $_GET['id'] ?? 0;
$source = $_GET['source'] ?? 'admin';
$cattle = null;
$seller = null;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        if ($source === 'admin') {
            // Fetch from admin listings
            $stmt = $db->prepare("
                SELECT c.*, u.first_name, u.last_name, u.contact_number, u.email
                FROM tbl_cattle c
                LEFT JOIN tbl_users u ON 1=1
                WHERE c.cattle_id = :id
            ");
        } else {
            // Fetch from user listings
            $stmt = $db->prepare("
                SELECT 
                    c.*, 
                    u.first_name, 
                    u.last_name, 
                    u.contact_number, 
                    u.email,
                    u.user_id as seller_id,
                    cb.breed_name,
                    cc.color_name
                FROM cattle c
                INNER JOIN tbl_users u ON c.farmer_id = u.user_id
                LEFT JOIN cattle_breeds cb ON c.breed_id = cb.breed_id
                LEFT JOIN cattle_colors cc ON c.color_id = cc.color_id
                WHERE c.cattle_id = :id
                AND c.market_status != 'Not Listed'
            ");
        }
        
        $stmt->bindParam(':id', $cattle_id, PDO::PARAM_INT);
        $stmt->execute();
        $cattle = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cattle) {
            header("Location: market.php?error=Cattle not found");
            exit;
        }
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<div class="container py-4">
    <?php if ($cattle): ?>
        <div class="card">
            <div class="card-header bg-maroon text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><?php echo htmlspecialchars($cattle['breed_name'] ?? $cattle['breed'] ?? 'Cattle Details'); ?></h2>
                    <div>
                        <?php if (isset($cattle['market_status'])): ?>
                            <span class="badge bg-<?php echo $cattle['market_status'] === 'For Sale' ? 'warning' : 'info'; ?>">
                                <?php echo htmlspecialchars($cattle['market_status']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($source === 'user'): ?>
                            <span class="badge bg-primary">User Listing</span>
                        <?php else: ?>
                            <span class="badge bg-success">Admin Verified</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row">
                    <!-- Image Section -->
                    <div class="col-md-5">
                        <div class="text-center mb-4">
                            <img src="<?php echo htmlspecialchars($cattle['img_profile'] ?? $cattle['image_url'] ?? 'assets/images/placeholder.jpg'); ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($cattle['breed_name'] ?? $cattle['breed']); ?>"
                                 style="max-height: 400px; object-fit: cover;">
                        </div>
                        
                        <?php if (isset($cattle['market_status']) && $cattle['market_status'] === 'For Sale'): ?>
                            <div class="alert alert-success text-center">
                                <h3 class="mb-2">₱<?php echo number_format($cattle['market_price'] ?? $cattle['price'] ?? 0, 2); ?></h3>
                                <p class="mb-0">Asking Price</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Details Section -->
                    <div class="col-md-7">
                        <h4 class="border-bottom pb-2 mb-3">Cattle Information</h4>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Breed:</strong>
                                <p><?php echo htmlspecialchars($cattle['breed_name'] ?? $cattle['breed'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <strong>Gender:</strong>
                                <p><?php echo htmlspecialchars($cattle['gender'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Weight:</strong>
                                <p><?php echo htmlspecialchars(($cattle['weight_kg'] ?? $cattle['weight'] ?? '0') . ' kg'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <strong>Age:</strong>
                                <p>
                                    <?php 
                                        if (isset($cattle['age_months'])) {
                                            echo htmlspecialchars($cattle['age_months'] . ' months');
                                        } elseif (isset($cattle['birth_date']) && $cattle['birth_date'] !== '0000-00-00') {
                                            $age = date_diff(date_create($cattle['birth_date']), date_create('today'))->y;
                                            echo htmlspecialchars($age . ' years');
                                        } else {
                                            echo 'N/A';
                                        }
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if (isset($cattle['color_name'])): ?>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Color:</strong>
                                    <p><?php echo htmlspecialchars($cattle['color_name']); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($cattle['market_description']) || !empty($cattle['description'])): ?>
                            <div class="mb-3">
                                <strong>Description:</strong>
                                <p><?php echo htmlspecialchars($cattle['market_description'] ?? $cattle['description'] ?? ''); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Seller Information -->
                        <div class="card mt-4">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="fas fa-user me-2"></i> Seller Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Name:</strong>
                                        <p><?php echo htmlspecialchars($cattle['first_name'] . ' ' . $cattle['last_name']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Contact:</strong>
                                        <p><?php echo htmlspecialchars($cattle['contact_number'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>
                                <?php if (isset($cattle['email'])): ?>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <strong>Email:</strong>
                                            <p><?php echo htmlspecialchars($cattle['email']); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4">
                            <?php if ($source === 'user' && isset($_SESSION['user_id']) && $_SESSION['user_id'] != ($cattle['seller_id'] ?? 0)): ?>
                                <div class="d-grid gap-2 d-md-flex">
                                    <?php if ($cattle['market_status'] === 'For Sale'): ?>
                                        <button class="btn btn-success btn-lg me-2" data-bs-toggle="modal" data-bs-target="#buyModal">
                                            <i class="fas fa-shopping-cart me-2"></i> Buy Now
                                        </button>
                                        <button class="btn btn-outline-primary btn-lg" data-bs-toggle="modal" data-bs-target="#inquiryModal">
                                            <i class="fas fa-question-circle me-2"></i> Make Inquiry
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-info btn-lg" data-bs-toggle="modal" data-bs-target="#tradeModal">
                                            <i class="fas fa-exchange-alt me-2"></i> Propose Trade
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($source === 'user' && isset($_SESSION['user_id']) && $_SESSION['user_id'] == ($cattle['seller_id'] ?? 0)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> This is your own listing. You can manage it from your profile.
                                </div>
                                <a href="profile.php" class="btn btn-outline-maroon">
                                    <i class="fas fa-arrow-left me-2"></i> Back to Profile
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            Cattle listing not found.
        </div>
    <?php endif; ?>
</div>

<!-- Modals for actions -->
<div class="modal fade" id="buyModal" tabindex="-1" aria-labelledby="buyModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="process_transaction.php">
                <input type="hidden" name="cattle_id" value="<?php echo $cattle_id; ?>">
                <input type="hidden" name="source" value="<?php echo $source; ?>">
                <input type="hidden" name="action" value="buy">
                <div class="modal-header">
                    <h5 class="modal-title" id="buyModalLabel">Purchase Confirmation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        You are about to purchase this cattle. Please confirm your details.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Purchase Price (₱)</label>
                        <input type="text" class="form-control" value="₱<?php echo number_format($cattle['market_price'] ?? $cattle['price'] ?? 0, 2); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Your Contact Number</label>
                        <input type="text" class="form-control" name="buyer_contact" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Additional Notes (Optional)</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Any special requests or arrangements..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Purchase</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'footer.php'; ?>