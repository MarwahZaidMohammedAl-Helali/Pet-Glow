<?php
require_once '../config/db.php';

// Check if already logged in
if (isOwnerLoggedIn()) {
    redirect("update_pet.php");
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = cleanInput($_POST['email']);
    
    // Validate input
    if (empty($email)) {
        $error_message = "Email is required";
    } else {
        try {
            // Check if email exists
            $stmt = $conn->prepare("SELECT id, first_name FROM owners WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $owner = $stmt->fetch();
                
                // Generate a reset token
                $token = bin2hex(random_bytes(32));
                $expires = date("Y-m-d H:i:s", strtotime("+24 hours"));
                
                // Store token in database
                $stmt = $conn->prepare("UPDATE owners SET reset_token = :token, reset_expires = :expires WHERE id = :id");
                $stmt->bindParam(':token', $token);
                $stmt->bindParam(':expires', $expires);
                $stmt->bindParam(':id', $owner['id']);
                $stmt->execute();
                
                // Send password reset email
                $to = $email;
                $subject = "Reset Your Password - Pet Collar System";
                
                // Create reset URL with token
                $reset_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                // Create HTML email body
                $html_body = '
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            line-height: 1.6;
                            color: #333;
                            max-width: 600px;
                            margin: 0 auto;
                        }
                        .email-container {
                            border: 1px solid #ddd;
                            border-radius: 5px;
                            padding: 20px;
                            margin: 20px 0;
                        }
                        .header {
                            background-color: #3498db;
                            color: white;
                            padding: 10px 20px;
                            border-radius: 5px 5px 0 0;
                            margin-top: -20px;
                            margin-left: -20px;
                            margin-right: -20px;
                            margin-bottom: 20px;
                        }
                        .header h1 {
                            margin: 0;
                            font-size: 24px;
                        }
                        .button {
                            display: inline-block;
                            background-color: #3498db;
                            color: white;
                            text-decoration: none;
                            padding: 10px 20px;
                            border-radius: 5px;
                            margin: 20px 0;
                        }
                        .footer {
                            margin-top: 30px;
                            font-size: 12px;
                            color: #888;
                            border-top: 1px solid #ddd;
                            padding-top: 10px;
                        }
                    </style>
                </head>
                <body>
                    <div class="email-container">
                        <div class="header">
                            <h1>Pet Collar System</h1>
                        </div>
                        <p>Hello ' . $owner['first_name'] . ',</p>
                        <p>We received a request to reset your password for your Pet Collar System account.</p>
                        <p>To reset your password, click the button below:</p>
                        <p style="text-align: center;">
                            <a href="' . $reset_url . '" class="button">Reset My Password</a>
                        </p>
                        <p>Or copy and paste this link into your browser:</p>
                        <p><a href="' . $reset_url . '">' . $reset_url . '</a></p>
                        <p>This link will expire in 24 hours.</p>
                        <p>If you did not request a password reset, you can ignore this email. Your account is still secure.</p>
                        <div class="footer">
                            <p>This email was sent from Pet Collar System. Please do not reply to this email.</p>
                        </div>
                    </div>
                </body>
                </html>';
                
                // Plain text alternative for email clients that don't support HTML
                $text_body = "Hello " . $owner['first_name'] . ",\n\n";
                $text_body .= "We received a request to reset your password for your Pet Collar System account.\n\n";
                $text_body .= "To reset your password, click this link:\n";
                $text_body .= $reset_url . "\n\n";
                $text_body .= "This link will expire in 24 hours.\n\n";
                $text_body .= "If you did not request a password reset, you can ignore this email. Your account is still secure.\n\n";
                $text_body .= "Pet Collar System";
                
                // Set email headers for HTML email
                $headers = "From: Pet Collar System <noreply@petcollar.com>\r\n";
                $headers .= "Reply-To: No Reply <noreply@petcollar.com>\r\n";
                $headers .= "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                
                // Send the email
                $mail_sent = mail($to, $subject, $html_body, $headers);
                
                if ($mail_sent) {
                    $success_message = "Password reset instructions have been sent to your email";
                } else {
                    $error_message = "Unable to send email. Please try again later.";
                }
                
                $success_message = "Password reset instructions have been sent to your email";
            } else {
                // For security reasons, show the same message even if email doesn't exist
                $success_message = "Password reset instructions have been sent to your email if the account exists";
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
    <title>Forgot Password | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="owner-container">
        <div class="owner-header">
            <h1>Pet Collar System</h1>
            <h2>Owner Portal</h2>
        </div>
        
        <div class="login-form">
            <h2>Forgot Password</h2>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
                <p class="text-center" style="margin-top: 20px;">
                    <a href="login.php">Back to Login</a>
                </p>
            <?php else: ?>
                <?php if (!empty($error_message)): ?>
                    <div class="error-message"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <p style="margin-bottom: 20px;">Enter your email address, and we'll send you instructions to reset your password.</p>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Reset Password</button>
                    </div>
                    
                    <div class="login-links">
                        <a href="login.php">Back to Login</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="owner-footer">
            <p>If you don't have an account, please contact the administrator.</p>
        </div>
    </div>
</body>
</html>