<?php
require_once '../config/db.php';

// Check if pet ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid QR code. Please try again.");
}

$pet_id = $_GET['id'];

// Fetch pet data
try {
    $stmt = $conn->prepare("SELECT p.*, o.first_name, o.last_name, o.phone, o.email 
                           FROM pets p 
                           JOIN owners o ON p.owner_id = o.id 
                           WHERE p.id = :id");
    $stmt->bindParam(':id', $pet_id);
    $stmt->execute();
    
    if ($stmt->rowCount() != 1) {
        die("Pet not found. This QR code may be invalid.");
    }
    
    $pet = $stmt->fetch();
    
    // Check if QR is active
    if (!$pet['is_qr_active']) {
        die("This QR code has been temporarily disabled by the pet owner.");
    }
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Handle message submission
$message_success = false;
$message_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'send_message') {
    $finder_name = cleanInput($_POST['finder_name']);
    $finder_contact = cleanInput($_POST['finder_contact']);
    $message = cleanInput($_POST['message']);
    
    // Validate input
    if (empty($message)) {
        $message_error = "Message is required";
    } else {
        try {
            // Handle image upload if provided
            $image_filename = null;
            
            if (!empty($_FILES['finder_image']['name'])) {
                $upload_dir = '../assets/images/found/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $temp_name = $_FILES['finder_image']['tmp_name'];
                $original_name = $_FILES['finder_image']['name'];
                $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                
                // Check file extension
                $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
                if (in_array($file_ext, $allowed_ext)) {
                    // Generate unique filename
                    $image_filename = 'found_' . time() . '_' . uniqid() . '.' . $file_ext;
                    $upload_path = $upload_dir . $image_filename;
                    
                    // Move uploaded file
                    if (!move_uploaded_file($temp_name, $upload_path)) {
                        $image_filename = null;
                    }
                }
            }
            
            // Insert message into database
            $stmt = $conn->prepare("INSERT INTO finder_messages (pet_id, finder_name, finder_contact, message, image) 
                                   VALUES (:pet_id, :finder_name, :finder_contact, :message, :image)");
            
            $stmt->bindParam(':pet_id', $pet_id);
            $stmt->bindParam(':finder_name', $finder_name);
            $stmt->bindParam(':finder_contact', $finder_contact);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':image', $image_filename);
            
            $stmt->execute();
            
            // Send email to owner
            $to = $pet['email'];
            $subject = "Message regarding your pet " . $pet['name'];
            
            $body = "Someone has sent a message about your pet " . $pet['name'] . ".\n\n";
            $body .= "From: " . ($finder_name ? $finder_name : "Anonymous") . "\n";
            $body .= "Contact: " . ($finder_contact ? $finder_contact : "Not provided") . "\n\n";
            $body .= "Message:\n" . $message . "\n\n";
            
            if ($image_filename) {
                $body .= "They have also uploaded a photo. You can view it by logging into your account.\n\n";
            }
            
            $body .= "You can login to your account to view all messages and manage your pet's information.\n";
            $body .= "Pet Collar System";
            
            $headers = "From: noreply@petcollar.com\r\n";
            
            mail($to, $subject, $body, $headers);
            
            $message_success = true;
        } catch(PDOException $e) {
            $message_error = "Error sending message: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pet['name']); ?> | Pet Collar System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="pet-container">
        <div class="pet-header">
            <h1><?php echo htmlspecialchars($pet['name']); ?></h1>
            <?php if (!empty($pet['mood_emoji'])): ?>
                <div class="pet-mood"><?php echo $pet['mood_emoji']; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($pet['personality_badge'])): ?>
                <div class="personality-badge">
                    <span><?php echo htmlspecialchars($pet['personality_badge']); ?></span>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="pet-profile">
            <div class="pet-photo-container">
                <?php if (!empty($pet['photo']) && file_exists('../assets/images/' . $pet['photo'])): ?>
                    <img src="../assets/images/<?php echo $pet['photo']; ?>" alt="<?php echo htmlspecialchars($pet['name']); ?>" class="pet-photo">
                <?php else: ?>
                    <img src="../assets/images/default_pet.jpg" alt="Default" class="pet-photo">
                <?php endif; ?>
                
                <?php if (!empty($pet['reward_message'])): ?>
                    <div class="reward-message">
                        <i class="fas fa-gift"></i> <?php echo htmlspecialchars($pet['reward_message']); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="pet-details">
                <div class="details-section">
                    <h2>About Me</h2>
                    <table class="details-table">
                        <tr>
                            <th><i class="fas fa-paw"></i> Breed:</th>
                            <td><?php echo !empty($pet['breed']) ? htmlspecialchars($pet['breed']) : 'Not specified'; ?></td>
                        </tr>
                        <?php if (!empty($pet['age'])): ?>
                            <tr>
                                <th><i class="fas fa-birthday-cake"></i> Age:</th>
                                <td><?php echo htmlspecialchars($pet['age']); ?> years</td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($pet['gender']) && $pet['gender'] != 'Unknown'): ?>
                            <tr>
                                <th><i class="fas fa-venus-mars"></i> Gender:</th>
                                <td><?php echo htmlspecialchars($pet['gender']); ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
                
                <div class="details-section">
                    <h2>Contact My Owner</h2>
                    <p class="owner-name"><?php echo htmlspecialchars($pet['first_name'] . ' ' . $pet['last_name']); ?></p>
                    
                    <div class="contact-actions">
                        <a href="tel:<?php echo htmlspecialchars($pet['phone']); ?>" class="action-button call-action">
                            <i class="fas fa-phone-alt"></i> Call Owner
                        </a>
                        <button class="action-button message-action" id="showMessageForm">
                            <i class="fas fa-comment"></i> Send Message
                        </button>
                    </div>
                </div>
                
                <?php if (!empty($pet['allergies']) || !empty($pet['medical_conditions']) || !empty($pet['medications'])): ?>
                    <div class="details-section medical-section">
                        <h2>Medical Information</h2>
                        <?php if (!empty($pet['allergies'])): ?>
                            <div class="medical-item">
                                <h3><i class="fas fa-exclamation-triangle"></i> Allergies:</h3>
                                <p><?php echo htmlspecialchars($pet['allergies']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($pet['medical_conditions'])): ?>
                            <div class="medical-item">
                                <h3><i class="fas fa-heartbeat"></i> Medical Conditions:</h3>
                                <p><?php echo htmlspecialchars($pet['medical_conditions']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($pet['medications'])): ?>
                            <div class="medical-item">
                                <h3><i class="fas fa-pills"></i> Medications:</h3>
                                <p><?php echo htmlspecialchars($pet['medications']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($pet['fun_fact']) || !empty($pet['likes']) || !empty($pet['dislikes'])): ?>
                    <div class="details-section fun-section">
                        <h2>Fun Details</h2>
                        
                        <?php if (!empty($pet['fun_fact'])): ?>
                            <div class="fun-item">
                                <h3><i class="fas fa-star"></i> Fun Fact:</h3>
                                <p><?php echo htmlspecialchars($pet['fun_fact']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="likes-dislikes">
                            <?php if (!empty($pet['likes'])): ?>
                                <div class="like-item">
                                    <h3><i class="fas fa-thumbs-up"></i> Likes:</h3>
                                    <p><?php echo htmlspecialchars($pet['likes']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($pet['dislikes'])): ?>
                                <div class="dislike-item">
                                    <h3><i class="fas fa-thumbs-down"></i> Dislikes:</h3>
                                    <p><?php echo htmlspecialchars($pet['dislikes']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Message Form Modal -->
        <div class="message-modal" id="messageModal">
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <h2>Send Message to <?php echo htmlspecialchars($pet['name']); ?>'s Owner</h2>
                
                <?php if ($message_success): ?>
                    <div class="success-message">
                        <p>Your message has been sent to the pet owner!</p>
                        <p>Thank you for helping reunite <?php echo htmlspecialchars($pet['name']); ?> with their family.</p>
                    </div>
                <?php else: ?>
                    <?php if (!empty($message_error)): ?>
                        <div class="error-message"><?php echo $message_error; ?></div>
                    <?php endif; ?>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . '?id=' . $pet_id); ?>" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="send_message">
                        
                        <div class="form-group">
                            <label for="finder_name">Your Name (optional):</label>
                            <input type="text" id="finder_name" name="finder_name">
                        </div>
                        
                        <div class="form-group">
                            <label for="finder_contact">Your Contact Info (optional):</label>
                            <input type="text" id="finder_contact" name="finder_contact" placeholder="Phone or email">
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Message: <span class="required">*</span></label>
                            <textarea id="message" name="message" rows="4" required placeholder="Describe where and when you found the pet, their condition, etc."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="finder_image">Upload a Photo (optional):</label>
                            <input type="file" id="finder_image" name="finder_image" accept="image/*">
                            <span class="form-hint">You can upload a photo of where you found the pet.</span>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">Send Message</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="pet-footer">
            <p>This QR code is part of the Pet Collar System</p>
            <p>Scan the QR code to quickly access this page if needed</p>
        </div>
    </div>
    
    <script>
        // Modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('messageModal');
            const btn = document.getElementById('showMessageForm');
            const closeBtn = document.querySelector('.close-modal');
            
            if (btn && modal) {
                btn.onclick = function() {
                    modal.style.display = "block";
                }
            }
            
            if (closeBtn && modal) {
                closeBtn.onclick = function() {
                    modal.style.display = "none";
                }
            }
            
            // Close modal when clicking outside
            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            }
            
            <?php if ($message_success || !empty($message_error)): ?>
                // Show modal if there was a submission
                if (modal) {
                    modal.style.display = "block";
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>