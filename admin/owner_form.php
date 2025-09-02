<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Initialize variables
$owner_id = null;
$first_name = $last_name = $email = $phone = $address = '';
$password = '';
$is_edit_mode = false;
$error_message = '';

// Check if in edit mode
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $owner_id = $_GET['id'];
    $is_edit_mode = true;
    
    // Fetch owner data
    try {
        $stmt = $conn->prepare("SELECT * FROM owners WHERE id = :id");
        $stmt->bindParam(':id', $owner_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $owner = $stmt->fetch();
            $first_name = $owner['first_name'];
            $last_name = $owner['last_name'];
            $email = $owner['email'];
            $phone = $owner['phone'];
            $address = $owner['address'];
        } else {
            redirect("manage_owners.php");
        }
    } catch(PDOException $e) {
        die("Error fetching owner: " . $e->getMessage());
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $first_name = cleanInput($_POST['first_name']);
    $last_name = cleanInput($_POST['last_name']);
    $email = cleanInput($_POST['email']);
    
    // Validate input
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error_message = "Please fill all required fields";
    } else {
        try {
            // Check if email already exists (for new owner or different owner)
            $stmt = $conn->prepare("SELECT id FROM owners WHERE email = :email AND id != :id");
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $owner_id, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error_message = "Email address already in use by another owner";
            } else {
                if ($is_edit_mode) {
                    // Update existing owner
                    $sql = "UPDATE owners SET 
                            first_name = :first_name, 
                            last_name = :last_name, 
                            email = :email";
                    
                    // Update password only if provided
                    if (!empty($_POST['password'])) {
                        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $sql .= ", password = :password";
                    }
                    
                    $sql .= " WHERE id = :id";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bindParam(':first_name', $first_name);
                    $stmt->bindParam(':last_name', $last_name);
                    $stmt->bindParam(':email', $email);
                    
                    if (!empty($_POST['password'])) {
                        $stmt->bindParam(':password', $hashed_password);
                    }
                    
                    $stmt->bindParam(':id', $owner_id);
                    $stmt->execute();
                    
                    $_SESSION['success_message'] = "Owner updated successfully";
                    redirect("manage_owners.php");
                    
                } else {
                    // Create new owner
                    // Generate a secure random password (13 characters)
                    $random_password = bin2hex(random_bytes(8)); // 16 hex chars
                    $random_password = substr($random_password, 0, 13); // Take first 13 chars
                    
                    // Set default phone and address values
                    $default_phone = "Not provided";
                    $default_address = "";
                    
                    $stmt = $conn->prepare("INSERT INTO owners (first_name, last_name, email, password, first_password, first_password_used, phone, address) 
                                          VALUES (:first_name, :last_name, :email, NULL, :first_password, 0, :phone, :address)");
                    $stmt->bindParam(':first_name', $first_name);
                    $stmt->bindParam(':last_name', $last_name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':first_password', $random_password); // Store in plain text
                    $stmt->bindParam(':phone', $default_phone);
                    $stmt->bindParam(':address', $default_address);
                    $stmt->execute();
                    
                    $new_owner_id = $conn->lastInsertId();
                    
                    $_SESSION['success_message'] = "Owner added successfully. First password: " . $random_password;
                    $_SESSION['new_password'] = $random_password; // Store for display
                    
                    // Always redirect to add a pet for this owner
                    redirect("pet_form.php?owner=" . $new_owner_id);
                }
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
    <title><?php echo $is_edit_mode ? 'Edit' : 'Add'; ?> Owner | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-container">
        <!-- Admin Navigation -->
        <div class="admin-nav">
            <h2>Pet Collar System</h2>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage_owners.php">Manage Owners</a></li>
                <li><a href="manage_pets.php">Manage Pets</a></li>
                <li class="<?php echo !$is_edit_mode ? 'active' : ''; ?>"><a href="owner_form.php">Add Owner</a></li>
                <li><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <h1><?php echo $is_edit_mode ? 'Edit' : 'Add'; ?> Owner</h1>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . ($is_edit_mode ? '?id=' . $owner_id : '')); ?>" class="form-container">
                <div class="form-group">
                    <label for="first_name">First Name: <span class="required">*</span></label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name: <span class="required">*</span></label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email: <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                
                <?php if ($is_edit_mode): ?>
                <div class="form-hint" style="margin-bottom: 20px;">
                    Note: Owner will be able to update their contact details after logging in.
                </div>
                <?php else: ?>
                <div class="form-hint" style="margin-bottom: 20px;">
                    A unique 13-character password will be automatically generated for this owner.
                </div>
                <?php endif; ?>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><?php echo $is_edit_mode ? 'Update' : 'Add'; ?> Owner</button>
                    <a href="manage_owners.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>