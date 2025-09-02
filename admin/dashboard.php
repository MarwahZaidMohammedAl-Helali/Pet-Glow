<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Fetch statistics
try {
    // Total pets
    $stmt = $conn->query("SELECT COUNT(*) as total_pets FROM pets");
    $total_pets = $stmt->fetch()['total_pets'];
    
    // Total owners
    $stmt = $conn->query("SELECT COUNT(*) as total_owners FROM owners");
    $total_owners = $stmt->fetch()['total_owners'];
    
    // Active QR codes
    $stmt = $conn->query("SELECT COUNT(*) as active_qr FROM pets WHERE is_qr_active = 1");
    $active_qr = $stmt->fetch()['active_qr'];
    
    // Recent pets (5 most recent)
    $stmt = $conn->query("SELECT p.id, p.name, p.breed, o.first_name, o.last_name 
                         FROM pets p 
                         JOIN owners o ON p.owner_id = o.id 
                         ORDER BY p.created_at DESC 
                         LIMIT 5");
    $recent_pets = $stmt->fetchAll();
    
} catch(PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-container">
        <!-- Admin Navigation -->
        <div class="admin-nav">
            <h2>Pet Collar System</h2>
            <ul>
                <li class="active"><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage_owners.php">Manage Owners</a></li>
                <li><a href="manage_pets.php">Manage Pets</a></li>
                <li><a href="owner_form.php">Add Owner</a></li>
                <li><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <h1>Dashboard</h1>
            
            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Total Pets</h3>
                    <div class="stat-number"><?php echo $total_pets; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Total Owners</h3>
                    <div class="stat-number"><?php echo $total_owners; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Active QR Codes</h3>
                    <div class="stat-number"><?php echo $active_qr; ?></div>
                </div>
            </div>
            
            <!-- Recent Pets -->
            <div class="recent-section">
                <h2>Recently Added Pets</h2>
                
                <?php if (count($recent_pets) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pet Name</th>
                                <th>Breed</th>
                                <th>Owner</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_pets as $pet): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($pet['name']); ?></td>
                                    <td><?php echo htmlspecialchars($pet['breed']); ?></td>
                                    <td><?php echo htmlspecialchars($pet['first_name'] . ' ' . $pet['last_name']); ?></td>
                                    <td>
                                        <a href="pet_form.php?id=<?php echo $pet['id']; ?>" class="btn-edit">Edit</a>
                                        <a href="../pet/index.php?id=<?php echo $pet['id']; ?>" target="_blank" class="btn-view">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No pets added yet.</p>
                <?php endif; ?>
                
                <div class="action-links">
                    <a href="pet_form.php" class="btn-primary">Add New Pet</a>
                    <a href="manage_pets.php" class="btn-secondary">View All Pets</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>