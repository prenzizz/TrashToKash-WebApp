<?php
// scanner.php — FINAL VERSION with Updated Deduction Rules
session_start();
header('Content-Type: text/html; charset=utf-8');

include "dbcon.php";

// ---------------------- CONFIG ----------------------
$DEFAULT_POINTS = 1;   // Points per scan
$ENABLE_SECRET = false;  // Set to false for no scanner key
$SCANNER_KEY = "unused_key";
// -----------------------------------------------------

function json_response($ok, $msg, $extra = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        "success" => $ok,
        "message" => $msg
    ], $extra));
    exit;
}

// Ensure transactions table exists
$conn->query("
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_unique_id VARCHAR(255) NOT NULL,
    points INT NOT NULL,
    scanner_id VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
");

// Ensure users.points exists
$check = $conn->query("SHOW COLUMNS FROM users LIKE 'points'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD points INT NOT NULL DEFAULT 0");
}

// ---------------------- API MODE (ESP32) ----------------------
$method = $_SERVER["REQUEST_METHOD"];
$req = $method === "POST" ? $_POST : $_GET;

$uid         = $req["uid"] ?? null;
$scanner_key = $req["scanner_key"] ?? null;
$amount      = isset($req["points"]) ? (int)$req["points"] : $DEFAULT_POINTS;
$scanner_id  = $req["scanner_id"] ?? "ESP32";

if ($uid !== null) {

    // Optional secret key
    if ($ENABLE_SECRET && $scanner_key !== $SCANNER_KEY) {
        json_response(false, "Unauthorized scanner.");
    }

    if (!preg_match("/^[0-9A-Za-z\-]{5,255}$/", $uid)) {
        json_response(false, "Invalid UID format.");
    }

    // Fetch user
    $stmt = $conn->prepare("SELECT random_username, points FROM users WHERE user_unique_id=?");
    $stmt->bind_param("s", $uid);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 0) {
        json_response(false, "User not found.");
    }

    $user = $res->fetch_assoc();
    $current = (int)$user["points"];
    $stmt->close();

    // ---------------------- DEDUCTION MODE ----------------------
    if ($amount < 0) {
        // apply your rule
        if ($current == 0) {
            $deduct = 0;
            $swings = 0;
        }
        else if ($current < 20) {
            $deduct = $current;
            $swings = $current;
        }
        else {
            $deduct = 20;
            $swings = 20;
        }

        $amount = -$deduct; // apply deduction
    }
    // ---------------------- ADD MODE ----------------------
    else {
        $swings = 0; // no servo movement for adding points
    }

    // Update points
    $update = $conn->prepare("UPDATE users SET points = points + ? WHERE user_unique_id=?");
    $update->bind_param("is", $amount, $uid);
    $update->execute();
    $update->close();

    // Log transaction
    $ins = $conn->prepare("INSERT INTO transactions (user_unique_id, points, scanner_id) VALUES (?, ?, ?)");
    $ins->bind_param("sis", $uid, $amount, $scanner_id);
    $ins->execute();
    $ins->close();

    // Fetch new balance
    $q = $conn->prepare("SELECT points FROM users WHERE user_unique_id=?");
    $q->bind_param("s", $uid);
    $q->execute();
    $new = $q->get_result()->fetch_assoc()["points"];
    $q->close();

    json_response(true, "Transaction successful.", [
        "uid"       => $uid,
        "username"  => $user["random_username"],
        "change"    => $amount,
        "new_total" => $new,
        "swings"    => $swings   // IMPORTANT FOR ESP32
    ]);
}

// ---------------------- WEB MODE ----------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Scanner — TrashToKash</title>
<style>
body { font-family: Arial; background:#f6fefe; margin:0; padding:20px; }
.box { background:white; padding:16px; border-radius:10px; box-shadow:0 2px 6px rgba(0,0,0,0.1); max-width:600px; margin:auto; }
label { font-weight:bold; margin-top:10px; display:block; }
input { width:100%; padding:10px; border-radius:6px; border:1px solid #ccd; }
button { padding:10px 16px; background:#0d4747; color:white; border:none; border-radius:8px; margin-top:10px; cursor:pointer; }
.tx { padding:8px; margin-top:8px; background:#eefdfc; border-radius:6px; }
</style>
</head>
<body>

<div class="box">
<h2>Manual Scanner</h2>

<form method="post">
    <label>User UID</label>
    <input type="text" name="uid" required>

    <label>Points (positive = add, negative = deduct)</label>
    <input type="number" name="points" value="1" required>

    <label>Scanner ID</label>
    <input type="text" name="scanner_id" placeholder="esp32-cam">

    <button type="submit">Submit</button>
</form>

<hr>

<h3>Recent Transactions</h3>
<?php
$tx = $conn->query("SELECT * FROM transactions ORDER BY id DESC LIMIT 10");
if ($tx->num_rows == 0) echo "<p>No transactions yet.</p>";
while ($t = $tx->fetch_assoc()) {
    echo "<div class='tx'><b>{$t['user_unique_id']}</b> — {$t['points']} pts<br><small>{$t['created_at']}</small></div>";
}
?>
</div>

</body>
</html>
