<?php
header("Content-Type: application/json");
include "dbcon.php";

if (!isset($_POST['qr_id']) || !isset($_POST['deduct'])) {
    echo json_encode(["status"=>"error","message"=>"Missing required fields"]);
    exit;
}

$userID = $_POST['qr_id'];
$deduct = intval($_POST['deduct']);

if ($deduct < 5 || $deduct > 10) {
    echo json_encode(["status"=>"error","message"=>"Invalid deduction amount"]);
    exit;
}

// Fetch points
$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id=?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode(["status"=>"error","message"=>"User not found"]);
    exit;
}

$user = $res->fetch_assoc();
$current = (int)$user['points_total'];

if ($current < $deduct) {
    echo json_encode(["status"=>"error","message"=>"Not enough points"]);
    exit;
}

// Deduct
$conn->begin_transaction();
try {
    $stmt = $conn->prepare("UPDATE users SET points_total = points_total - ? WHERE user_unique_id=?");
    $stmt->bind_param("is", $deduct, $userID);
    $stmt->execute();
    $stmt->close();

    // Log
    $neg = -$deduct;
    $desc = "Prize Redeemed";
    $src = "Machine";

    $stmt = $conn->prepare(
        "INSERT INTO transactions (user_unique_id, points_added, description, source, created_at)
         VALUES (?, ?, ?, ?, NOW())"
    );
    $stmt->bind_param("siss", $userID, $neg, $desc, $src);
    $stmt->execute();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "deducted" => $deduct,
        "new_points" => $current - $deduct
    ]);

} catch(Exception $e) {
    $conn->rollback();
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
