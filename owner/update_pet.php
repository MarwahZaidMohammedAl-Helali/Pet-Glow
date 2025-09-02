<?php
require_once '../config/db.php';

// Check if owner is logged in
if (!isOwnerLoggedIn()) {
    redirect("login.php");
}

$owner_id = $_SESSION['owner_id'];
$success_message = '';
$error_message = '';
$pet_id = null;

// Fetch owner's pets
try {
    $stmt = $conn->prepare("SELECT * FROM pets WHERE owner_id = :owner_id ORDER BY name");
    $stmt->bindParam(':owner_id', $owner_id);
    $stmt->execute();
    $pets = $stmt->fetchAll();
    
    if (count($pets) == 0) {
        $error_message = "You don't have any pets registered in the system.";
    }
} catch(PDOException $e) {
    die("Error fetching pets: " . $e->getMessage());
}

// Get selected pet (either from URL or the first pet)
if (isset($_GET['pet']) && is_numeric($_GET['pet'])) {
    $selected_pet_id = $_GET['pet'];
    
    // Verify this pet belongs to the owner
    $found = false;
    foreach ($pets as $pet) {
        if ($pet['id'] == $selected_pet_id) {
            $selected_pet = $pet;
            $found = true;
            break;
        }
    }
    
    if (!$found && count($pets) > 0) {
        $selected_pet = $pets[0];
    }
} else if (count($pets) > 0) {
    $selected_pet = $pets[0];
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($selected_pet)) {
    $pet_id = $selected_pet['id'];
    
    // Get form data
    $allergies = cleanInput($_POST['allergies']);
    $medical_conditions = cleanInput($_POST['medical_conditions']);
    $medications = cleanInput($_POST['medications']);
    $personality_badge = cleanInput($_POST['personality_badge']);
    $fun_fact = cleanInput($_POST['fun_fact']);
    $likes = cleanInput($_POST['likes']);
    $dislikes = cleanInput($_POST['dislikes']);
    $mood_emoji = cleanInput($_POST['mood_emoji']);
    $reward_message = cleanInput($_POST['reward_message']);
    $is_qr_active = isset($_POST['is_qr_active']) ? 1 : 0;
    
    try {
        // Handle photo upload
        $photo_name = $selected_pet['photo']; // Default to current photo
        
        if (!empty($_FILES['photo']['name'])) {
            $upload_dir = '../assets/images/';
            $temp_name = $_FILES['photo']['tmp_name'];
            $original_name = $_FILES['photo']['name'];
            $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            
            // Check file extension
            $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
            if (in_array($file_ext, $allowed_ext)) {
                // Generate unique filename
                $photo_name = 'pet_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . $photo_name;
                
                // Move uploaded file
                if (move_uploaded_file($temp_name, $upload_path)) {
                    // If had previous photo, delete the old one
                    if (!empty($selected_pet['photo']) && $selected_pet['photo'] != 'default_pet.jpg' && file_exists($upload_dir . $selected_pet['photo'])) {
                        unlink($upload_dir . $selected_pet['photo']);
                    }
                } else {
                    $error_message = "Failed to upload photo";
                    $photo_name = $selected_pet['photo']; // Keep current photo on error
                }
            } else {
                $error_message = "Invalid file type. Allowed: jpg, jpeg, png, gif";
            }
        }
        
        if (empty($error_message)) {
            // Update pet
            $stmt = $conn->prepare("UPDATE pets SET 
                                    photo = :photo,
                                    allergies = :allergies,
                                    medical_conditions = :medical_conditions,
                                    medications = :medications,
                                    personality_badge = :personality_badge,
                                    fun_fact = :fun_fact,
                                    likes = :likes,
                                    dislikes = :dislikes,
                                    mood_emoji = :mood_emoji,
                                    reward_message = :reward_message,
                                    is_qr_active = :is_qr_active
                                    WHERE id = :id AND owner_id = :owner_id");
            
            $stmt->bindParam(':photo', $photo_name);
            $stmt->bindParam(':allergies', $allergies);
            $stmt->bindParam(':medical_conditions', $medical_conditions);
            $stmt->bindParam(':medications', $medications);
            $stmt->bindParam(':personality_badge', $personality_badge);
            $stmt->bindParam(':fun_fact', $fun_fact);
            $stmt->bindParam(':likes', $likes);
            $stmt->bindParam(':dislikes', $dislikes);
            $stmt->bindParam(':mood_emoji', $mood_emoji);
            $stmt->bindParam(':reward_message', $reward_message);
            $stmt->bindParam(':is_qr_active', $is_qr_active, PDO::PARAM_INT);
            $stmt->bindParam(':id', $pet_id);
            $stmt->bindParam(':owner_id', $owner_id);
            
            $stmt->execute();
            
            $success_message = "Pet information updated successfully!";
            
            // Refresh pet data
            $stmt = $conn->prepare("SELECT * FROM pets WHERE id = :id");
            $stmt->bindParam(':id', $pet_id);
            $stmt->execute();
            $selected_pet = $stmt->fetch();
        }
    } catch(PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Pet Information | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="owner-container">
        <div class="owner-header">
            <h1>Pet Collar System</h1>
            <h2>Owner Portal</h2>
            
            <div class="owner-nav">
                <a href="update_pet.php" class="active">My Pets</a>
                <a href="update_owner.php">My Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <h2>Update Pet Information</h2>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['using_first_password'])): ?>
                <div class="warning-message">
                    <strong>First-time Login:</strong> You're using your initial system-generated password. For better security, please <a href="update_owner.php">create your own password</a>. After changing your password, you won't be able to use the system-generated password again.
                </div>
            <?php endif; ?>
            
            <?php if (count($pets) > 0): ?>
                <div class="pet-selector">
                    <label for="pet-select">Select Pet:</label>
                    <select id="pet-select" onchange="location = this.value;">
                        <?php foreach ($pets as $pet): ?>
                            <option value="update_pet.php?pet=<?php echo $pet['id']; ?>" <?php echo ($selected_pet['id'] == $pet['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pet['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="pet-profile">
                    <div class="pet-header">
                        <?php if (!empty($selected_pet['photo']) && file_exists('../assets/images/' . $selected_pet['photo'])): ?>
                            <img src="../assets/images/<?php echo $selected_pet['photo']; ?>" alt="<?php echo htmlspecialchars($selected_pet['name']); ?>" class="pet-image">
                        <?php else: ?>
                            <img src="../assets/images/default_pet.jpg" alt="Default" class="pet-image">
                        <?php endif; ?>
                        
                        <div class="pet-info">
                            <h3><?php echo htmlspecialchars($selected_pet['name']); ?></h3>
                            <p>
                                <?php echo !empty($selected_pet['breed']) ? htmlspecialchars($selected_pet['breed']) : 'No breed specified'; ?> •
                                <?php echo !empty($selected_pet['age']) ? htmlspecialchars($selected_pet['age']) . ' years old' : 'Age not specified'; ?> •
                                <?php echo !empty($selected_pet['gender']) ? htmlspecialchars($selected_pet['gender']) : 'Gender not specified'; ?>
                            </p>
                            
                            <div class="qr-status <?php echo $selected_pet['is_qr_active'] ? 'active' : 'inactive'; ?>">
                                QR Status: <?php echo $selected_pet['is_qr_active'] ? 'Active' : 'Inactive'; ?>
                            </div>
                            
                            <div class="pet-actions">
                                <a href="../pet/index.php?id=<?php echo $selected_pet['id']; ?>" target="_blank" class="btn-view">View Public Profile</a>
                                
                                <?php
                                // Generate QR code URL
                                $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
                                $directory = dirname(dirname($_SERVER['PHP_SELF']));
                                $qr_filename = $selected_pet['qr_code'] . ".png";
                                $qr_path = "../assets/qrcodes/" . $qr_filename;
                                
                                if (file_exists($qr_path)):
                                ?>
                                    <a href="<?php echo $qr_path; ?>" download="<?php echo htmlspecialchars($selected_pet['name']); ?>_QR.png" class="btn-qr">Download QR</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . '?pet=' . $selected_pet['id']); ?>" enctype="multipart/form-data">
                        <div class="form-tabs">
                            <button type="button" class="tab-btn active" data-tab="basics">Basics</button>
                            <button type="button" class="tab-btn" data-tab="medical">Medical</button>
                            <button type="button" class="tab-btn" data-tab="fun">Fun Details</button>
                            <button type="button" class="tab-btn" data-tab="settings">Settings</button>
                        </div>
                        
                        <div class="tab-content">
                            <!-- Basics Tab -->
                            <div id="basics" class="tab-pane active">
                                <div class="form-group">
                                    <label for="photo">Update Photo:</label>
                                    <input type="file" id="photo" name="photo">
                                    <span class="form-hint">Recommended size: 500x500 pixels. Max 2MB.</span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="reward_message">Reward Message:</label>
                                    <input type="text" id="reward_message" name="reward_message" value="<?php echo htmlspecialchars($selected_pet['reward_message']); ?>" placeholder="e.g. Reward if found!">
                                    <span class="form-hint">This message will appear on your pet's public profile if someone finds them.</span>
                                </div>
                            </div>
                            
                            <!-- Medical Tab -->
                            <div id="medical" class="tab-pane">
                                <div class="form-group">
                                    <label for="allergies">Allergies:</label>
                                    <textarea id="allergies" name="allergies" rows="2"><?php echo htmlspecialchars($selected_pet['allergies']); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="medical_conditions">Medical Conditions:</label>
                                    <textarea id="medical_conditions" name="medical_conditions" rows="2"><?php echo htmlspecialchars($selected_pet['medical_conditions']); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="medications">Medications:</label>
                                    <textarea id="medications" name="medications" rows="2"><?php echo htmlspecialchars($selected_pet['medications']); ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Fun Details Tab -->
                            <div id="fun" class="tab-pane">
                                <div class="form-group">
                                    <label for="personality_badge">Personality Badge:</label>
                                    <input type="text" id="personality_badge" name="personality_badge" value="<?php echo htmlspecialchars($selected_pet['personality_badge']); ?>" placeholder="e.g. Playful, Shy, Adventurous">
                                </div>
                                
                                <div class="form-group">
                                    <label for="fun_fact">Fun Fact:</label>
                                    <textarea id="fun_fact" name="fun_fact" rows="2"><?php echo htmlspecialchars($selected_pet['fun_fact']); ?></textarea>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group half">
                                        <label for="likes">Likes:</label>
                                        <textarea id="likes" name="likes" rows="2"><?php echo htmlspecialchars($selected_pet['likes']); ?></textarea>
                                    </div>
                                    
                                    <div class="form-group half">
                                        <label for="dislikes">Dislikes:</label>
                                        <textarea id="dislikes" name="dislikes" rows="2"><?php echo htmlspecialchars($selected_pet['dislikes']); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="mood_emoji">Pet Mood Emoji:</label>
                                    <select id="mood_emoji" name="mood_emoji">
                                        <option value="😎" <?php echo ($selected_pet['mood_emoji'] == '😎') ? 'selected' : ''; ?>>😎 Cool</option>
                                        <option value="🐾" <?php echo ($selected_pet['mood_emoji'] == '🐾') ? 'selected' : ''; ?>>🐾 Playful</option>
                                        <option value="😢" <?php echo ($selected_pet['mood_emoji'] == '😢') ? 'selected' : ''; ?>>😢 Sad</option>
                                        <option value="🐕" <?php echo ($selected_pet['mood_emoji'] == '🐕') ? 'selected' : ''; ?>>🐕 Happy</option>
                                        <option value="😴" <?php echo ($selected_pet['mood_emoji'] == '😴') ? 'selected' : ''; ?>>😴 Sleepy</option>
                                        <option value="🥰" <?php echo ($selected_pet['mood_emoji'] == '🥰') ? 'selected' : ''; ?>>🥰 Loving</option>
                                        <option value="🤪" <?php echo ($selected_pet['mood_emoji'] == '🤪') ? 'selected' : ''; ?>>🤪 Silly</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Settings Tab -->
                            <div id="settings" class="tab-pane">
                                <div class="form-group warning-setting">
                                    <label for="is_qr_active">QR Code Status:</label>
                                    <div class="checkbox-setting">
                                        <input type="checkbox" id="is_qr_active" name="is_qr_active" value="1" <?php echo $selected_pet['is_qr_active'] ? 'checked' : ''; ?>>
                                        <span>QR Code is active</span>
                                    </div>
                                    <div class="setting-warning">
                                        <strong>Important:</strong> If your pet is lost or stolen, you can deactivate the QR code to prevent unauthorized people from seeing your contact information. Uncheck this option to temporarily disable the QR code.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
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