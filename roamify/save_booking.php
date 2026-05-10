<?php
// ============================================
// save_booking.php — Save Booking to DB
// Called via fetch() from sample.html
// ============================================

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "db.php";

// Get POST data
$name        = trim($_POST['name']        ?? '');
$phone       = trim($_POST['phone']       ?? '');
$destination = trim($_POST['destination'] ?? '');
$num_people  = intval($_POST['num_people'] ?? 0);
$travel_date = $_POST['travel_date'];

// Basic validation
if (empty($name) || empty($phone) || empty($destination) || $num_people <= 0) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    echo json_encode(["success" => false, "message" => "Enter a valid 10-digit phone number."]);
    exit;
}

// Insert booking
$stmt = mysqli_prepare($conn, 
    "INSERT INTO bookings (name, phone, destination, num_people) VALUES (?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "sssi", $name, $phone, $destination, $num_people);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true,
        "message" => "Booking saved successfully!",
        "booking_id" => mysqli_insert_id($conn)
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to save booking."]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
