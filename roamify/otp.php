<?php
// ============================================
// otp.php — Send & Verify OTP
// Called via fetch() from sample.html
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
// ACTION: send_otp
// -----------------------------------------------
if ($action === 'send_otp') {

    // Generate 6-digit OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

    // Delete previous OTPs for this phone
    $del = mysqli_prepare($conn, "DELETE FROM otp_logs WHERE phone = ?");
    mysqli_stmt_bind_param($del, "s", $phone);
    mysqli_stmt_execute($del);

    // Save new OTP
    $stmt = mysqli_prepare($conn, "INSERT INTO otp_logs (phone, otp_code) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $phone, $otp);
    mysqli_stmt_execute($stmt);

    // NOTE: In production, integrate an SMS API (e.g. Twilio, MSG91) here to send $otp to $phone.
    // For now we return the OTP in the response for local testing only.

    echo json_encode([
        "success" => true,
        "message" => "OTP sent successfully.",
        "otp"     => $otp   // ⚠️ REMOVE THIS LINE IN PRODUCTION
    ]);

// -----------------------------------------------
// ACTION: verify_otp
// -----------------------------------------------
} elseif ($action === 'verify_otp') {

    $user_otp = trim($_POST['otp'] ?? '');

    // Find the latest unverified OTP for this phone (within 15 minutes)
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

    if ($row['otp_code'] === $user_otp) {
        // Mark as verified
        $upd = mysqli_prepare($conn, "UPDATE otp_logs SET is_verified = 1 WHERE id = ?");
        mysqli_stmt_bind_param($upd, "i", $row['id']);
        mysqli_stmt_execute($upd);

        echo json_encode(["success" => true, "message" => "OTP verified successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid OTP. Please try again."]);
    }

} else {
    echo json_encode(["success" => false, "message" => "Invalid action."]);
}

mysqli_close($conn);
?>
