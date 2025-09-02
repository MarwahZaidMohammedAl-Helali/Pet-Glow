<?php
require_once '../config/db.php';

// Check if already logged in
if (isOwnerLoggedIn()) {
    redirect("update_pet.php");
}

$success_message = '';
$error_message = '';
$token_valid = false;
$token = '';

// Validate token
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        // Check if token exists and is valid (not expired)
        $stmt = $conn->prepare("SELECT id, first_name FROM owners WHERE reset_token = :token AND reset_expires > NOW()");
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $owner = $stmt->fetch();
            $token_valid = true;
            $owner_name = $owner['first_name'];
            $owner_id = $owner['id'];
        } else {
            $error_message = "This password reset link has expired or is invalid. Please request a new one.";
        }
    } catch(PDOException $e) {
        $error_message = "System error. Please try again later.";
    }
} else {
    $error_message = "No reset token provided.";
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valid) {
    $new_password = cleanInput($_POST['new_password']);
    $confirm_password = cleanInput($_POST['confirm_password']);
    
    // Validate input
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "All fields are required";
    } else if ($new_password != $confirm_password) {
        $error_message = "Passwords do not match";
    } else if (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters";
    } else {
        try {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password, mark first_password as used if applicable, and clear token
            $stmt = $conn->prepare("UPDATE owners SET 
                                   password = :password, 
                                   first_password_used = 1,
                                   reset_token = NULL, 
                                   reset_expires = NULL 
                                   WHERE reset_token = :token");
            
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':token', $token);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $success_message = "Your password has been reset successfully! You can now log in with your new password.";
                $token_valid = false; // Prevent form from showing again
            } else {
                $error_message = "Error resetting password. Please try again.";
            }
        } catch(PDOException $e) {
            $error_message = "System error. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .password-requirements {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .password-requirements ul {
            margin: 10px 0 0 20px;
            padding: 0;
        }
        
        .password-requirements li {
            margin-bottom: 5px;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .strength-weak {
            background-color: #e74c3c;
            width: 30%;
        }
        
        .strength-medium {
            background-color: #f39c12;
            width: 60%;
        }
        
        .strength-strong {
            background-color: #2ecc71;
            width: 100%;
        }
        
        .reset-image {
            max-width: 150px;
            display: block;
            margin: 0 auto 20px;
        }
        
        .reset-container {
            text-align: center;
        }
        
        .reset-container p {
            margin-bottom: 15px;
        }
        
        .token-expired-image {
            max-width: 100px;
            display: block;
            margin: 0 auto 20px;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <div class="owner-container">
        <div class="owner-header">
            <h1>Pet Collar System</h1>
            <h2>Reset Your Password</h2>
        </div>
        
        <div class="login-form">
            <?php if (!empty($success_message)): ?>
                <div class="reset-container">
                    <img src="../assets/images/success.png" alt="Success" class="reset-image">
                    <h2>Password Reset Complete!</h2>
                    <div class="success-message"><?php echo $success_message; ?></div>
                    <p>Your password has been successfully reset.</p>
                    <p>You can now use your new password to access your account.</p>
                    <a href="login.php" class="btn-primary">Go to Login</a>
                </div>
            <?php elseif (!empty($error_message)): ?>
                <div class="reset-container">
                    <img src="../assets/images/expired.png" alt="Expired" class="token-expired-image">
                    <h2>Reset Link Expired</h2>
                    <div class="error-message"><?php echo $error_message; ?></div>
                    <p>For security reasons, password reset links expire after 24 hours.</p>
                    <a href="forgot_password.php" class="btn-primary">Request a New Link</a>
                </div>
            <?php elseif ($token_valid): ?>
                <h2>Create New Password</h2>
                <p>Hello <?php echo isset($owner_name) ? htmlspecialchars($owner_name) : ''; ?>, please create your new password below.</p>
                
                <div class="password-requirements">
                    <strong>Password Requirements:</strong>
                    <ul>
                        <li>At least 6 characters long</li>
                        <li>Include a mix of letters, numbers, and symbols for better security</li>
                    </ul>
                </div>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . '?token=' . $token); ?>" id="resetForm">
                    <div class="form-group">
                        <label for="new_password">New Password: <span class="required">*</span></label>
                        <input type="password" id="new_password" name="new_password" required>
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password: <span class="required">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Reset Password</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="owner-footer">
            <p>If you didn't request a password reset, please ignore this page.</p>
            <p><a href="login.php">Back to Login</a></p>
        </div>
    </div>
    
    <script>
        // Password strength indicator
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('new_password');
            const strengthIndicator = document.getElementById('passwordStrength');
            const confirmInput = document.getElementById('confirm_password');
            const resetForm = document.getElementById('resetForm');
            
            if (passwordInput && strengthIndicator) {
                passwordInput.addEventListener('input', function() {
                    const password = this.value;
                    let strength = 0;
                    
                    // Length check
                    if (password.length >= 6) {
                        strength += 1;
                    }
                    
                    // Contains letters
                    if (/[a-zA-Z]/.test(password)) {
                        strength += 1;
                    }
                    
                    // Contains numbers
                    if (/\d/.test(password)) {
                        strength += 1;
                    }
                    
                    // Contains special characters
                    if (/[^a-zA-Z0-9]/.test(password)) {
                        strength += 1;
                    }
                    
                    // Update strength indicator
                    strengthIndicator.className = 'password-strength';
                    if (password.length === 0) {
                        strengthIndicator.style.width = '0';
                    } else if (strength <= 2) {
                        strengthIndicator.classList.add('strength-weak');
                    } else if (strength === 3) {
                        strengthIndicator.classList.add('strength-medium');
                    } else {
                        strengthIndicator.classList.add('strength-strong');
                    }
                });
            }
            
            // Password match validation
            if (resetForm && confirmInput && passwordInput) {
                resetForm.addEventListener('submit', function(e) {
                    if (passwordInput.value !== confirmInput.value) {
                        e.preventDefault();
                        alert('Passwords do not match. Please try again.');
                    }
                });
            }
        });
    </script>
</body>
</html>