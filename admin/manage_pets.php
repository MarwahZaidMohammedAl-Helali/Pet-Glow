<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pet_id = $_GET['delete'];
    
    try {
        // Delete pet
        $stmt = $conn->prepare("DELETE FROM pets WHERE id = :id");
        $stmt->bindParam(':id', $pet_id);
        $stmt->execute();
        
        // Set success message
        $_SESSION['success_message'] = "Pet deleted successfully";
        
        // Redirect to refresh page
        redirect("manage_pets.php" . (isset($_GET['owner']) ? "?owner=" . $_GET['owner'] : ""));
        
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Error deleting pet: " . $e->getMessage();
    }
}

// Handle QR toggle
if (isset($_GET['toggle_qr']) && is_numeric($_GET['toggle_qr'])) {
    $pet_id = $_GET['toggle_qr'];
    
    try {
        // Toggle QR active status
        $stmt = $conn->prepare("UPDATE pets SET is_qr_active = NOT is_qr_active WHERE id = :id");
        $stmt->bindParam(':id', $pet_id);
        $stmt->execute();
        
        // Set success message
        $_SESSION['success_message'] = "QR status updated successfully";
        
        // Redirect to refresh page
        redirect("manage_pets.php" . (isset($_GET['owner']) ? "?owner=" . $_GET['owner'] : ""));
        
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Error updating QR status: " . $e->getMessage();
    }
}

// Fetch pets (filter by owner if specified)
try {
    if (isset($_GET['owner']) && is_numeric($_GET['owner'])) {
        $owner_id = $_GET['owner'];
        
        // Get owner name
        $stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as owner_name FROM owners WHERE id = :id");
        $stmt->bindParam(':id', $owner_id);
        $stmt->execute();
        $owner = $stmt->fetch();
        
        if (!$owner) {
            redirect("manage_owners.php");
        }
        
        $owner_name = $owner['owner_name'];
        
        // Get pets for this owner
        $stmt = $conn->prepare("SELECT p.*, o.first_name, o.last_name 
                               FROM pets p 
                               JOIN owners o ON p.owner_id = o.id 
                               WHERE p.owner_id = :owner_id 
                               ORDER BY p.name");
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->execute();
    } else {
        // Get all pets
        $stmt = $conn->query("SELECT p.*, o.first_name, o.last_name 
                             FROM pets p 
                             JOIN owners o ON p.owner_id = o.id 
                             ORDER BY p.name");
    }
    
    $pets = $stmt->fetchAll();
    
} catch(PDOException $e) {
    die("Error fetching pets: " . $e->getMessage());
}

// Get messages
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

// Clear messages
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pets | Pet Collar System</title>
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
                <li class="active"><a href="manage_pets.php">Manage Pets</a></li>
                <li><a href="owner_form.php">Add Owner</a></li>
                <li><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <?php if (isset($owner_id)): ?>
                <h1>Pets owned by <?php echo htmlspecialchars($owner_name); ?></h1>
                <div class="back-link">
                    <a href="manage_owners.php">&larr; Back to All Owners</a>
                </div>
            <?php else: ?>
                <h1>Manage All Pets</h1>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="action-top">
                <a href="pet_form.php<?php echo isset($owner_id) ? '?owner=' . $owner_id : ''; ?>" class="btn-primary">Add New Pet</a>
            </div>
            
            <?php if (count($pets) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Breed</th>
                            <th>Age</th>
                            <th>Owner</th>
                            <th>QR Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pets as $pet): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($pet['photo']) && file_exists('../assets/images/' . $pet['photo'])): ?>
                                        <img src="../assets/images/<?php echo $pet['photo']; ?>" alt="<?php echo htmlspecialchars($pet['name']); ?>" class="pet-thumbnail">
                                    <?php else: ?>
                                        <img src="../assets/images/default_pet.jpg" alt="Default" class="pet-thumbnail">
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($pet['name']); ?></td>
                                <td><?php echo htmlspecialchars($pet['breed']); ?></td>
                                <td><?php echo $pet['age'] ? $pet['age'] . ' years' : 'Not specified'; ?></td>
                                <td><?php echo htmlspecialchars($pet['first_name'] . ' ' . $pet['last_name']); ?></td>
                                <td>
                                    <?php if ($pet['is_qr_active']): ?>
                                        <span class="status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Inactive</span>
                                    <?php endif; ?>
                                    <a href="manage_pets.php?toggle_qr=<?php echo $pet['id']; ?><?php echo isset($owner_id) ? '&owner=' . $owner_id : ''; ?>" class="btn-toggle">Toggle</a>
                                </td>
                                <td>
                                    <a href="pet_form.php?id=<?php echo $pet['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="../pet/index.php?id=<?php echo $pet['id']; ?>" target="_blank" class="btn-view">View</a>
                                    <a href="generate_qr.php?id=<?php echo $pet['id']; ?>" class="btn-qr">QR</a>
                                    <a href="manage_pets.php?delete=<?php echo $pet['id']; ?><?php echo isset($owner_id) ? '&owner=' . $owner_id : ''; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this pet?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No pets found in the system.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>