<?php
// login.php - Aligned with design system and existing login.js
if (session_status() == PHP_SESSION_NONE) { 
    session_start(); 
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: market.php");
    exit;
}

include 'config/database.php';
$error = "";
$email_val = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $email_val = htmlspecialchars($email);

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        $database = new Database();
        $db = $database->getConnection();
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT user_id, first_name, password_hash FROM tbl_users WHERE email = :email");
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    header("Location: market.php");
                    exit;
                } else {
                    $error = "Invalid email or password.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Failed to connect to the database.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official User Login | InCOWgnito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body class="login-page">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-8 col-lg-5">
            <div class="card login-card shadow-lg">
                <!-- Card Header with Logo -->
                <div class="card-header text-center bg-white border-0">
                    <a href="index.php" class="d-inline-block mb-3">
                        <img src="assets/images/logo.png" alt="InCOWgnito Logo" class="login-logo">
                    </a>
                    <h1 class="text-maroon fw-bold mb-1">InCOWgnito System</h1>
                    <p class="text-muted mb-0">Official User Login</p>
                </div>
                
                <!-- Card Body with Form -->
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i> 
                            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST" id="loginForm" novalidate>
                        <!-- Email Field -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">
                                <i class="fas fa-envelope text-maroon me-1"></i> Email Address
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>
                                <input type="email" 
                                       name="email" 
                                       id="email" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($email_val); ?>" 
                                       placeholder="Enter your email address"
                                       required
                                       autocomplete="email"
                                       autofocus>
                            </div>
                            <div class="invalid-feedback" id="emailError">
                                Please enter a valid email address.
                            </div>
                        </div>
                        
                        <!-- Password Field -->
                        <div class="mb-4">
                            <label for="password" class="form-label fw-medium">
                                <i class="fas fa-lock text-maroon me-1"></i> Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-key"></i>
                                </span>
                                <input type="password" 
                                       name="password" 
                                       id="password" 
                                       class="form-control" 
                                       placeholder="Enter your password"
                                       required
                                       autocomplete="current-password">
                                <button class="btn btn-outline-secondary" 
                                        type="button" 
                                        id="togglePassword"
                                        aria-label="Show password">
                                    <i class="fas fa-eye-slash"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback" id="passwordError">
                                Please enter your password.
                            </div>
                            <div class="form-text text-muted small mt-1">
                                <a href="forgot_password.php" class="text-maroon text-decoration-none">
                                    <i class="fas fa-key me-1"></i> Forgot your password?
                                </a>
                            </div>
                        </div>
                        
                        <!-- Remember Me Checkbox -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe" name="remember">
                            <label class="form-check-label text-muted" for="rememberMe">
                                <i class="fas fa-check-circle me-1"></i> Remember me on this device
                            </label>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-maroon btn-lg shadow-sm w-100">
                            <i class="fas fa-sign-in-alt me-2"></i> Log In
                        </button>
                    </form>
                    
                    <!-- Divider -->
                    <div class="position-relative my-4">
                        <hr class="border-secondary opacity-25">
                        <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">
                            OR
                        </span>
                    </div>
                    
                    <!-- Registration Link -->
                    <div class="text-center">
                        <p class="mb-2 text-muted">
                            New to InCOWgnito?
                        </p>
                        <a href="registration.php" class="btn btn-outline-maroon btn-lg w-100 mb-3">
                            <i class="fas fa-user-plus me-2"></i> Create an Account
                        </a>
                        <p class="small text-muted mt-3">
                            <i class="fas fa-shield-alt me-1"></i>
                            Your data is secured with enterprise-grade encryption
                        </p>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="card-footer bg-transparent border-top text-center py-3">
                    <small class="text-muted">
                        <i class="fas fa-arrow-left me-1"></i>
                        <a href="index.php" class="text-decoration-none text-muted">Return to Homepage</a>
                        &nbsp; • &nbsp;
                        <a href="contact.php" class="text-decoration-none text-muted">Need Help?</a>
                        &nbsp; • &nbsp;
                        <a href="market.php" class="text-decoration-none text-muted">Browse Market</a>
                    </small>
                </div>
            </div>
            
            <!-- Trust Indicators -->
            <div class="trust-indicators text-center mt-4">
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <span class="badge bg-success-subtle text-success p-2">
                        <i class="fas fa-check-circle me-1"></i> Verified by DA
                    </span>
                    <span class="badge bg-info-subtle text-info p-2">
                        <i class="fas fa-lock me-1"></i> SSL Secured
                    </span>
                    <span class="badge bg-warning-subtle text-warning p-2">
                        <i class="fas fa-shield-alt me-1"></i> Privacy Protected
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/login.js"></script>
<script>
// Enhanced form validation
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    
    // Real-time email validation
    emailInput.addEventListener('blur', function() {
        validateEmail(this);
    });
    
    // Real-time password validation
    passwordInput.addEventListener('blur', function() {
        validatePassword(this);
    });
    
    // Form submission validation
    loginForm.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validate email
        if (!validateEmail(emailInput)) {
            isValid = false;
        }
        
        // Validate password
        if (!validatePassword(passwordInput)) {
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            // Focus on first invalid field
            const firstInvalid = loginForm.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.focus();
            }
        } else {
            // Add loading state
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Logging in...';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds if something goes wrong
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        }
    });
    
    // Validation functions
    function validateEmail(input) {
        const email = input.value.trim();
        const emailError = document.getElementById('emailError');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!email) {
            input.classList.add('is-invalid');
            emailError.textContent = 'Email address is required.';
            return false;
        } else if (!emailRegex.test(email)) {
            input.classList.add('is-invalid');
            emailError.textContent = 'Please enter a valid email address.';
            return false;
        } else {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
            return true;
        }
    }
    
    function validatePassword(input) {
        const password = input.value;
        const passwordError = document.getElementById('passwordError');
        
        if (!password) {
            input.classList.add('is-invalid');
            passwordError.textContent = 'Password is required.';
            return false;
        } else if (password.length < 6) {
            input.classList.add('is-invalid');
            passwordError.textContent = 'Password must be at least 6 characters.';
            return false;
        } else {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
            return true;
        }
    }
    
    // Auto-remove validation classes on input
    emailInput.addEventListener('input', function() {
        this.classList.remove('is-invalid', 'is-valid');
    });
    
    passwordInput.addEventListener('input', function() {
        this.classList.remove('is-invalid', 'is-valid');
    });
    
    // Auto-focus email field
    if (emailInput.value === '') {
        emailInput.focus();
    }
    
    // Add enter key submission
    loginForm.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && e.target.type !== 'submit') {
            // Don't submit on enter in inputs, let the form handle it
        }
    });
});
</script>
</body>
</html>