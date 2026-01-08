<?php
// header.php - Updated with logo and aligned design
if (session_status() == PHP_SESSION_NONE) {
    session_start(); // Start session only if one doesn't exist
}

// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InCOWgnito - Secure Cattle Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <!-- Include about.css only on about.php page -->
    <?php if ($current_page == 'about.php'): ?>
    <link rel="stylesheet" href="assets/css/about.css">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <!-- Logo in navigation -->
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="assets/images/logo.png" alt="InCOWgnito Logo" class="nav-logo">
            <span class="fw-bold text-maroon">InCOWgnito</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" href="index.php">
                        <i class="fas fa-home me-1"></i> Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'market.php' ? 'active' : ''; ?>" href="market.php">
                        <i class="fas fa-store me-1"></i> Market
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'about.php' ? 'active' : ''; ?>" href="about.php">
                        <i class="fas fa-info-circle me-1"></i> About
                    </a>
                </li>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Welcome message -->
                    <li class="nav-item">
                        <span class="nav-text">
                            <i class="fas fa-user me-1"></i>
                            <?php 
                                if (isset($_SESSION['first_name'])) {
                                    echo htmlspecialchars($_SESSION['first_name']);
                                } elseif (isset($_SESSION['username'])) {
                                    echo htmlspecialchars($_SESSION['username']);
                                } else {
                                    echo 'User';
                                }
                            ?>
                        </span>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
                            <i class="fas fa-user-circle me-1"></i> My Profile
                        </a>
                    </li>
                    
                    <li class="nav-item ms-2">
                        <a href="logout.php" class="btn btn-outline-maroon btn-sm">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-2">
                        <a href="login.php" class="btn btn-outline-maroon btn-sm">
                            <i class="fas fa-sign-in-alt me-1"></i> Login
                        </a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="registration.php" class="btn btn-maroon btn-sm">
                            <i class="fas fa-user-plus me-1"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container-wide">