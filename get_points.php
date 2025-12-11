<?php
header("Content-Type: application/json");
require "dbcon.php";

if (!isset($_GET['id'])) {
    echo json_encode(["status" => "error", "message" => "Missing ID"]);
    exit;
}

$userID = $_GET['id'];

$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id=?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$row = $res->fetch_assoc();

echo json_encode([
    "status" => "success",
    "user_id" => $userID,
    "points_total" => (int)$row["points_total"]
]);
?>
