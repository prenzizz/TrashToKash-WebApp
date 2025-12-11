<?php
header("Content-Type: application/json");
session_start();
include "dbcon.php";

// User must be logged in
if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in"
    ]);
    exit();
}

$userID = $_SESSION["user_id"];

// Fetch user's transaction history
$stmt = $conn->prepare("
    SELECT points_added, description, source, created_at 
    FROM transactions 
    WHERE user_unique_id = ?
    ORDER BY id DESC
    LIMIT 100
");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($t = $res->fetch_assoc()) {
    $rows[] = [
        "points" => (int)$t["points_added"],
        "description" => $t["description"],
        "source" => $t["source"],
        "created_at" => $t["created_at"]
    ];
}

echo json_encode([
    "success" => true,
    "transactions" => $rows
]);
