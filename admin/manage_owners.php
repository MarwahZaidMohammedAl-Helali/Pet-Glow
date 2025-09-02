<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $owner_id = $_GET['delete'];
    
    try {
        // Begin transaction
        $conn->beginTransaction();
        
        // Delete owner (cascades to delete their pets due to foreign key constraint)
        $stmt = $conn->prepare("DELETE FROM owners WHERE id = :id");
        $stmt->bindParam(':id', $owner_id);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Set success message
        $_SESSION['success_message'] = "Owner and their pets deleted successfully";
        
        // Redirect to refresh page
        redirect("manage_owners.php");
        
    } catch(PDOException $e) {
        // Roll back transaction on error
        $conn->rollBack();
        $_SESSION['error_message'] = "Error deleting owner: " . $e->getMessage();
    }
}

// Fetch all owners
try {
    $stmt = $conn->query("SELECT o.*, 
                          (SELECT COUNT(*) FROM pets WHERE owner_id = o.id) as pet_count 
                          FROM owners o 
                          ORDER BY o.last_name, o.first_name");
    $owners = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Error fetching owners: " . $e->getMessage());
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
    <title>Manage Owners | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-container">
        <!-- Admin Navigation -->
        <div class="admin-nav">
            <h2>Pet Collar System</h2>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li class="active"><a href="manage_owners.php">Manage Owners</a></li>
                <li><a href="manage_pets.php">Manage Pets</a></li>
                <li><a href="owner_form.php">Add Owner</a></li>
                <li><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <h1>Manage Owners</h1>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="action-top">
                <a href="owner_form.php" class="btn-primary">Add New Owner</a>
            </div>
            
            <?php if (count($owners) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Pets</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($owners as $owner): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($owner['email']); ?></td>
                                <td><?php echo htmlspecialchars($owner['phone']); ?></td>
                                <td>
                                    <?php echo $owner['pet_count']; ?>
                                    <?php if ($owner['pet_count'] > 0): ?>
                                        <a href="manage_pets.php?owner=<?php echo $owner['id']; ?>" class="btn-view-small">View</a>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($owner['created_at'])); ?></td>
                                <td>
                                    <a href="owner_form.php?id=<?php echo $owner['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="manage_owners.php?delete=<?php echo $owner['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this owner and all their pets?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No owners found in the system.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>