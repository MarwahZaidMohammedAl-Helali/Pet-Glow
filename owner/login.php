<?php
require_once '../config/db.php';

// Check if already logged in
if (isOwnerLoggedIn()) {
    redirect("update_pet.php");
}

$error_message = '';

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = cleanInput($_POST['email']);
    $password = cleanInput($_POST['password']);
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error_message = "Email and password are required";
    } else {
        // Prepare a select statement
        $sql = "SELECT id, first_name, last_name, email, password, first_password, first_password_used FROM owners WHERE email = :email";
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch();
                
                // Initialize authentication variables
                $auth_success = false;
                $using_first_password = false;
                
                // If password exists, check it first (user has set their own password)
                if (!empty($row['password'])) {
                    if (password_verify($password, $row['password'])) {
                        $auth_success = true;
                    }
                } 
                // If password doesn't exist or doesn't match, try first_password if not already used
                else if (!$row['first_password_used'] && !empty($row['first_password'])) {
                    if ($password === $row['first_password']) { // Direct comparison - plain text
                        $auth_success = true;
                        $using_first_password = true;
                    }
                }
                
                // If either authentication method succeeded
                if ($auth_success) {
                    // Password is correct, start a new session
                    $_SESSION['owner_id'] = $row['id'];
                    $_SESSION['owner_name'] = $row['first_name'] . ' ' . $row['last_name'];
                    $_SESSION['owner_email'] = $row['email'];
                    
                    // Flag if they logged in with first password
                    if ($using_first_password) {
                        $_SESSION['using_first_password'] = true;
                    }
                    
                    // Redirect to pet management
                    redirect("update_pet.php");
                } else {
                    // Password is not valid
                    $error_message = "Invalid email or password";
                }
            } else {
                // Email doesn't exist
                $error_message = "Invalid email or password";
            }
        } catch(PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Login | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="owner-container">
        <div class="owner-header">
            <h1>Pet Collar System</h1>
            <h2>Owner Portal</h2>
        </div>
        
        <div class="login-form">
            <h2>Login to Manage Your Pets</h2>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Login</button>
                </div>
                
                <div class="login-links">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>
            </form>
        </div>
        
        <div class="owner-footer">
            <p>If you don't have an account, please contact the administrator.</p>
            <p>
                <a href="../pet/index.php" class="footer-link">Found a pet? Scan a QR code</a>
            </p>
        </div>
    </div>
</body>
</html>