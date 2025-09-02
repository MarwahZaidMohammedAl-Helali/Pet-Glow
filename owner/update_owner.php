<?php
require_once '../config/db.php';

// Check if owner is logged in
if (!isOwnerLoggedIn()) {
    redirect("login.php");
}

$owner_id = $_SESSION['owner_id'];
$success_message = '';
$error_message = '';

// Fetch owner data
try {
    $stmt = $conn->prepare("SELECT * FROM owners WHERE id = :id");
    $stmt->bindParam(':id', $owner_id);
    $stmt->execute();
    
    if ($stmt->rowCount() != 1) {
        redirect("logout.php");
    }
    
    $owner = $stmt->fetch();
} catch(PDOException $e) {
    die("Error fetching owner data: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == 'update_profile') {
        // Update profile information
        $first_name = cleanInput($_POST['first_name']);
        $last_name = cleanInput($_POST['last_name']);
        $phone = cleanInput($_POST['phone']);
        $address = cleanInput($_POST['address']);
        
        // Validate input
        if (empty($first_name) || empty($last_name) || empty($phone)) {
            $error_message = "Please fill all required fields";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE owners SET 
                                       first_name = :first_name, 
                                       last_name = :last_name, 
                                       phone = :phone, 
                                       address = :address 
                                       WHERE id = :id");
                
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':id', $owner_id);
                
                $stmt->execute();
                
                // Update session name
                $_SESSION['owner_name'] = $first_name . ' ' . $last_name;
                
                $success_message = "Profile updated successfully";
                
                // Refresh owner data
                $stmt = $conn->prepare("SELECT * FROM owners WHERE id = :id");
                $stmt->bindParam(':id', $owner_id);
                $stmt->execute();
                $owner = $stmt->fetch();
                
            } catch(PDOException $e) {
                $error_message = "Error updating profile: " . $e->getMessage();
            }
        }
    } else if ($action == 'change_password') {
        // Change password
        $current_password = cleanInput($_POST['current_password']);
        $new_password = cleanInput($_POST['new_password']);
        $confirm_password = cleanInput($_POST['confirm_password']);
        
        // Validate input
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "All password fields are required";
        } else if ($new_password != $confirm_password) {
            $error_message = "New passwords do not match";
        } else if (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters";
        } else {
            // Check if owner has first password
            $stmt = $conn->prepare("SELECT first_password, first_password_used, password FROM owners WHERE id = :id");
            $stmt->bindParam(':id', $owner_id);
            $stmt->execute();
            $passwordData = $stmt->fetch();
            
            // Verify current password
            $password_correct = false;
            
            // If they're using first password (which is stored in plain text)
            if (isset($_SESSION['using_first_password']) && !empty($passwordData['first_password']) && !$passwordData['first_password_used']) {
                if ($current_password === $passwordData['first_password']) {
                    $password_correct = true;
                }
            } 
            // Otherwise check against the hashed password
            else if (!empty($passwordData['password'])) {
                if (password_verify($current_password, $passwordData['password'])) {
                    $password_correct = true;
                }
            }
            
            if ($password_correct) {
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                try {
                    // Hash the new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    // Update password and mark first_password as used
                    $stmt = $conn->prepare("UPDATE owners SET password = :password, first_password_used = 1 WHERE id = :id");
                    $stmt->bindParam(':password', $hashed_password);
                    $stmt->bindParam(':id', $owner_id);
                    $stmt->execute();
                    
                    // Remove the first password flag from session
                    unset($_SESSION['using_first_password']);
                    
                    $success_message = "Password changed successfully. You'll now login with your new password.";
                } catch(PDOException $e) {
                    $error_message = "Error changing password: " . $e->getMessage();
                }
            } else {
                $error_message = "Current password is incorrect";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="owner-container">
        <div class="owner-header">
            <h1>Pet Collar System</h1>
            <h2>Owner Portal</h2>
            
            <div class="owner-nav">
                <a href="update_pet.php">My Pets</a>
                <a href="update_owner.php" class="active">My Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <h2>Update Your Profile</h2>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="form-tabs">
                <button type="button" class="tab-btn active" data-tab="profile">Profile Information</button>
                <button type="button" class="tab-btn" data-tab="password">Change Password</button>
            </div>
            
            <div class="tab-content">
                <!-- Profile Information Tab -->
                <div id="profile" class="tab-pane active">
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="form-container">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="email">Email Address:</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($owner['email']); ?>" disabled>
                            <span class="form-hint">Email cannot be changed. Contact administrator if needed.</span>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="first_name">First Name: <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($owner['first_name']); ?>" required>
                            </div>
                            
                            <div class="form-group half">
                                <label for="last_name">Last Name: <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($owner['last_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number: <span class="required">*</span></label>
                            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($owner['phone']); ?>" required>
                            <span class="form-hint">This number will be visible to anyone who finds your pet.</span>
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address:</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($owner['address']); ?></textarea>
                            <span class="form-hint">Your full address is not shown publicly.</span>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Update Profile</button>
                        </div>
                    </form>
                </div>
                
                <!-- Change Password Tab -->
                <div id="password" class="tab-pane">
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="form-container">
                        <input type="hidden" name="action" value="change_password">
                        
                        <?php if (isset($_SESSION['using_first_password'])): ?>
                            <div class="info-message">
                                <strong>Create Your New Password</strong><br>
                                You're currently using a system-generated password. Please create your own password below.
                                You'll need to enter your current system-generated password to verify your identity.
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="current_password"><?php echo isset($_SESSION['using_first_password']) ? 'System-Generated Password' : 'Current Password'; ?>: <span class="required">*</span></label>
                            <input type="password" id="current_password" name="current_password" required>
                            <?php if (isset($_SESSION['using_first_password'])): ?>
                                <span class="form-hint">This is the password that was generated for you when your account was created.</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password: <span class="required">*</span></label>
                            <input type="password" id="new_password" name="new_password" required>
                            <span class="form-hint">Minimum 6 characters.</span>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password: <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary"><?php echo isset($_SESSION['using_first_password']) ? 'Create My Password' : 'Change Password'; ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="owner-footer">
            <p>&copy; 2025 Pet Collar System - Owner Portal</p>
        </div>
    </div>
    
    <script>
        // Tab switching functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Hide all tab panes
                    tabPanes.forEach(pane => {
                        pane.classList.remove('active');
                    });
                    
                    // Deactivate all buttons
                    tabButtons.forEach(btn => {
                        btn.classList.remove('active');
                    });
                    
                    // Show the selected tab pane
                    document.getElementById(tabId).classList.add('active');
                    
                    // Activate the clicked button
                    this.classList.add('active');
                });
            });
        });
    </script>
</body>
</html>