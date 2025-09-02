<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Check if pet ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect("manage_pets.php");
}

$pet_id = $_GET['id'];

// Fetch pet data
try {
    $stmt = $conn->prepare("SELECT p.*, o.first_name, o.last_name 
                           FROM pets p 
                           JOIN owners o ON p.owner_id = o.id 
                           WHERE p.id = :id");
    $stmt->bindParam(':id', $pet_id);
    $stmt->execute();
    
    if ($stmt->rowCount() != 1) {
        redirect("manage_pets.php");
    }
    
    $pet = $stmt->fetch();
} catch(PDOException $e) {
    die("Error fetching pet: " . $e->getMessage());
}

// Generate QR code if not already generated
if (empty($pet['qr_code'])) {
    $qr_code = generateQRId();
    
    try {
        $stmt = $conn->prepare("UPDATE pets SET qr_code = :qr_code WHERE id = :id");
        $stmt->bindParam(':qr_code', $qr_code);
        $stmt->bindParam(':id', $pet_id);
        $stmt->execute();
        
        // Refresh pet data
        $stmt = $conn->prepare("SELECT p.*, o.first_name, o.last_name 
                               FROM pets p 
                               JOIN owners o ON p.owner_id = o.id 
                               WHERE p.id = :id");
        $stmt->bindParam(':id', $pet_id);
        $stmt->execute();
        $pet = $stmt->fetch();
    } catch(PDOException $e) {
        die("Error updating pet: " . $e->getMessage());
    }
}

// Set the QR code content (URL to the pet's page)
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$directory = dirname(dirname($_SERVER['PHP_SELF']));
$qr_url = $base_url . $directory . "/pet/index.php?id=" . $pet_id;

// QR code image file path
$qr_directory = "../assets/qrcodes/";
$qr_filename = $pet['qr_code'] . ".png";
$qr_path = $qr_directory . $qr_filename;

// Create directory if it doesn't exist
if (!file_exists($qr_directory)) {
    mkdir($qr_directory, 0755, true);
}

// Generate QR code image using Google Chart API
$google_chart_api_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($qr_url) . "&choe=UTF-8";
$qr_code_image = file_get_contents($google_chart_api_url);
file_put_contents($qr_path, $qr_code_image);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code for <?php echo htmlspecialchars($pet['name']); ?> | Pet Collar System</title>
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
                <li><a href="owner_form.php">Add Owner</a></li>
                <li><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <h1>QR Code for <?php echo htmlspecialchars($pet['name']); ?></h1>
            
            <div class="back-link">
                <a href="manage_pets.php">&larr; Back to Pets</a>
            </div>
            
            <div class="qr-container">
                <div class="qr-card">
                    <div class="pet-info">
                        <?php if (!empty($pet['photo']) && file_exists('../assets/images/' . $pet['photo'])): ?>
                            <img src="../assets/images/<?php echo $pet['photo']; ?>" alt="<?php echo htmlspecialchars($pet['name']); ?>" class="pet-image">
                        <?php else: ?>
                            <img src="../assets/images/default_pet.jpg" alt="Default" class="pet-image">
                        <?php endif; ?>
                        
                        <div class="pet-details">
                            <h2><?php echo htmlspecialchars($pet['name']); ?></h2>
                            <p><strong>Owner:</strong> <?php echo htmlspecialchars($pet['first_name'] . ' ' . $pet['last_name']); ?></p>
                            <?php if (!empty($pet['breed'])): ?>
                                <p><strong>Breed:</strong> <?php echo htmlspecialchars($pet['breed']); ?></p>
                            <?php endif; ?>
                            
                            <div class="qr-status <?php echo $pet['is_qr_active'] ? 'active' : 'inactive'; ?>">
                                QR Status: <?php echo $pet['is_qr_active'] ? 'Active' : 'Inactive'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="qr-image">
                        <img src="<?php echo $qr_path; ?>" alt="QR Code">
                        <p>Scan this QR code to view <?php echo htmlspecialchars($pet['name']); ?>'s profile</p>
                        <p class="qr-url">URL: <a href="<?php echo $qr_url; ?>" target="_blank"><?php echo $qr_url; ?></a></p>
                    </div>
                    
                    <div class="qr-actions">
                        <a href="<?php echo $qr_path; ?>" download="<?php echo htmlspecialchars($pet['name']); ?>_QR.png" class="btn-primary">Download QR Code</a>
                        <a href="../pet/index.php?id=<?php echo $pet_id; ?>" target="_blank" class="btn-secondary">View Pet Page</a>
                        <a href="pet_form.php?id=<?php echo $pet_id; ?>" class="btn-edit">Edit Pet Details</a>
                    </div>
                    
                    <div class="qr-instructions">
                        <h3>Instructions:</h3>
                        <ol>
                            <li>Download the QR code image above</li>
                            <li>Print it and attach to your pet's collar tag</li>
                            <li>If your pet gets lost, anyone who finds them can scan the code to see your contact information</li>
                            <li>You can deactivate this QR code temporarily by editing the pet and unchecking "QR Code is active"</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>