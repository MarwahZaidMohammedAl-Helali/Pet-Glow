<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>Pet Collar System</h2>
            <h3>Admin Login</h3>
            
            <div id="error-message" class="error-message" style="display: none;"></div>
            
            <form id="login-form" method="post" action="login_process.php">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <button type="submit">Login</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Get URL parameters to display error messages if redirected from login_process.php
        const urlParams = new URLSearchParams(window.location.search);
        const errorMessage = urlParams.get('error');
        
        if (errorMessage) {
            const errorDiv = document.getElementById('error-message');
            
            // Decode error messages
            switch(errorMessage) {
                case 'empty':
                    errorDiv.textContent = 'Username and password are required';
                    break;
                case 'invalid':
                    errorDiv.textContent = 'Invalid username or password';
                    break;
                case 'system':
                    errorDiv.textContent = 'System error. Please try again later.';
                    break;
                default:
                    errorDiv.textContent = 'An error occurred. Please try again.';
            }
            
            errorDiv.style.display = 'block';
        }
    </script>
</body>
</html>