<?php
header("Content-Type: application/json; charset=UTF-8");
include "dbcon.php";

// ----------------------
// Read JSON Input
// ----------------------
$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON"
    ]);
    exit;
}

// ----------------------
// Required fields
// ----------------------
if (!isset($data["user_unique_id"]) || !isset($data["points_added"])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields"
    ]);
    exit;
}

// ----------------------
// Sanitize + Normalize QR Input
// ----------------------
function clean_input($str) {
    if (!is_string($str)) return "";
    $str = trim($str);

    // remove invisible unicode characters
    $str = preg_replace('/[\x00-\x1F\x7F]/u', '', $str);

    // normalize accented/unicode chars → basic ASCII
    $str = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $str);

    return $str;
}

$userID      = clean_input($data["user_unique_id"]);
$pointsAdded = intval($data["points_added"]);
$description = clean_input($data["description"] ?? "Unknown");
$source      = clean_input($data["source"] ?? "ESP32");

if ($userID === "") {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid or empty QR ID"
    ]);
    exit;
}

// ----------------------
// Fetch user's current points
// ----------------------
$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id = ?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {

    echo json_encode([
        "status" => "error",
        "message" => "User not found",
        "received_id" => $userID  // ⭐ For debugging
    ]);
    exit;
}

$user = $res->fetch_assoc();
$currentPoints = intval($user["points_total"]);

// ----------------------
// Handle Deductions (Claim)
// ----------------------
if ($pointsAdded < 0) {

    $deduction = abs($pointsAdded);

    // LIMIT deduction to 20
    if ($deduction > 20) {
        $deduction = 20;
        $pointsAdded = -20;
    }

    // Check if user has enough points
    if ($currentPoints < $deduction) {
        echo json_encode([
            "status" => "error",
            "message" => "Not enough points",
            "current_points" => $currentPoints,
            "required" => $deduction
        ]);
        exit;
    }
}

// ----------------------
// Apply the transaction
// ----------------------
$conn->begin_transaction();

try {
    // Update user's points
    $stmt = $conn->prepare("
        UPDATE users
        SET points_total = points_total + ?
        WHERE user_unique_id = ?
    ");
    $stmt->bind_param("is", $pointsAdded, $userID);
    $stmt->execute();
    $stmt->close();

    // Transaction log
    $stmt = $conn->prepare("
        INSERT INTO transactions
        (user_unique_id, points_added, description, source, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("siss", $userID, $pointsAdded, $description, $source);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        "status"        => "success",
        "mode"          => ($pointsAdded < 0 ? "claim" : "deposit"),
        "points_change" => $pointsAdded,
        "new_total"     => $currentPoints + $pointsAdded
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Database error",
        "error"   => $e->getMessage()
    ]);
}

?>
