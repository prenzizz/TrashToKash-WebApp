<?php
session_start();
include "dbcon.php";
require "PHPMailer.php";
require "SMTP.php";
require "Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: register.php");
    exit;
}

$userID = $_SESSION["user_id"];

// Fetch user's email
$stmt = $conn->prepare("SELECT email FROM users WHERE user_unique_id = ?");
$stmt->bind_param("s", $userID);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    header("Location: register.php");
    exit;
}

$email = $user['email'];

// Create OTP
$otp = rand(100000, 999999);

// Save OTP to database
$update = $conn->prepare("UPDATE users SET delete_otp = ? WHERE user_unique_id = ?");
$update->bind_param("ss", $otp, $userID);
$update->execute();

// Initialize PHPMailer
$mail = new PHPMailer(true);

try {
    // SMTP Settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = "ktrashto@gmail.com";
    $mail->Password = "tjwkwqhaiccskdou"; // your app password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Ignore SSL verification (local dev)
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    // Recipients
    $mail->setFrom('ktrashto@gmail.com', 'TrashToKash');
    $mail->addAddress($email);

    // Enable HTML email
    $mail->isHTML(true);
    $mail->Subject = 'Confirm Account Deletion - TrashToKash';

    // Email Body (DESIGNED)
    $mail->Body = '
    <div style="font-family: Arial, sans-serif; background:#f2fffd; padding:25px; border-radius:12px;">

        <h2 style="color:#8E1C1C; text-align:center; margin-top:0;">
            ⚠ Account Deletion Request
        </h2>

        <p style="font-size:16px; color:#333; line-height:1.6;">
            You initiated a request to <strong>delete your TrashToKash account</strong>.<br><br>
            To confirm this action, please enter the One-Time Password (OTP) below:
        </p>

        <div style="
            background:#8E1C1C;
            color:#ffffff;
            padding:15px;
            font-size:32px;
            letter-spacing:6px;
            margin:25px auto;
            text-align:center;
            border-radius:12px;
            width:65%;
            font-weight:bold;
            box-shadow:0px 4px 10px rgba(0,0,0,0.15);
        ">
            ' . $otp . '
        </div>

        <p style="font-size:14px; color:#444; margin-top:25px;">
            <strong style="color:#8E1C1C;">⚠ WARNING:</strong> This action is irreversible.<br>
            All your <strong>points, transactions, rewards, and account data</strong> will be permanently deleted.
        </p>

        <p style="font-size:14px; color:#555; margin-top:15px;">
            NEVER share your OTP with anyone.
        </p>

        <hr style="border:0; border-top:1px solid #ccc; margin:30px 0;">

        <p style="font-size:12px; color:#777; text-align:center;">
            TrashToKash © ' . date("Y") . '<br>
            Secure Eco Rewards System
        </p>
    </div>';

    // Send email
    $mail->send();

    // Redirect to confirmation page
    header("Location: delete_confirm.php");
    exit();

} catch (Exception $e) {
    echo "Error sending OTP: " . $mail->ErrorInfo;
}
?>
