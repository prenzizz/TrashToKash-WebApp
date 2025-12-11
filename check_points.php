<?php
include "dbcon.php";

if (isset($_POST['qr_id'])) {

    $userID = $_POST['qr_id'];

    // Fetch current points
    $stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id = ?");
    $stmt->bind_param("s", $userID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        echo "<h3>❌ QR not found</h3>";
        echo "<a href='check_points.php'>Scan Again</a>";
        exit;
    }

    $user = $result->fetch_assoc();
    $currentPoints = (int)$user['points_total'];

    echo "<h2>User: " . htmlspecialchars($userID) . "</h2>";
    echo "<h3>Current Points: $currentPoints</h3><br>";

    // ❌ Not enough points
    if ($currentPoints < 5) {
        echo "<p>❌ Not enough points.</p>";
        echo "<br><a href='check_points.php'>Scan Another QR</a>";
        exit;
    }

    // ✔ NEW RULE: Deduct 1–20 ONLY based on points
    if ($currentPoints >= 10) {
        $deduct = 10;
    } else {
        $deduct = $currentPoints;  // deduct exact points (1–19)
    }

    $swings = $deduct; // servo moves same number of times

    echo "<p>Eligible for redemption!</p>";
    echo "<p><b>Deduction This Transaction:</b> $deduct points</p>";
    echo "<p><b>Servo Swings:</b> $swings</p><br>";

    echo "<form method='POST' action='deduct.php'>
            <input type='hidden' name='qr_id' value='" . htmlspecialchars($userID) . "'>
            <input type='hidden' name='deduct' value='" . $deduct . "'>
            <input type='hidden' name='swings' value='" . $swings . "'>
            <button type='submit'>Dispense Prize</button>
          </form>";

    echo "<br><a href='check_points.php'>Scan Another QR</a>";
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Check Points</title>
</head>
<body>
<h2>Scan QR to Check Points</h2>

<form method="POST">
    <input type="text" autofocus name="qr_id" />
</form>

</body>
</html>
