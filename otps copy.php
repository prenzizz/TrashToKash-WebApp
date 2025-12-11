<?php
include "dbcon.php"; // your database connection
session_start();

$error = "";

// Ensure a user flow started from register.php (must have a phone number to verify)
if (!isset($_SESSION["temp_phone"])) {
    header("Location: register.php");
    exit();
}

// NOTE: This is a PLACEHOLDER. Replace '123456' with the actual OTP verification 
// logic that checks against the code sent by your hardware/SMS system.
$correct_otp = '123456'; 


// Handle submitted OTP
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Combine 6 digits into one string
    // We check if 'otp' is set because of the HTML input array: name="otp[]"
    $otp = isset($_POST["otp"]) ? implode("", $_POST["otp"]) : ""; 

    if (strlen($otp) == 6) {

        // --- 1. OTP VALIDATION ---
        if ($otp === $correct_otp) { // Change this line for real verification

            // --- 2. SCENARIO A: NEW USER (Data exists in temp_unique_id) ---
            if (isset($_SESSION["temp_unique_id"])) {
                
                // Retrieve temporary data for final insertion (registration)
                $phone = $_SESSION["temp_phone"];
                $username = $_SESSION["temp_username"];
                $uniqueID = $_SESSION["temp_unique_id"];
                $qrData = $_SESSION["temp_qr_data"];

                // FINAL REGISTRATION: Insert data into the database
                $insert = $conn->prepare(
                    "INSERT INTO users (phone_number, random_username, user_unique_id, qr_code)
                     VALUES (?, ?, ?, ?)"
                );
                $insert->bind_param("ssss", $phone, $username, $uniqueID, $qrData);

                if ($insert->execute()) {
                    // Set the permanent session ID for login
                    $_SESSION["user_id"] = $uniqueID;
                    
                    // Clear temporary registration data
                    unset($_SESSION["temp_phone"]);
                    unset($_SESSION["temp_username"]);
                    unset($_SESSION["temp_unique_id"]);
                    unset($_SESSION["temp_qr_data"]);

                    // Redirect to the profile page
                    header("Location: user.php"); 
                    exit();
                } else {
                    $error = "Database error during final registration: " . $conn->error;
                }

            // --- 3. SCENARIO B: EXISTING USER (user_id already set from register.php) ---
            } elseif (isset($_SESSION["user_id"])) {
                
                // User is already in the database. OTP verification is the "login".
                
                // Clear temporary phone data
                unset($_SESSION["temp_phone"]);

                // Redirect to the profile page
                header("Location: home.php"); 
                exit();

            } else {
                 $error = "Session expired or invalid flow. Please start over.";
            }

        } else {
            $error = "Invalid OTP. Please try again.";
        }

    } else {
        $error = "Invalid OTP. Please enter all 6 digits.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrashToKash - OTP</title>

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
    }

    .logo {
        font-size: 32px;
        margin-bottom: 40px;
        color: #35524a;
        font-weight: bold;
        font-family: "Segoe Script", cursive;
    }

    .otp-box {
        background: #74b5b4;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0px 2px 5px rgba(0,0,0,0.2);
    }

    h2 {
        margin-top: 0;
        margin-bottom: 10px;
        color: #16352f;
    }

    .otp-inputs {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin: 20px 0;
    }

    .otp {
        width: 40px;
        height: 45px;
        text-align: center;
        font-size: 20px;
        border-radius: 10px;
        border: none;
        outline: none;
        background: #cbe3e2;
    }

    .btn {
        background: #1e3b36;
        width: 120px;
        padding: 10px;
        color: white;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        font-size: 16px;
    }

    .btn:hover { opacity: 0.9; }

    .error {
        color: darkred;
        font-size: 14px;
        margin-bottom: 10px;
    }
</style>

</head>
<body>

<div class="container">
    <div class="logo">TrashToKash</div>

    <div class="otp-box">
        <h2>OTP</h2>
        <p>Enter OTP sent by SMS to <?php echo htmlspecialchars($_SESSION["temp_phone"]); ?></p>

        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

        <form method="POST" action="">
            <div class="otp-inputs">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
                <input type="text" maxlength="1" class="otp" name="otp[]" required inputmode="numeric">
            </div>

            <button type="submit" class="btn">Log In</button>
        </form>
    </div>
</div>

<script>
// Auto move to next box and handle backspace
const inputs = document.querySelectorAll(".otp");

inputs.forEach((input, index) => {
    input.addEventListener("input", () => {
        // If a character is entered and it's not the last box, move focus forward
        if (input.value.length === 1 && index < inputs.length - 1) {
            inputs[index + 1].focus();
        }
    });

    input.addEventListener("keydown", (e) => {
        // If backspace is pressed, the current box is empty, and it's not the first box, move focus backward
        if (e.key === "Backspace" && input.value === "" && index > 0) {
            inputs[index - 1].focus();
        }
    });
});
</script>

</body>
</html>