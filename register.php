<?php
session_start();
include "dbcon.php"; 
require "PHPMailer.php";
require "SMTP.php";
require "Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email.";
    } else {
        $otp = rand(100000, 999999);

        // --- FIX: Both IDs are now generated as 10 characters (5 bytes -> 10 hex chars) ---
        $random_username = bin2hex(random_bytes(5)); 
        $user_unique_id = bin2hex(random_bytes(5)); 
        // -----------------------------------------------------------------------------------

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $user_unique_id = $row['user_unique_id'];
            $random_username = $row['random_username'];

            $update = $conn->prepare("UPDATE users SET otp_code = ? WHERE email = ?");
            $update->bind_param("ss", $otp, $email);
            $update->execute();
        } else {
            // Check uniqueness and regenerate the 10-character user_unique_id if necessary
            do {
                $user_unique_id = bin2hex(random_bytes(5)); 
                $check_id = $conn->prepare("SELECT user_unique_id FROM users WHERE user_unique_id = ?");
                $check_id->bind_param("s", $user_unique_id);
                $check_id->execute();
                $id_result = $check_id->get_result();
            } while ($id_result->num_rows > 0);

            $insert = $conn->prepare("INSERT INTO users (user_unique_id, random_username, email, otp_code) VALUES (?, ?, ?, ?)");
            $insert->bind_param("ssss", $user_unique_id, $random_username, $email, $otp);
            $insert->execute();
        }

        $_SESSION["email"] = $email;

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = "ktrashto@gmail.com";
            $mail->Password = "tjwkwqhaiccskdou";
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom('ktrashto@gmail.com', 'TrashToKash');
            $mail->addAddress($email);
            $mail->isHTML(true);

            $mail->Subject = 'Your OTP Code';

            $mail->Body = '
            <div style="font-family: Arial; background:#f2fffd; padding:20px; border-radius:10px;">
                <h2 style="color:#0a3a35; text-align:center;">TrashToKash Verification</h2>

                <p style="font-size:16px; color:#333;">
                    Thank you for using <strong>TrashToKash</strong>!<br>
                    Below is your One-Time Password:
                </p>

                <div style="background:#0a3a35; color:#a8d9d6; padding:15px; font-size:28px; letter-spacing:5px; margin:20px auto; text-align:center; border-radius:8px; width:60%;">
                    <strong>' . $otp . '</strong>
                </div>

                <p style="font-size:12px; color:#777; text-align:center;">
                    TrashToKash © ' . date("Y") . ' — IoT Reward System
                </p>
            </div>';

            $mail->send();

            header("Location: otp.php");
            exit();
        } catch (Exception $e) {
            $error = "Error sending OTP: " . $mail->ErrorInfo;
        }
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
    background: #a7d9d6ff;
    min-height: 100vh;       /* FIXED */
    display: flex;
    justify-content: center;
    align-items: center;
}

/* MAIN CONTAINER */
.container {
    width: 100%;
    max-width: 400px;
    text-align: center;
}

.logo {
    font-size: 30px;
    margin-bottom: 30px;
    color: #35524a;
    font-weight: bold;
}

.login-box {
    background: #74b5b4;
    padding: 20px;
    border-radius: 15px;
    width: 100%;
    max-width: 350px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

/* INPUT */
.input-field {
    width: 90%;
    padding: 14px;
    font-size: 16px;
    border-radius: 10px;
    border: none;
    background: #cbe3e2;
    margin-bottom: 15px;
}

/* BUTTON */
.btn {
    background: #1e3b36;
    padding: 12px;
    width: 80%;
    color: white;
    border: none;
    border-radius: 25px;
    font-size: 18px;
    cursor: pointer;
}

/* ERROR */
.error {
    color: darkred;
    font-size: 14px;
    margin-bottom: 12px;
    text-align: left;
}

/* MOBILE FIX */
@media (max-width: 480px) {

    body {
        padding: 20px;
        align-items: flex-start;
    }

    .container {
        margin-top: 20%;
    }

    .login-box {
        width: 90%;
    }
}

/* MODAL FIXED */
#termsModal {
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.55);
    justify-content:center;
    align-items:center;
    padding: 20px;
    z-index: 99999;
}

.modal-box {
    background:white;
    padding:20px;
    border-radius:12px;
    width:100%;
    max-width:380px;
    max-height:65vh;
    overflow-y:auto;
    text-align:left;
    font-size:15px;
    line-height:1.5;
}

.close-btn {
    width: 80%;
    margin-top: 15px;
    padding: 10px;
    border:none;
    background:#1e3b36;
    color:white;
    border-radius: 20px;
    font-size: 16px;
    display:block;
    margin-left:auto;
    margin-right:auto;
}
</style>

</head>
<body>

<div class="container">

    <div class="logo">TrashToKash</div>

    <div class="login-box">
        <h2>Register / Log in</h2>

        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

        <form method="POST" onsubmit="return checkTerms();">

            <input type="text" name="email" class="input-field" placeholder="example@gmail.com" required>

            <label style="display:block; text-align:left; margin:10px 0;">
                <input type="checkbox" id="termsCheckbox"> I agree to the
                <a href="#" onclick="openTerms(); return false;" style="color:#0a3a35; font-weight:bold;">
                    Terms and Conditions
                </a>
            </label>

            <div id="termsError" class="error" style="display:none;"></div>

            <button type="submit" class="btn">Log In</button>

        </form>
    </div>

</div>

<!-- TERMS MODAL -->
<div id="termsModal">
    <div class="modal-box">
        <h3>Terms & Conditions</h3>

        <p>
            By continuing to use TrashToKash, you agree to:
            <br><br>
            • Your personal information is protected  
            • OTP login ensures account safety  
            • No data selling or misuse  
            • Report suspicious activity  
            • Terms may update in the future  
        </p>

        <button class="close-btn" onclick="closeTerms()">Close</button>
    </div>
</div>

<script>
function checkTerms() {
    const termsCheckbox = document.getElementById("termsCheckbox");
    const termsError = document.getElementById("termsError");

    termsError.style.display = "none";

    if (!termsCheckbox.checked) {
        termsError.innerHTML = "Please agree to the Terms & Conditions to continue.";
        termsError.style.display = "block";
        return false;
    }
    return true;
}

function openTerms() {
    document.getElementById("termsModal").style.display = "flex";
}

function closeTerms() {
    document.getElementById("termsModal").style.display = "none";
}
</script>

</body>
</html>
