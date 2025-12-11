<?php
header("Content-Type: application/json");
require "dbcon.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["user_unique_id"]) || !isset($data["points_added"])) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON"]);
    exit;
}

$userID = $data["user_unique_id"];
$points = (int)$data["points_added"];   // positive only
$desc   = $data["description"] ?? "Bottle Deposit";
$source = "ESP32";

// Log transaction
$stmt = $conn->prepare("INSERT INTO transactions (user_unique_id, points_added, description, source) VALUES (?, ?, ?, ?)");
$stmt->bind_param("siss", $userID, $points, $desc, $source);
$stmt->execute();

// Update total points
$stmt = $conn->prepare("UPDATE users SET points_total = points_total + ? WHERE user_unique_id = ?");
$stmt->bind_param("is", $points, $userID);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Points added"]);
} else {
    echo json_encode(["status" => "error", "message" => "Database update failed"]);
}
?>
