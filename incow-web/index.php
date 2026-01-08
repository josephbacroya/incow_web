<?php
// index.php (Refactored - Landing Page)
include 'header.php';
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
    <!-- Add favicon -->
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body class="bg-light">
<div class="container py-5">

    <div class="hero-primary card text-center shadow-lg mb-5">
        <h1 class="text-maroon fw-bolder">Welcome to InCOWgnito</h1>
        <div class="d-flex gap-3 justify-content-center flex-wrap mt-4">
            <a href="registration.php" class="btn btn-maroon btn-lg"><i class="fas fa-user-plus me-2"></i> Create an Account</a>
            <a href="market.php" class="btn btn-outline-maroon btn-lg"><i class="fas fa-store me-2"></i> Browse the Market</a>
        </div>
    </div>

    <div class="hero-secondary text-center mb-4">
        <h2 class="text-maroon-dark">A New Standard in Livestock Management</h2>
        <p class="lead text-muted">Our platform provides security and transparency for every transaction.</p>
    </div>


    
    <div class="card text-center p-4 p-md-5 mb-5 call-to-action-card">
        <h2 class="text-maroon-dark">Get Started Today</h2>
        <p class="lead text-muted">Whether you are a buyer, seller, or part of the agricultural staff, our platform is built for you.</p>
        <a href="registration.php" class="btn btn-maroon btn-lg mx-auto mt-3">
            <i class="fas fa-plus-circle me-2"></i> Register Now
        </a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
include 'footer.php';
?>