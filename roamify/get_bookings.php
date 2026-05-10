<?php
// ============================================
// get_bookings.php — Fetch Bookings by Phone
// Called via fetch() from mytrips.html
// ============================================

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "db.php";

$action = $_POST['action'] ?? '';
$phone  = trim($_POST['phone'] ?? '');

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    echo json_encode(["success" => false, "message" => "Invalid phone number."]);
    exit;
}

// -----------------------------------------------
// ACTION: send_otp  (reuse same otp_logs table)
// -----------------------------------------------
if ($action === 'send_otp') {

    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

    $del = mysqli_prepare($conn, "DELETE FROM otp_logs WHERE phone = ?");
    mysqli_stmt_bind_param($del, "s", $phone);
    mysqli_stmt_execute($del);

    $stmt = mysqli_prepare($conn, "INSERT INTO otp_logs (phone, otp_code) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $phone, $otp);
    mysqli_stmt_execute($stmt);

    // NOTE: Integrate SMS API (e.g. Twilio, MSG91) in production.
    echo json_encode([
        "success" => true,
        "message" => "OTP sent successfully.",
        "otp"     => $otp   // ⚠️ REMOVE IN PRODUCTION
    ]);

// -----------------------------------------------
// ACTION: verify_and_fetch
// Verify OTP then return all bookings for phone
// -----------------------------------------------
} elseif ($action === 'verify_and_fetch') {

    $user_otp = trim($_POST['otp'] ?? '');

    $stmt = mysqli_prepare($conn,
        "SELECT id, otp_code FROM otp_logs 
         WHERE phone = ? AND is_verified = 0 
         AND created_at >= NOW() - INTERVAL 15 MINUTE
         ORDER BY created_at DESC LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "s", $phone);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if (!$row) {
        echo json_encode(["success" => false, "message" => "OTP expired. Please request a new one."]);
        exit;
    }

    if ($row['otp_code'] !== $user_otp) {
        echo json_encode(["success" => false, "message" => "Invalid OTP. Please try again."]);
        exit;
    }

    // Mark OTP as verified
    $upd = mysqli_prepare($conn, "UPDATE otp_logs SET is_verified = 1 WHERE id = ?");
    mysqli_stmt_bind_param($upd, "i", $row['id']);
    mysqli_stmt_execute($upd);

    // Fetch all bookings for this phone
    $bstmt = mysqli_prepare($conn,
        "SELECT b.id, b.name, b.destination, b.num_people, b.booking_date, b.status,
                d.location, d.duration, d.tour_type, d.price_inr, d.image_path
         FROM bookings b
         LEFT JOIN destinations d ON UPPER(d.name) = UPPER(b.destination)
         WHERE b.phone = ?
         ORDER BY b.booking_date DESC"
    );
    mysqli_stmt_bind_param($bstmt, "s", $phone);
    mysqli_stmt_execute($bstmt);
    $bres = mysqli_stmt_get_result($bstmt);

    $bookings = [];
    while ($b = mysqli_fetch_assoc($bres)) {
        $bookings[] = $b;
    }

    echo json_encode([
        "success"  => true,
        "name"     => $bookings[0]['name'] ?? 'Traveller',
        "bookings" => $bookings
    ]);

} else {
    echo json_encode(["success" => false, "message" => "Invalid action."]);
}

mysqli_close($conn);
?>
