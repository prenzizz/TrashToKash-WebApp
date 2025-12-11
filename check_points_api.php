<?php
header("Content-Type: application/json");
include "dbcon.php";

if (!isset($_POST['qr_id'])) {
    echo json_encode(["status" => "error", "message" => "Missing qr_id"]);
    exit;
}

$userID = $_POST['qr_id'];

// Fetch user points
$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id=?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode(["status" => "error", "message" => "QR not found"]);
    exit;
}

$user = $res->fetch_assoc();
$current = (int)$user['points_total'];

// ❌ No points = not eligible
if ($current < 1) {
    echo json_encode([
        "status" => "not_eligible",
        "reason" => "No points available",
        "points_total" => $current
    ]);
    exit;
}

// ✔ New rules: 1–20 points = exact deduction & same swings
if ($current >= 5 && $current <= 10) {
    $deduct = $current;  // e.g. 7 points = deduct 7
    $swings = $current;  // servo swings equal to points
}

// ✔ Above 20 points → always deduct 20 only
else if ($current > 10) {
    $deduct = 10;
    $swings = 10;
}

echo json_encode([
    "status" => "eligible",
    "points_total" => $current,
    "deduct" => $deduct,
    "swings" => $swings
]);
?>
