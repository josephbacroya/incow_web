<?php
// unlist_cattle.php - Handle unlisting from market
include 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$cattle_id = intval($_POST['cattle_id'] ?? 0);
$listing_id = intval($_POST['listing_id'] ?? 0);

if ($cattle_id && $listing_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Verify ownership
        $stmt = $db->prepare("
            SELECT c.cattle_id 
            FROM cattle c
            LEFT JOIN tbl_market_listings ml ON c.listing_id = ml.listing_id
            WHERE c.cattle_id = ? AND c.farmer_id = ? AND ml.listing_id = ?
        ");
        $stmt->execute([$cattle_id, $current_user_id, $listing_id]);
        
        if ($stmt->fetch()) {
            // Update listing status to Cancelled
            $stmt = $db->prepare("
                UPDATE tbl_market_listings 
                SET status = 'Cancelled', updated_at = NOW() 
                WHERE listing_id = ?
            ");
            $stmt->execute([$listing_id]);
            
            // Update cattle table
            $stmt = $db->prepare("
                UPDATE cattle 
                SET market_listed = 0, 
                    market_listed_by = NULL,
                    listing_id = NULL,
                    market_status = 'Not Listed',
                    market_price = NULL,
                    last_listed_at = NULL
                WHERE cattle_id = ?
            ");
            $stmt->execute([$cattle_id]);
            
            $_SESSION['success'] = "Cattle removed from market successfully!";
        } else {
            $_SESSION['error'] = "Cattle not found or you don't have permission.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Redirect back
$referer = $_SERVER['HTTP_REFERER'] ?? 'profile.php';
header("Location: $referer");
exit;