<?php
// Include database connection
require_once 'config/db.php';

// Define variables and set to empty values
$name = $email = $password = $confirm_password = $barangay_name = $address = $city = $province = $phone = $contact_person = "";
$name_err = $email_err = $password_err = $confirm_password_err = $barangay_name_err = $address_err = $city_err = $province_err = $phone_err = $contact_person_err = "";
$success_message = "";

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validate name (letters and single spaces, title case)
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter BHW name.";
    } else {
        $name = normalize_input($_POST["name"], true);
        if (!preg_match('/^(?:[A-Z][a-z]*)(?: [A-Z][a-z]*)*$/', $name)) {
            $name_err = "Each word must start with a capital letter, only single spacing allowed.";
        }
    }

    // Validate barangay name (letters and single spaces, title case)
    if (empty(trim($_POST["barangay_name"]))) {
        $barangay_name_err = "Please enter barangay name.";
    } else {
        $barangay_name = normalize_input($_POST["barangay_name"], true);
        if (!preg_match('/^(?:[A-Z][a-z]*)(?: [A-Z][a-z]*)*$/', $barangay_name)) {
            $barangay_name_err = "Each word must start with a capital letter, only single spacing allowed.";
        }
    }

    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter email.";
    } else {
        $email = normalize_input($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email_err = "Please enter a valid email address.";
        } else {
            // Check if email already exists
            $check_email = getRow("SELECT id FROM barangay_users WHERE email = ?", [$email]);
            if ($check_email) {
                $email_err = "This email is already registered.";
            }
        }
    }

    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";
    } elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+\-=[\]{};':\"\\|,.<>\/?]).{8,}$/", $_POST["password"])) {
        $password_err = "Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validate confirm password (server-side)
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Passwords do not match.";
        }
    }

    // Validate address
    if (empty(trim($_POST["address"]))) {
        $address_err = "Please enter address.";
    } else {
        $address = trim($_POST["address"]);
    }

    // Validate city
    if (empty(trim($_POST["city"]))) {
        $city_err = "Please enter city.";
    } else {
        $city = trim($_POST["city"]);
    }

    // Validate province
    if (empty(trim($_POST["province"]))) {
        $province_err = "Please enter province.";
    } else {
        $province = trim($_POST["province"]);
    }

    // Validate phone
    if (empty(trim($_POST["phone"]))) {
        $phone_err = "Please enter phone number.";
    } else {
        $phone = trim($_POST["phone"]);
        if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
            $phone_err = "Please enter a valid phone number.";
        }
    }

    // Validate contact person (required according to database)
    if (empty(trim($_POST["contact_person"]))) {
        $contact_person_err = "Please enter contact person.";
    } else {
        $contact_person = trim($_POST["contact_person"]);
    }

    // Check input errors before inserting in database
    if (empty($name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err) && 
        empty($barangay_name_err) && empty($address_err) && empty($city_err) && empty($province_err) && empty($phone_err) && empty($contact_person_err)) {
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert into database (username set to NULL or email if required)
        $sql = "INSERT INTO barangay_users (username, name, barangay_name, email, password, address, city, province, phone, `contact_person`, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        // Use email as username if column doesn't allow NULL, otherwise use NULL
        $username_value = $email; // Using email as username fallback
        
        if (executeQuery($sql, [$username_value, $name, $barangay_name, $email, $hashed_password, $address, $city, $province, $phone, $contact_person])) {
            $success_message = "BHW registration successful! You can now login with your credentials.";
            // Clear form data
            $name = $email = $barangay_name = $address = $city = $province = $phone = $contact_person = "";
        } else {
            $email_err = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BHW Registration - Blood Bank Portal</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Font Awesome (optional, used elsewhere) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .container-narrow {
            max-width: 820px;
            margin: 60px auto;
        }
        .register-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .register-logo {
            font-size: 48px;
            color: #dc3545;
            margin-bottom: 16px;
        }
        .register-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.12);
        }
        .form-section-title {
            font-weight: 600;
            color: #495057;
        }
        .input-group > .btn {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        .btn-register {
            padding: 12px;
            font-weight: 600;
        }
        .invalid-feedback { display: block; }
    </style>
</head>
<body>
    <div class="container container-narrow">
        <div class="register-header">
            <div class="register-logo">
                <i class="bi bi-droplet-fill"></i>
            </div>
            <h2>Blood Bank Portal</h2>
            <p class="text-muted">Create your BHW account</p>
        </div>
        <div class="card register-card">
            <div class="card-body p-4 p-md-5">
                <div class="mb-4">
                    <h4 class="form-section-title mb-1"><i class="bi bi-person-badge me-2"></i>BHW Information</h4>
                    <small class="text-muted">Please provide accurate barangay details.</small>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" autocomplete="off">
                        <div class="mb-3">
                            <label for="name" class="form-label">BHW Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" 
                                   id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" data-titlecase="1" required>
                            <div class="invalid-feedback" id="name-feedback"><?php echo $name_err; ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="text" name="email" id="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>" placeholder="Enter your email address" autocomplete="username">
                            </div>
                            <div class="invalid-feedback" id="email-feedback"><?php echo $email_err; ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" placeholder="Enter your password">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="invalid-feedback" id="password-feedback"><?php echo $password_err; ?></div>
                            <small class="text-muted">Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.</small>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" placeholder="Confirm your password">
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="invalid-feedback" id="confirm_password-feedback"><?php echo $confirm_password_err; ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address <span class="text-danger">*</span></label>
                            <textarea class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>" 
                                      id="address" name="address" rows="2" data-titlecase="1" required><?php echo htmlspecialchars($address); ?></textarea>
                            <div class="invalid-feedback"><?php echo $address_err; ?></div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                                <select class="form-select <?php echo (!empty($city_err)) ? 'is-invalid' : ''; ?>" 
                                       id="city" name="city" required>
                                    <option value="">Select City</option>
                                </select>
                                <div class="invalid-feedback"><?php echo $city_err; ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="province" class="form-label">Province <span class="text-danger">*</span></label>
                                <select class="form-select <?php echo (!empty($province_err)) ? 'is-invalid' : ''; ?>" 
                                       id="province" name="province" required disabled>
                                    <option value="">Select City First</option>
                                </select>
                                <div class="invalid-feedback"><?php echo $province_err; ?></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="barangay_name" class="form-label">Barangay Name <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo (!empty($barangay_name_err)) ? 'is-invalid' : ''; ?>" 
                                   id="barangay_name" name="barangay_name" required disabled>
                                <option value="">Select City First</option>
                            </select>
                            <div class="invalid-feedback" id="barangay_name-feedback"><?php echo $barangay_name_err; ?></div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" 
                                       id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" required>
                                <div class="invalid-feedback"><?php echo $phone_err; ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_person" class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php echo (!empty($contact_person_err)) ? 'is-invalid' : ''; ?>" 
                                       id="contact_person" name="contact_person" value="<?php echo htmlspecialchars($contact_person); ?>" data-titlecase="1" required>
                                <div class="invalid-feedback"><?php echo $contact_person_err; ?></div>
                            </div>
                        </div>

                        <div class="d-grid mb-2">
                            <button type="submit" class="btn btn-danger btn-register"><i class="bi bi-person-plus me-2"></i>Register as BHW</button>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <p class="mb-2">Already have an account? <a href="barangay-login.php" class="text-decoration-none">Login here</a></p>
                        <a href="barangay-portal.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Home</a>
                    </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Title-case and single-spacing formatter for clean inputs
    // Usage: add data-titlecase="1" on any input/textarea to enforce formatting
    const formatToTitleCase = (str) => {
        if (!str) return '';
        // Collapse multiple spaces to single space and trim
        let s = str.replace(/\s+/g, ' ').trim();
        // Title case words consisting of letters; preserve single spaces
        return s.split(' ').map(w => {
            if (!w) return ''; // Handle empty strings from split
            const m = w.match(/^([A-Za-z])(.*)$/);
            if (!m) return w;
            return m[1].toUpperCase() + m[2].toLowerCase();
        }).filter(w => w.length > 0).join(' '); // Filter empty and join with single space
    };

    const attachTitlecase = (el) => {
        if (!el || el.dataset.titlecaseBound === '1') return;
        
        let lastValue = el.value;
        
        el.addEventListener('input', function(e) {
            const cursorPos = this.selectionStart;
            let value = this.value;
            
            // Prevent multiple consecutive spaces
            value = value.replace(/\s{2,}/g, ' ');
            
            // Apply title case formatting while typing
            // Format each word as user types (when space is pressed or word completes)
            const words = value.split(' ');
            const formattedWords = words.map((word, index) => {
                if (!word) return '';
                // Only format if word has at least one letter
                const match = word.match(/^([A-Za-z])(.*)$/);
                if (match) {
                    return match[1].toUpperCase() + match[2].toLowerCase();
                }
                return word;
            });
            
            value = formattedWords.join(' ');
            
            // Update value if changed
            if (value !== this.value) {
                this.value = value;
                // Try to maintain cursor position as much as possible
                const newPos = Math.min(cursorPos, value.length);
                this.setSelectionRange(newPos, newPos);
            }
            
            lastValue = value;
        });
        
        // Apply final formatting on blur to ensure consistency
        el.addEventListener('blur', function() {
            if (this.value.trim()) {
                const cursorPos = this.value.length;
                this.value = formatToTitleCase(this.value);
                // Move cursor to end after formatting
                this.setSelectionRange(cursorPos, cursorPos);
            }
        });
        
        el.dataset.titlecaseBound = '1';
        // Initial normalize if prefilled
        if (el.value) el.value = formatToTitleCase(el.value);
    };

    // Bind to any fields explicitly marked
    document.querySelectorAll('input[data-titlecase="1"], textarea[data-titlecase="1"]').forEach(attachTitlecase);

    // Email validation (any valid domain)
    document.getElementById('email').addEventListener('input', function() {
        const email = this.value.trim();
        const feedback = document.getElementById('email-feedback');
        // Simple email pattern for client-side hints; server uses filter_var
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!emailPattern.test(email)) {
            feedback.textContent = 'Please enter a valid email address.';
            this.classList.add('is-invalid');
        } else {
            feedback.textContent = '';
            this.classList.remove('is-invalid');
        }
    });

    // Password validation
    document.getElementById('password').addEventListener('input', function() {
        const password = this.value;
        const feedback = document.getElementById('password-feedback');
        // Min 8 chars, at least one lowercase, one uppercase, one number, one symbol
        const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+\-=[\]{};':"\\|,.<>/?]).{8,}$/;
        if (!passwordPattern.test(password)) {
            feedback.textContent = 'Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.';
            this.classList.add('is-invalid');
        } else {
            feedback.textContent = '';
            this.classList.remove('is-invalid');
        }
        // Trigger confirm password validation when password changes
        if (document.getElementById('confirm_password').value) {
            validateConfirmPassword();
        }
    });

    // Confirm password validation (client-side)
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const confirmPasswordFeedback = document.getElementById('confirm_password-feedback');
    
    function validateConfirmPassword() {
        if (confirmPasswordInput.value !== passwordInput.value) {
            confirmPasswordFeedback.textContent = 'Passwords do not match.';
            confirmPasswordInput.classList.add('is-invalid');
        } else {
            confirmPasswordFeedback.textContent = '';
            confirmPasswordInput.classList.remove('is-invalid');
        }
    }
    
    confirmPasswordInput.addEventListener('input', validateConfirmPassword);
    passwordInput.addEventListener('input', validateConfirmPassword);

    // Show/hide password
    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const pwd = document.getElementById('password');
        if (!pwd) return;
        if (pwd.type === 'password') {
            pwd.type = 'text';
            this.innerHTML = '<i class="bi bi-eye-slash"></i>';
        } else {
            pwd.type = 'password';
            this.innerHTML = '<i class="bi bi-eye"></i>';
        }
    });
    
    document.getElementById('toggleConfirmPassword')?.addEventListener('click', function () {
        const pwd = document.getElementById('confirm_password');
        if (!pwd) return;
        if (pwd.type === 'password') {
            pwd.type = 'text';
            this.innerHTML = '<i class="bi bi-eye-slash"></i>';
        } else {
            pwd.type = 'password';
            this.innerHTML = '<i class="bi bi-eye"></i>';
        }
    });
    </script>
</body>
</html>
