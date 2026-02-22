<?php
// ==========================================
// DATABASE CONNECTION SETTINGS
// ==========================================

// Define the database connection parameters

$host = "127.0.0.1";      // Server host (usually 'localhost' or '127.0.0.1')
$user = "root";           // Database username (default for local servers like XAMPP is 'root')
$pass = "";               // Database password (default is usually empty)
$dbname = "dpm_system";   // The exact name of your database

// ==========================================
// ESTABLISH CONNECTION
// ==========================================

// Create a new MySQL connection using the parameters defined above


$conn = new mysqli($host, $user, $pass, $dbname);

// Check if there are any errors during the connection process
if ($conn->connect_error) {
    
    // If the connection fails, stop running the script and show the error message

    die("Connection failed: " . $conn->connect_error);
}
?>