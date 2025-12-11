<?php
include "dbcon.php"; // your database connection
session_start();

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $phone = trim($_POST["phone"]);

    if (!empty($phone)) {

    // Input Validation
    if (!preg_match('/^[0-9]+$/', $phone)) {
        $error = "Phone number must contain numbers only.";
    }
    elseif (substr($phone, 0, 2) !== "09") {
        $error = "Please Enter a Registered Number.";
    }
    elseif (strlen($phone) != 11) {
        $error = "Phone number must be exactly 11 digits.";
    }
    else {

        // --- 1. CHECK IF PHONE ALREADY EXISTS ---
        $stmt = $conn->prepare("SELECT user_unique_id FROM users WHERE phone_number = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        // If user already exists → Login
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Store the existing unique ID for verification and login (Scenario B)
            $_SESSION["user_id"] = $user["user_unique_id"]; 
            // Store the phone number being used for verification in otp.php
            $_SESSION["temp_phone"] = $phone; 

            // TODO: Send OTP via hardware/SMS gateway here

            header("Location: otp.php");
            exit();
        }

        // --- NEW USER → TEMPORARY REGISTRATION (Store data in session) ---
        
        // Generate random username (Must be unique/non-guessable)
        function generateUsername() {
            $adjectives = ["Green", "Swift", "Silent", "Mighty", "Bright"];
            $nouns = ["Eagle", "Tiger", "Falcon", "Wolf", "Panther"];
            return $adjectives[array_rand($adjectives)] . $nouns[array_rand($nouns)] . rand(100,999);
        }

        // Generate unique ID (Use cryptographically secure method)
        function generateUserID() {
            return bin2hex(random_bytes(10)); // Generates 20 hex characters
        }

        $username = generateUsername();
        $uniqueID = generateUserID();
        $qrData = $uniqueID; 

        // --- Store ALL registration data temporarily in the session (Scenario A) ---
        $_SESSION["temp_phone"] = $phone;
        $_SESSION["temp_username"] = $username;
        $_SESSION["temp_unique_id"] = $uniqueID;
        $_SESSION["temp_qr_data"] = $qrData;

        // TODO: Send OTP via hardware/SMS gateway here

        // Redirect to OTP page for verification
        header("Location: otp.php");
        exit();
    }

} else {
    $error = "Please enter a valid phone number.";
}
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrashToKash - Login</title>

<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        background: #a8d9d6;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    .container {
        text-align: center;
        width: 90%;
        max-width: 350px;
        margin-top: -5%;
    }

    .logo {
        font-size: 32px;
        margin-bottom: 40px;
        color: #35524a;
        font-weight: bold;
        font-family: "Segoe Script", cursive;
    }

    .login-box {
        background: #74b5b4;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0px 2px 5px rgba(0,0,0,0.2);
    }

    h2 {
        margin-top: 0;
        margin-bottom: 20px;
        color: #16352f;
    }

    .input-field {
        width: 90%;
        padding: 12px;
        font-size: 15px;
        border-radius: 10px;
        border: none;
        outline: none;
        margin-bottom: 15px;
        background: #cbe3e2;
    }

    .btn {
        background: #1e3b36;
        padding: 10px 30px;
        color: white;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        font-size: 16px;
    }
    .btn:hover {
        opacity: 0.9;
    }
    .phone h5{
        text-align: left;
        margin-bottom: -1%;
    }

    .error {
        color: darkred;
        margin-bottom: 10px;
        font-size: 14px;
    }
</style>
</head>

<body>
<div class="container">
    <div class="logo">TrashToKash</div>

    <div class="login-box">
        <h2>Register/Log in</h2>

        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

        <form method="POST" action="">
            <div class="phone">
            <h5>Phone Number</h5><br>
            <input type="text" name="phone" class="input-field" placeholder="Enter phone number" value="<?php echo htmlspecialchars($phone ?? ''); ?>">

            <button type="submit" class="btn">Log In</button>
        </form>
    </div>
</div>
</body>
</html>