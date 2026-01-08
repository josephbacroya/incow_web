<?php
// registration.php - Updated with aligned design
if (session_status() == PHP_SESSION_NONE) { 
    session_start(); 
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: market.php");
    exit;
}

include 'header.php'; // Use the new header with navigation
include 'config/database.php';
$message = "";
$error = "";
$form_data = $_POST ?? [];

// Philippine Mobile Number Prefixes
$ph_mobile_prefixes = ['+639', '639', '09', '9'];
$ph_landline_area_codes = [
    '02', // Metro Manila
    '032', '033', '034', '035', '036', // Visayas
    '042', '043', '044', '045', '046', '047', '048', '049', // Southern Luzon
    '074', '075', // Cordillera
    '082', '083', '084', '085', '086', '087', '088', // Mindanao
    '089', // Others
];

// Philippine ID Types
$valid_id_types = [
    'passport' => 'Passport',
    'philhealth' => 'PhilHealth ID',
    'sss' => 'SSS/UMID',
    'gsis' => 'GSIS ID',
    'driver' => 'Driver\'s License',
    'prc' => 'PRC ID',
    'voter' => 'Voter\'s ID',
    'postal' => 'Postal ID',
    'tin' => 'TIN ID',
    'senior' => 'Senior Citizen ID',
    'student' => 'Student ID',
    'company' => 'Company ID (Government)',
    'ofw' => 'OFW ID'
];

// --- PHP REGISTRATION LOGIC START ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get Form Data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $user_role = trim($_POST['user_role'] ?? '');
    $address_street = trim($_POST['address_street'] ?? '');
    $address_barangay = trim($_POST['address_barangay'] ?? '');
    $address_city = trim($_POST['address_city'] ?? '');
    $address_province = trim($_POST['address_province'] ?? '');
    $address_postal_code = trim($_POST['address_postal_code'] ?? '');
    $reference_id = trim($_POST['reference_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $id_type = trim($_POST['id_type'] ?? '');
    $id_number = trim($_POST['id_number'] ?? '');
    $agree_privacy = isset($_POST['agree_privacy']);
    $agree_id_verification = isset($_POST['agree_id_verification']);

    // 2. Enhanced Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($contact_number) ||
        empty($user_role) || empty($address_street) || empty($address_barangay) ||
        empty($address_city) || empty($address_province) || empty($address_postal_code) ||
        empty($password) || empty($password_confirm) || empty($id_type) || empty($id_number)) {
        $error = "All fields marked with * are required.";
    } elseif ($password != $password_confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!in_array($user_role, ['Buyer', 'Seller', 'Agri-Staff'])) {
        $error = "Invalid user role selected.";
    } elseif (!$agree_privacy) {
        $error = "You must agree to the terms and privacy policy.";
    } elseif (!$agree_id_verification) {
        $error = "You must consent to ID verification.";
    } elseif (!array_key_exists($id_type, $valid_id_types)) {
        $error = "Invalid ID type selected.";
    } else {
        // Enhanced Email Validation (Philippine-focused)
        $email_domain = substr(strrchr($email, "@"), 1);
        $philippine_email_indicators = [
            '.ph',
            '.edu.ph',
            '.gov.ph',
            'phmail',
            'phil',
            'pilipinas'
        ];
        
        $is_likely_ph_email = false;
        foreach ($philippine_email_indicators as $indicator) {
            if (stripos($email_domain, $indicator) !== false) {
                $is_likely_ph_email = true;
                break;
            }
        }
        
        // Check for common Philippine email providers
        $ph_providers = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
        if (!in_array(strtolower($email_domain), $ph_providers) && !$is_likely_ph_email) {
            $error = "Please use a valid Philippine email address or common international provider.";
        }
        
        // Philippine Phone Number Validation
        if (empty($error)) {
            $clean_number = preg_replace('/[^0-9+]/', '', $contact_number);
            
            $is_valid_ph_number = false;
            
            // Check if it's a mobile number
            foreach ($ph_mobile_prefixes as $prefix) {
                if (strpos($clean_number, $prefix) === 0) {
                    $is_valid_ph_number = true;
                    
                    // Check length for mobile numbers (should be 11 digits for 09 format, 12 for +639/639)
                    $digit_count = strlen(preg_replace('/[^0-9]/', '', $clean_number));
                    if (($prefix === '09' || $prefix === '9') && $digit_count !== 11) {
                        $error = "Invalid Philippine mobile number. Format: 09XX XXX XXXX (11 digits)";
                        $is_valid_ph_number = false;
                    } elseif (($prefix === '+639' || $prefix === '639') && $digit_count !== 12) {
                        $error = "Invalid Philippine mobile number. Format: +639XX XXX XXXX (12 digits)";
                        $is_valid_ph_number = false;
                    }
                    break;
                }
            }
            
            // Check if it's a landline
            if (!$is_valid_ph_number) {
                foreach ($ph_landline_area_codes as $area_code) {
                    if (strpos($clean_number, $area_code) === 0) {
                        $is_valid_ph_number = true;
                        // Landline validation - typically 7-8 digits after area code
                        $digit_count = strlen(preg_replace('/[^0-9]/', '', $clean_number));
                        if ($digit_count < 10 || $digit_count > 11) {
                            $error = "Invalid Philippine landline number.";
                            $is_valid_ph_number = false;
                        }
                        break;
                    }
                }
            }
            
            if (!$is_valid_ph_number) {
                $error = "Invalid Philippine phone number. Please use a valid Philippine mobile (09XXX-XXXXXX or +639XXXXXXXXX) or landline number.";
            }
        }
        
        // ID Number Format Validation
        if (empty($error)) {
            switch($id_type) {
                case 'passport':
                    if (!preg_match('/^[A-Z0-9]{7,8}$/', $id_number)) {
                        $error = "Invalid passport number format.";
                    }
                    break;
                case 'philhealth':
                    if (!preg_match('/^\d{12}$/', $id_number)) {
                        $error = "PhilHealth ID must be exactly 12 digits.";
                    }
                    break;
                case 'sss':
                    if (!preg_match('/^\d{10}$/', $id_number)) {
                        $error = "SSS/UMID must be exactly 10 digits.";
                    }
                    break;
                case 'gsis':
                    if (!preg_match('/^\d{13}$/', $id_number)) {
                        $error = "GSIS ID must be exactly 13 digits.";
                    }
                    break;
                case 'driver':
                    if (!preg_match('/^[A-Z0-9]{13}$/', $id_number)) {
                        $error = "Driver's License must be 13 alphanumeric characters.";
                    }
                    break;
                case 'prc':
                    if (!preg_match('/^[0-9]{6,}-[0-9]{2,}$/', $id_number)) {
                        $error = "Invalid PRC ID format. Format: XXXXXX-XX";
                    }
                    break;
                case 'voter':
                    if (!preg_match('/^\d{12}$/', $id_number)) {
                        $error = "Voter's ID must be exactly 12 digits.";
                    }
                    break;
                case 'tin':
                    if (!preg_match('/^\d{9,12}$/', $id_number)) {
                        $error = "TIN must be 9-12 digits.";
                    }
                    break;
                default:
                    if (strlen($id_number) < 6 || strlen($id_number) > 20) {
                        $error = "Invalid ID number length.";
                    }
            }
        }
    }
    
    // 3. Database Operations (if no errors)
    if (empty($error)) {
        $database = new Database();
        $db = $database->getConnection();
        if ($db) {
            try {
                // Check if email already exists
                $stmt = $db->prepare("SELECT user_id FROM tbl_users WHERE email = :email");
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    $error = "An account with this email address already exists.";
                } else {
                    // Check if ID number already registered
                    $stmt = $db->prepare("SELECT user_id FROM tbl_user_ids WHERE id_number = :id_number AND id_type = :id_type");
                    $stmt->bindParam(':id_number', $id_number);
                    $stmt->bindParam(':id_type', $id_type);
                    $stmt->execute();
                    if ($stmt->rowCount() > 0) {
                        $error = "This ID number is already registered in our system.";
                    } else {
                        // Hash Password and Insert User
                        $password_hash = password_hash($password, PASSWORD_BCRYPT);
                        
                        // Start transaction
                        $db->beginTransaction();
                        
                        try {
                            // Insert into tbl_users
                            $query = "INSERT INTO tbl_users (first_name, last_name, middle_name, email, contact_number, user_role, address_street, address_barangay, address_city, address_province, address_postal_code, reference_id, password_hash, id_verified) VALUES (:first_name, :last_name, :middle_name, :email, :contact_number, :user_role, :address_street, :address_barangay, :address_city, :address_province, :address_postal_code, :reference_id, :password_hash, 0)";
                            $stmt = $db->prepare($query);
                            
                            $stmt->bindParam(':first_name', $first_name);
                            $stmt->bindParam(':last_name', $last_name);
                            $stmt->bindParam(':middle_name', $middle_name, empty($middle_name) ? PDO::PARAM_NULL : PDO::PARAM_STR); 
                            $stmt->bindParam(':email', $email);
                            $stmt->bindParam(':contact_number', $contact_number);
                            $stmt->bindParam(':user_role', $user_role);
                            $stmt->bindParam(':address_street', $address_street);
                            $stmt->bindParam(':address_barangay', $address_barangay);
                            $stmt->bindParam(':address_city', $address_city);
                            $stmt->bindParam(':address_province', $address_province);
                            $stmt->bindParam(':address_postal_code', $address_postal_code);
                            $stmt->bindParam(':reference_id', $reference_id, empty($reference_id) ? PDO::PARAM_NULL : PDO::PARAM_STR); 
                            $stmt->bindParam(':password_hash', $password_hash);
                            
                            if ($stmt->execute()) {
                                $user_id = $db->lastInsertId();
                                
                                // Insert ID verification data
                                $id_query = "INSERT INTO tbl_user_ids (user_id, id_type, id_number, verification_status, submitted_at) VALUES (:user_id, :id_type, :id_number, 'pending', NOW())";
                                $id_stmt = $db->prepare($id_query);
                                $id_stmt->bindParam(':user_id', $user_id);
                                $id_stmt->bindParam(':id_type', $id_type);
                                $id_stmt->bindParam(':id_number', $id_number);
                                
                                if ($id_stmt->execute()) {
                                    $db->commit();
                                    $message = "Registration submitted successfully! Your account is pending ID verification. You will receive an email once verified.";
                                    $form_data = []; // Clear form on success
                                } else {
                                    $db->rollBack();
                                    $error = "Unable to save ID information.";
                                }
                            } else {
                                $db->rollBack();
                                $error = "Unable to register. Please try again.";
                            }
                        } catch (Exception $e) {
                            $db->rollBack();
                            throw $e;
                        }
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Failed to connect to the database.";
        }
    }
}
// --- PHP REGISTRATION LOGIC END ---

function old_val($field) {
    global $form_data;
    return htmlspecialchars($form_data[$field] ?? '');
}
?>

<div class="container-wide py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-lg border-0 registration-card">
                <!-- Card Header -->
                <div class="card-header card-header-maroon p-4 text-center">
                    <h1 class="text-maroon fw-bold mb-1">Official User Registration</h1>
                    <p class="text-muted mb-0"><i class="fas fa-shield-alt me-2"></i>Philippine ID Verification Required</p>
                </div>
                
                <!-- Card Body -->
                <div class="card-body p-4 p-md-5">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!$message): // Hide form on success ?>
                    <form action="registration.php" method="POST" novalidate id="registrationForm">
                        
                        <!-- Personal Information Section -->
                        <fieldset class="form-section">
                            <legend class="fw-semibold text-maroon"><i class="fas fa-user-circle me-2"></i> Personal Information</legend>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="first_name" class="form-label">First Name <span class="required-star">*</span></label>
                                    <input type="text" name="first_name" id="first_name" class="form-control" value="<?php echo old_val('first_name'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="last_name" class="form-label">Last Name <span class="required-star">*</span></label>
                                    <input type="text" name="last_name" id="last_name" class="form-control" value="<?php echo old_val('last_name'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="middle_name" class="form-label">Middle Name (Optional)</label>
                                    <input type="text" name="middle_name" id="middle_name" class="form-control" value="<?php echo old_val('middle_name'); ?>">
                                </div>
                            </div>
                        </fieldset>
                        
                        <!-- Account & Contact Section -->
                        <fieldset class="form-section">
                            <legend class="fw-semibold text-maroon"><i class="fas fa-at me-2"></i> Account & Contact</legend>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" name="email" id="email" class="form-control" value="<?php echo old_val('email'); ?>" required>
                                    </div>
                                    <small class="form-text text-muted">Use Philippine email (.ph) or common providers (Gmail, Yahoo)</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="contact_number" class="form-label">Contact Number <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                        <input type="tel" name="contact_number" id="contact_number" class="form-control" value="<?php echo old_val('contact_number'); ?>" required placeholder="09XX XXX XXXX or +639XX XXX XXXX">
                                    </div>
                                    <small class="form-text text-muted">Philippine mobile (09XXX-XXXXXX) or landline</small>
                                </div>
                            </div>
                        </fieldset>
                        
                        <!-- Philippine ID Verification Section -->
                        <fieldset class="form-section border-primary">
                            <legend class="fw-semibold text-primary"><i class="fas fa-id-card me-2"></i> Philippine ID Verification <small class="text-danger">(Required)</small></legend>
                            <div class="alert alert-info mb-4">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>ID Verification Required:</strong> To ensure secure transactions, all users must provide a valid Philippine government-issued ID. Your account will be pending until verification is complete.
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="id_type" class="form-label">ID Type <span class="required-star">*</span></label>
                                    <select name="id_type" id="id_type" class="form-select" required>
                                        <option value="" disabled <?php echo old_val('id_type') == '' ? 'selected' : ''; ?>>-- Select ID Type --</option>
                                        <?php foreach($valid_id_types as $key => $label): ?>
                                            <option value="<?php echo $key; ?>" <?php echo old_val('id_type') == $key ? 'selected' : ''; ?>>
                                                <?php echo $label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="id_number" class="form-label">ID Number <span class="required-star">*</span></label>
                                    <input type="text" name="id_number" id="id_number" class="form-control" value="<?php echo old_val('id_number'); ?>" required>
                                    <div id="id_hint" class="id-hint"></div>
                                </div>
                            </div>
                        </fieldset>
                        
                        <!-- Official Details Section -->
                        <fieldset class="form-section">
                            <legend class="fw-semibold text-maroon"><i class="fas fa-briefcase me-2"></i> Official Details</legend>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="user_role" class="form-label">Registering As... <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                                        <select name="user_role" id="user_role" class="form-select" required>
                                            <option value="" disabled <?php echo old_val('user_role') == '' ? 'selected' : ''; ?>>-- Select your role --</option>
                                            <option value="Seller" <?php echo old_val('user_role') == 'Seller' ? 'selected' : ''; ?>>Cattle Seller / Farmer</option>
                                            <option value="Buyer" <?php echo old_val('user_role') == 'Buyer' ? 'selected' : ''; ?>>Cattle Buyer / Trader</option>
                            
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="reference_id" class="form-label">Official Reference ID (Optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-passport"></i></span>
                                        <input type="text" name="reference_id" id="reference_id" class="form-control" value="<?php echo old_val('reference_id'); ?>" placeholder="E.g., Farmer ID, Gov't ID">
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                        
                        <!-- Philippine Address Section -->
                        <fieldset class="form-section">
                            <legend class="fw-semibold text-maroon"><i class="fas fa-map-marker-alt me-2"></i> Philippine Address</legend>
                            <div class="mb-3">
                                <label for="address_street" class="form-label">Street Address / House No. <span class="required-star">*</span></label>
                                <input type="text" name="address_street" id="address_street" class="form-control" value="<?php echo old_val('address_street'); ?>" required>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="address_barangay" class="form-label">Barangay <span class="required-star">*</span></label>
                                    <input type="text" name="address_barangay" id="address_barangay" class="form-control" value="<?php echo old_val('address_barangay'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="address_city" class="form-label">City/Municipality <span class="required-star">*</span></label>
                                    <input type="text" name="address_city" id="address_city" class="form-control" value="<?php echo old_val('address_city'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="address_province" class="form-label">Province <span class="required-star">*</span></label>
                                    <input type="text" name="address_province" id="address_province" class="form-control" value="<?php echo old_val('address_province'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="address_postal_code" class="form-label">Postal Code <span class="required-star">*</span></label>
                                    <input type="text" name="address_postal_code" id="address_postal_code" class="form-control" value="<?php echo old_val('address_postal_code'); ?>" required pattern="[0-9]{4}">
                                    <small class="form-text text-muted">4-digit Philippine postal code</small>
                                </div>
                            </div>
                        </fieldset>

                        <!-- Password Section -->
                        <fieldset class="form-section">
                            <legend class="fw-semibold text-maroon"><i class="fas fa-lock me-2"></i> Set Your Password</legend>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" class="form-control" required minlength="8">
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="progress mt-1">
                                        <div id="password-strength-bar" class="progress-bar bg-danger" role="progressbar" style="width: 0;"></div>
                                    </div>
                                    <small id="password-feedback" class="form-text text-muted">Minimum 8 characters with letters and numbers</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirm" class="form-label">Confirm Password <span class="required-star">*</span></label>
                                    <input type="password" name="password_confirm" id="password_confirm" class="form-control" required>
                                    <small id="confirm-feedback" class="form-text text-muted"></small>
                                </div>
                            </div>
                        </fieldset>
                        
                        <!-- Agreement Checkboxes -->
                        <div class="form-check my-3">
                            <input class="form-check-input me-2" type="checkbox" name="agree_privacy" id="agree_privacy" value="1" <?php echo isset($form_data['agree_privacy']) ? 'checked' : ''; ?> required>
                            <label class="form-check-label" for="agree_privacy">
                                I certify that all information is true and correct. I agree to the <a href="terms.php" class="text-maroon fw-semibold">Terms of Service</a> and <a href="privacy.php" class="text-maroon fw-semibold">Data Privacy Policy</a>. <span class="required-star">*</span>
                            </label>
                        </div>
                        
                        <div class="form-check my-3">
                            <input class="form-check-input me-2" type="checkbox" name="agree_id_verification" id="agree_id_verification" value="1" <?php echo isset($form_data['agree_id_verification']) ? 'checked' : ''; ?> required>
                            <label class="form-check-label" for="agree_id_verification">
                                I consent to ID verification for account security and compliance with Philippine regulations. <span class="required-star">*</span>
                            </label>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-maroon btn-lg shadow-sm w-100" id="registerButton">
                            <i class="fas fa-user-plus me-2"></i> Submit Registration for Verification
                        </button>
                    </form>
                    <?php endif; ?>

                    <!-- Important Notes -->
                    <div class="alert alert-warning mt-4">
                        <h6 class="mb-2"><i class="fas fa-exclamation-triangle me-2"></i>Important Notes:</h6>
                        <ul class="mb-0 small">
                            <li>Registration requires valid Philippine government-issued ID</li>
                            <li>Your account will be <strong>pending verification</strong> for 24-48 hours</li>
                            <li>Use valid Philippine contact information</li>
                            <li>All information will be kept confidential per Data Privacy Act</li>
                        </ul>
                    </div>
                    
                    <!-- Login Link -->
                    <p class="text-center mt-4 mb-0">
                        Already have an account? <a href="login.php" class="text-maroon fw-semibold">Log in here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets\js\registration.js"></script>
<script>
// Enhanced registration form functionality
document.addEventListener('DOMContentLoaded', function() {
    // Password toggle functionality
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            const icon = togglePasswordBtn.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
            
            // Update aria-label
            togglePasswordBtn.setAttribute('aria-label', 
                type === 'password' ? 'Show password' : 'Hide password');
        });
    }
    
    // ID Type Hint
    const idTypeSelect = document.getElementById('id_type');
    const idNumberInput = document.getElementById('id_number');
    const idHint = document.getElementById('id_hint');
    
    const idFormatHints = {
        'passport': 'Format: 7-8 uppercase letters/numbers (e.g., AB123456)',
        'philhealth': 'Format: 12 digits (e.g., 123456789012)',
        'sss': 'Format: 10 digits (e.g., 1234567890)',
        'gsis': 'Format: 13 digits (e.g., 1234567890123)',
        'driver': 'Format: 13 characters (e.g., N01-23-456789)',
        'prc': 'Format: XXXXXX-XX (e.g., 123456-78)',
        'voter': 'Format: 12 digits',
        'tin': 'Format: 9-12 digits',
        'postal': 'Format: 2 letters + 7 digits (e.g., PP1234567)',
        'senior': 'Format: Varies by LGU',
        'student': 'Format: School ID format',
        'company': 'Format: Company-issued ID',
        'ofw': 'Format: OWWA/POEA ID number'
    };
    
    idTypeSelect.addEventListener('change', function() {
        const selectedType = this.value;
        idHint.textContent = idFormatHints[selectedType] || 'Enter your ID number';
        
        // Set placeholder based on ID type
        switch(selectedType) {
            case 'passport':
                idNumberInput.placeholder = 'e.g., AB123456';
                break;
            case 'philhealth':
                idNumberInput.placeholder = '12 digits';
                break;
            case 'sss':
                idNumberInput.placeholder = '10 digits';
                break;
            default:
                idNumberInput.placeholder = 'Enter ID number';
        }
    });
    
    // Trigger on page load if value exists
    if (idTypeSelect.value) {
        idTypeSelect.dispatchEvent(new Event('change'));
    }
    
    // Phone number formatting
    const contactInput = document.getElementById('contact_number');
    contactInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        if (value.startsWith('63')) {
            value = '+63' + value.substring(2);
        } else if (value.startsWith('0')) {
            value = '0' + value.substring(1);
        }
        
        // Format as user types
        if (value.length > 3) {
            if (value.startsWith('+63')) {
                e.target.value = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + value.substring(7, 10) + ' ' + value.substring(10, 13);
            } else if (value.startsWith('0')) {
                e.target.value = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + value.substring(7, 11);
            }
        }
    });
    
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthFeedback = document.getElementById('password-feedback');
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        const colors = ['bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success', 'bg-success'];
        const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
        
        strengthBar.className = 'progress-bar ' + colors[strength];
        strengthBar.style.width = (strength * 20) + '%';
        
        if (password.length > 0) {
            strengthFeedback.textContent = texts[strength] + ' • Minimum 8 characters with letters and numbers';
        }
    });
    
    // Form validation and submission
    const registrationForm = document.getElementById('registrationForm');
    const registerButton = document.getElementById('registerButton');
    
    if (registrationForm) {
        registrationForm.addEventListener('submit', function(e) {
            // Basic validation
            const requiredFields = registrationForm.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            // Password match validation
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('password_confirm').value;
            
            if (password !== confirmPassword) {
                document.getElementById('password_confirm').classList.add('is-invalid');
                document.getElementById('confirm-feedback').textContent = 'Passwords do not match';
                document.getElementById('confirm-feedback').style.color = '#dc3545';
                isValid = false;
            } else {
                document.getElementById('password_confirm').classList.remove('is-invalid');
                document.getElementById('confirm-feedback').textContent = 'Passwords match';
                document.getElementById('confirm-feedback').style.color = '#198754';
            }
            
            // Postal code validation
            const postalCode = document.getElementById('address_postal_code').value;
            if (postalCode && !/^\d{4}$/.test(postalCode)) {
                document.getElementById('address_postal_code').classList.add('is-invalid');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                // Focus on first invalid field
                const firstInvalid = registrationForm.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            } else {
                // Show loading state
                const originalText = registerButton.innerHTML;
                registerButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
                registerButton.disabled = true;
                
                // Re-enable after 10 seconds if something goes wrong
                setTimeout(() => {
                    registerButton.innerHTML = originalText;
                    registerButton.disabled = false;
                }, 10000);
            }
        });
    }
    
    // Real-time validation
    const validateField = (field) => {
        if (field.hasAttribute('required') && !field.value.trim()) {
            field.classList.add('is-invalid');
            return false;
        }
        
        // Specific validations
        if (field.id === 'email' && field.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(field.value)) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        if (field.id === 'address_postal_code' && field.value) {
            if (!/^\d{4}$/.test(field.value)) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
        return true;
    };
    
    // Add validation on blur
    const formInputs = registrationForm.querySelectorAll('input, select, textarea');
    formInputs.forEach(input => {
        input.addEventListener('blur', () => validateField(input));
        input.addEventListener('input', () => {
            input.classList.remove('is-invalid', 'is-valid');
        });
    });
});
</script>
<?php include 'footer.php'; ?>