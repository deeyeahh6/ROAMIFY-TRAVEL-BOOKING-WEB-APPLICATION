<?php
// ============================================
// db.php — Database Connection
// Place this file in your project root
// ============================================

$host     = "localhost";
$user     = "root";        // Default phpMyAdmin user
$password = "";            // Default phpMyAdmin password (empty)
$database = "roamify_db";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed: " . mysqli_connect_error()
    ]));
}
?>
