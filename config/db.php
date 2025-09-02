<?php
// Database configuration
$host = 'localhost';
$dbname = 'pet_collar_system';
$username = 'root'; // Default XAMPP username
$password = ''; // Default XAMPP password is empty

// Create connection
try {
    // Set PDO options for better error handling
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // Use real prepared statements
    ];
    
    // Test if the database exists first
    $dbExists = false;
    try {
        // Connect without specifying the database first
        $testConn = new PDO("mysql:host=$host", $username, $password, $options);
        
        // Check if database exists
        $checkDb = $testConn->query("SHOW DATABASES LIKE '$dbname'");
        if ($checkDb->rowCount() == 0) {
            // Database doesn't exist, try to create it
            $testConn->exec("CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            error_log("Database '$dbname' was created automatically");
        } else {
            $dbExists = true;
        }
        
        // Close test connection
        $testConn = null;
    } catch (PDOException $e) {
        // Just log the error but continue trying to connect to the specific database
        error_log("Pre-connection check failed: " . $e->getMessage());
    }
    
    // Now connect to the specific database
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password, $options);
    
    // Check if admin table exists
    $tablesExist = true;
    try {
        $checkAdminTable = $conn->query("SHOW TABLES LIKE 'admin'");
        if ($checkAdminTable->rowCount() == 0) {
            $tablesExist = false;
            error_log("Admin table doesn't exist. Database setup may be incomplete.");
        }
        
        $checkOwnersTable = $conn->query("SHOW TABLES LIKE 'owners'");
        if ($checkOwnersTable->rowCount() == 0) {
            $tablesExist = false;
            error_log("Owners table doesn't exist. Database setup may be incomplete.");
        }
        
        $checkPetsTable = $conn->query("SHOW TABLES LIKE 'pets'");
        if ($checkPetsTable->rowCount() == 0) {
            $tablesExist = false;
            error_log("Pets table doesn't exist. Database setup may be incomplete.");
        }
        
        if (!$tablesExist) {
            error_log("Database tables are missing. Please run the database setup SQL script.");
        }
    } catch (PDOException $e) {
        error_log("Table check failed: " . $e->getMessage());
    }
    
} catch(PDOException $e) {
    // Log detailed connection error
    error_log("Database connection failed: " . $e->getMessage() . " (Error code: " . $e->getCode() . ")");
    
    // Create a more user-friendly message based on the error
    $errorMessage = "Database connection failed. ";
    
    switch($e->getCode()) {
        case 1049: // Unknown database
            $errorMessage .= "The database '$dbname' does not exist. Please create it first.";
            break;
        case 1045: // Access denied
            $errorMessage .= "Access denied. Please check your database username and password.";
            break;
        case 2002: // Server not running
            $errorMessage .= "Could not connect to database server. Please check if MySQL is running.";
            break;
        default:
            $errorMessage .= "Error: " . $e->getMessage();
    }
    
    die($errorMessage);
}

// Helper functions
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Session handling
session_start();

// Function to check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Function to check if owner is logged in
function isOwnerLoggedIn() {
    return isset($_SESSION['owner_id']);
}

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Generate unique QR code ID
function generateQRId() {
    return uniqid('pet_', true);
}