<?php
header("Content-Type: application/json");
require "dbcon.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["user_unique_id"]) || !isset($data["points_added"])) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON"]);
    exit;
}

$userID = $data["user_unique_id"];
$points = (int)$data["points_added"];  // negative value for deduction
$desc   = $data["description"] ?? "Claim Deduction";
$source = "ESP32";

// Get current user points
$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id=?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$row = $res->fetch_assoc();
$current = (int)$row["points_total"];

// Validate deduction
if ($points < 0 && $current < abs($points)) {
    echo json_encode(["status" => "error", "message" => "Not enough points"]);
    exit;
}

// Log transaction (can be negative or positive)
$stmt = $conn->prepare("INSERT INTO transactions (user_unique_id, points_added, description, source) VALUES (?, ?, ?, ?)");
$stmt->bind_param("siss", $userID, $points, $desc, $source);
$stmt->execute();

// Update user's point total
$stmt = $conn->prepare("UPDATE users SET points_total = points_total + ? WHERE user_unique_id=?");
$stmt->bind_param("is", $points, $userID);
$stmt->execute();

echo json_encode([
    "status" => "success",
    "message" => "Points updated",
    "new_total" => $current + $points
]);
?>
