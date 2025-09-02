<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect("login.php");
}

// Initialize variables
$pet_id = null;
$owner_id = null;
$name = $breed = $age = $gender = $photo = $allergies = $medical_conditions = '';
$medications = $personality_badge = $fun_fact = $likes = $dislikes = $reward_message = '';
$mood_emoji = '😎';
$is_qr_active = true;
$is_edit_mode = false;
$error_message = '';
$current_photo = '';

// Get owners for dropdown
try {
    $stmt = $conn->query("SELECT id, first_name, last_name FROM owners ORDER BY last_name, first_name");
    $owners = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Error fetching owners: " . $e->getMessage());
}

// Check if in edit mode
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $pet_id = $_GET['id'];
    $is_edit_mode = true;
    
    // Fetch pet data
    try {
        $stmt = $conn->prepare("SELECT * FROM pets WHERE id = :id");
        $stmt->bindParam(':id', $pet_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $pet = $stmt->fetch();
            $owner_id = $pet['owner_id'];
            $name = $pet['name'];
            $breed = $pet['breed'];
            $age = $pet['age'];
            $gender = $pet['gender'];
            $current_photo = $pet['photo'];
            $allergies = $pet['allergies'];
            $medical_conditions = $pet['medical_conditions'];
            $medications = $pet['medications'];
            $personality_badge = $pet['personality_badge'];
            $fun_fact = $pet['fun_fact'];
            $likes = $pet['likes'];
            $dislikes = $pet['dislikes'];
            $mood_emoji = $pet['mood_emoji'];
            $reward_message = $pet['reward_message'];
            $is_qr_active = $pet['is_qr_active'];
        } else {
            redirect("manage_pets.php");
        }
    } catch(PDOException $e) {
        die("Error fetching pet: " . $e->getMessage());
    }
} else if (isset($_GET['owner']) && is_numeric($_GET['owner'])) {
    // Pre-select owner if provided
    $owner_id = $_GET['owner'];
    
    // Verify owner exists
    try {
        $stmt = $conn->prepare("SELECT id FROM owners WHERE id = :id");
        $stmt->bindParam(':id', $owner_id);
        $stmt->execute();
        
        if ($stmt->rowCount() != 1) {
            redirect("pet_form.php");
        }
    } catch(PDOException $e) {
        die("Error verifying owner: " . $e->getMessage());
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $owner_id = cleanInput($_POST['owner_id']);
    $name = cleanInput($_POST['name']);
    $breed = cleanInput($_POST['breed']);
    $age = !empty($_POST['age']) ? cleanInput($_POST['age']) : null;
    $gender = cleanInput($_POST['gender']);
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
    
    // Validate input
    if (empty($name) || empty($owner_id)) {
        $error_message = "Please fill all required fields";
    } else {
        try {
            // Handle photo upload
            $photo_name = $current_photo; // Default to current photo for edit mode
            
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
                        // If updating and had previous photo, delete the old one
                        if ($is_edit_mode && !empty($current_photo) && $current_photo != 'default_pet.jpg' && file_exists($upload_dir . $current_photo)) {
                            unlink($upload_dir . $current_photo);
                        }
                    } else {
                        $error_message = "Failed to upload photo";
                        $photo_name = $current_photo; // Keep current photo on error
                    }
                } else {
                    $error_message = "Invalid file type. Allowed: jpg, jpeg, png, gif";
                }
            }
            
            if (empty($error_message)) {
                if ($is_edit_mode) {
                    // Update existing pet
                    $stmt = $conn->prepare("UPDATE pets SET 
                                           owner_id = :owner_id,
                                           name = :name,
                                           breed = :breed,
                                           age = :age,
                                           gender = :gender,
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
                                           WHERE id = :id");
                    
                    $stmt->bindParam(':id', $pet_id);
                } else {
                    // Create new pet with QR code
                    $qr_code = generateQRId();
                    
                    $stmt = $conn->prepare("INSERT INTO pets (
                                           owner_id, name, breed, age, gender, photo,
                                           allergies, medical_conditions, medications,
                                           personality_badge, fun_fact, likes, dislikes,
                                           mood_emoji, reward_message, is_qr_active, qr_code)
                                           VALUES (
                                           :owner_id, :name, :breed, :age, :gender, :photo,
                                           :allergies, :medical_conditions, :medications,
                                           :personality_badge, :fun_fact, :likes, :dislikes,
                                           :mood_emoji, :reward_message, :is_qr_active, :qr_code)");
                    
                    $stmt->bindParam(':qr_code', $qr_code);
                }
                
                $stmt->bindParam(':owner_id', $owner_id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':breed', $breed);
                $stmt->bindParam(':age', $age);
                $stmt->bindParam(':gender', $gender);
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
                
                $stmt->execute();
                
                if (!$is_edit_mode) {
                    $pet_id = $conn->lastInsertId();
                }
                
                $_SESSION['success_message'] = ($is_edit_mode ? "Pet updated" : "Pet added") . " successfully";
                
                // Generate QR code if new pet
                if (!$is_edit_mode) {
                    redirect("generate_qr.php?id=" . $pet_id);
                } else {
                    redirect("manage_pets.php");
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
    <title><?php echo $is_edit_mode ? 'Edit' : 'Add'; ?> Pet | Pet Collar System</title>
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
                <li class="<?php echo !$is_edit_mode ? 'active' : ''; ?>"><a href="pet_form.php">Add Pet</a></li>
                <li class="logout"><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Admin Content -->
        <div class="admin-content">
            <h1><?php echo $is_edit_mode ? 'Edit' : 'Add'; ?> Pet</h1>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['new_password'])): ?>
                <div class="success-message" style="margin-bottom: 20px;">
                    <strong>Owner created successfully!</strong><br>
                    Initial password for owner: <span style="font-family: monospace; background: #eee; padding: 3px 5px; border-radius: 3px;"><?php echo $_SESSION['new_password']; ?></span><br>
                    Please note this password down - you won't be able to see it again.
                </div>
                <?php unset($_SESSION['new_password']); ?>
            <?php endif; ?>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . ($is_edit_mode ? '?id=' . $pet_id : '')); ?>" class="form-container" enctype="multipart/form-data">
                <div class="form-section">
                    <h3>Basic Information</h3>
                    
                    <div class="form-group">
                        <label for="owner_id">Owner: <span class="required">*</span></label>
                        <select id="owner_id" name="owner_id" required>
                            <option value="">-- Select Owner --</option>
                            <?php foreach ($owners as $owner): ?>
                                <option value="<?php echo $owner['id']; ?>" <?php echo ($owner_id == $owner['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($owners)): ?>
                            <span class="form-hint">No owners found. <a href="owner_form.php">Add an owner first</a>.</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="name">Pet Name: <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="breed">Breed:</label>
                            <input type="text" id="breed" name="breed" value="<?php echo htmlspecialchars($breed); ?>">
                        </div>
                        
                        <div class="form-group half">
                            <label for="age">Age (years):</label>
                            <input type="number" id="age" name="age" value="<?php echo htmlspecialchars($age); ?>" min="0" max="30">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender:</label>
                        <select id="gender" name="gender">
                            <option value="Male" <?php echo ($gender == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($gender == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Unknown" <?php echo ($gender == 'Unknown' || $gender == '') ? 'selected' : ''; ?>>Unknown</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="photo">Photo:</label>
                        <?php if ($is_edit_mode && !empty($current_photo)): ?>
                            <div class="current-photo">
                                <img src="../assets/images/<?php echo $current_photo; ?>" alt="Current Photo">
                                <span>Current Photo</span>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="photo" name="photo">
                        <span class="form-hint">Recommended size: 500x500 pixels. Max 2MB.</span>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Medical Information</h3>
                    
                    <div class="form-group">
                        <label for="allergies">Allergies:</label>
                        <textarea id="allergies" name="allergies" rows="2"><?php echo htmlspecialchars($allergies); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="medical_conditions">Medical Conditions:</label>
                        <textarea id="medical_conditions" name="medical_conditions" rows="2"><?php echo htmlspecialchars($medical_conditions); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="medications">Medications:</label>
                        <textarea id="medications" name="medications" rows="2"><?php echo htmlspecialchars($medications); ?></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Fun & Engaging Features</h3>
                    
                    <div class="form-group">
                        <label for="personality_badge">Personality Badge:</label>
                        <input type="text" id="personality_badge" name="personality_badge" value="<?php echo htmlspecialchars($personality_badge); ?>" placeholder="e.g. Playful, Shy, Adventurous">
                    </div>
                    
                    <div class="form-group">
                        <label for="fun_fact">Fun Fact:</label>
                        <textarea id="fun_fact" name="fun_fact" rows="2"><?php echo htmlspecialchars($fun_fact); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="likes">Likes:</label>
                            <textarea id="likes" name="likes" rows="2"><?php echo htmlspecialchars($likes); ?></textarea>
                        </div>
                        
                        <div class="form-group half">
                            <label for="dislikes">Dislikes:</label>
                            <textarea id="dislikes" name="dislikes" rows="2"><?php echo htmlspecialchars($dislikes); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="mood_emoji">Pet Mood Emoji:</label>
                        <select id="mood_emoji" name="mood_emoji">
                            <option value="😎" <?php echo ($mood_emoji == '😎') ? 'selected' : ''; ?>>😎 Cool</option>
                            <option value="🐾" <?php echo ($mood_emoji == '🐾') ? 'selected' : ''; ?>>🐾 Playful</option>
                            <option value="😢" <?php echo ($mood_emoji == '😢') ? 'selected' : ''; ?>>😢 Sad</option>
                            <option value="🐕" <?php echo ($mood_emoji == '🐕') ? 'selected' : ''; ?>>🐕 Happy</option>
                            <option value="😴" <?php echo ($mood_emoji == '😴') ? 'selected' : ''; ?>>😴 Sleepy</option>
                            <option value="🥰" <?php echo ($mood_emoji == '🥰') ? 'selected' : ''; ?>>🥰 Loving</option>
                            <option value="🤪" <?php echo ($mood_emoji == '🤪') ? 'selected' : ''; ?>>🤪 Silly</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="reward_message">Reward Message:</label>
                        <input type="text" id="reward_message" name="reward_message" value="<?php echo htmlspecialchars($reward_message); ?>" placeholder="e.g. Reward if found!">
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>QR Code Status</h3>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="is_qr_active" name="is_qr_active" value="1" <?php echo $is_qr_active ? 'checked' : ''; ?>>
                        <label for="is_qr_active">QR Code is active</label>
                        <span class="form-hint">Uncheck to disable QR code if pet is lost/stolen</span>
                    </div>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><?php echo $is_edit_mode ? 'Update' : 'Add'; ?> Pet</button>
                    <a href="manage_pets.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>