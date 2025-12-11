<?php
session_start();
include "dbcon.php";
if (!isset($_SESSION["user_id"])) header("Location: register.php");

$userUniqueID = trim($_SESSION["user_id"]); // <--- Defensive fix
$stmt = $conn->prepare("SELECT random_username,user_unique_id FROM users WHERE user_unique_id=?");
$stmt->bind_param("s",$userUniqueID);
$stmt->execute();
$res=$stmt->get_result();
$user=$res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile</title>
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #a5d5d0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* TOP AREA */
.top {
    margin-top: 5%;
    position: relative;
    text-align: center;
    padding-top: 30px;
    padding-bottom: 20px;
}

.logo {
    color:#35524a;
    font-family: monolisa;
    font-size: 48px;
    font-weight: bold;
}

/* SETTINGS ICON */
.settings-icon {
    position: absolute;
    top: 35px;
    right: 20px;
    font-size: 30px;
    cursor: pointer;
    color: #1e3b36;
    user-select: none;
}

/* SETTINGS MENU */
.settings-menu {
    position: absolute;
    top: 70px;
    right: 20px;
    background: white;
    border-radius: 12px;
    padding: 10px 0;
    width: 150px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    display: none;
    z-index: 1000;
}

.settings-menu a {
    display: block;
    padding: 10px 15px;
    text-decoration: none;
    color: #1e3b36;
    font-size: 18px;
}
.settings-menu a:hover {
    background: #e1f2f2;
}

/* POPUP MESSAGE */
#popupModal {
    display:none;
    position:fixed;
    top:0; left:0;
    width:90%; height:100%;
    background:rgba(0,0,0,0.5);
    justify-content:center;
    align-items:center;
    padding:20px;
    z-index: 2000;
}

.popup-box {
    background:white;
    padding:20px;
    border-radius:12px;
    width:100%;
    max-width:350px;
    text-align:center;
    font-size:16px;
    line-height:1.5;
}

.close-popup {
    margin-top: 15px;
    padding: 10px 20px;
    background:#1e3b36;
    color:white;
    border:none;
    border-radius:18px;
    font-size:16px;
    cursor:pointer;
}

/* PROFILE SECTION */
.profile-section {
    margin-top: 10%;
    background: #79b4ae;
    flex: 1;
    border-top-left-radius: 40px;
    border-top-right-radius: 40px;
    padding: 40px 20px 160px 20px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.avatar {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: #2f4f4f;
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 20px;
}
.avatar img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 50%;
    opacity: 0.9;
}

.username {
    font-size: 22px;
    font-weight: bold;
    color: #0f3f3f;
    margin-bottom: 5px;
}
.userid {
    font-size: 16px;
    opacity: 0.8;
    margin-bottom: 20px;
}

/* BUTTONS */
.logout-btn {
    display: inline-block;
    width: 80%;
    max-width: 300px;
    background: #4b6a6a;
    color: #fff;
    text-align: center;
    text-decoration: none;
    padding: 14px 0;
    border-radius: 30px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
    margin-top: 100px;
}
.logout-btn:hover { background: #3e5959; }

/* DELETE BUTTON */
.delete-btn {
    display: inline-block;
    width: 80%;
    max-width: 300px;
    color: red;
    text-align: center;
    text-decoration: none;
    border-radius: 30px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
    margin-top: 30px;
}
.delete-btn:hover { color: #501414ff; }

/* FOOTER */
.footer{
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    background:#8cc9c9;
    padding:12px 0;
    display:flex;
    justify-content:space-around;
    align-items:center;
    z-index: 999;
}

.footer a{
    text-decoration:none;
    text-align:center;
    color:#0f3f3f;
    font-size:12px;
    flex: 1;
}

.nav-icon{
    display:block;
    font-size:28px;
    margin-bottom:2px;
}

.footer a.active {
    font-weight: bold;
    color: #1e3b36;
}

.footer a:hover{ opacity:0.7; }

/* MOBILE FIXES */
@media (max-width: 500px) {
    .logo { font-size: 38px; }
    .settings-icon { font-size: 30px; top: 25px; }
}
</style>
</head>
<body>

<div class="top">
    <div class="logo">TrashToKash</div>
    <div class="settings-icon" onclick="toggleSettings()">⚙</div>

    <!-- SETTINGS MENU -->
    <div class="settings-menu" id="settingsMenu">
        <a href="#" onclick="openPopup('manual')">Manual</a>
        <a href="#" onclick="openPopup('about')">About</a>
        <a href="#" onclick="openPopup('help')">Help</a>
        <a href="#" onclick="toggleSettings()">Close</a>
    </div>

</div>

<div class="profile-section">
    <div class="avatar"><img src="logo.png" alt="avatar"/></div>
    <div class="username"><?= htmlspecialchars($user['random_username']) ?></div>
    <div class="userid"><?= htmlspecialchars($user['user_unique_id']) ?></div>

    <a href="logout.php" class="logout-btn">Log Out</a>

    <!-- DELETE ACCOUNT BUTTON -->
    <a href="#" onclick="confirmDelete()" class="delete-btn">Delete Account</a>
</div>

<!-- POPUP MESSAGE MODAL -->
<div id="popupModal">
    <div class="popup-box">
        <div id="popupText">...</div>
        <button class="close-popup" onclick="closePopup()">Close</button>
    </div>
</div>

<div class="footer">
    <a href="home.php"><span class="nav-icon">⌂</span>Home</a>
    <a href="trans.php"><span class="nav-icon">⎙</span>Transactions</a>
    <a href="qr.php"><span class="nav-icon">⛶</span>QR code</a>
</div>

<script>
function toggleSettings() {
    const menu = document.getElementById("settingsMenu");
    menu.style.display = menu.style.display === "block" ? "none" : "block";
}

function openPopup(type) {
    const popup = document.getElementById("popupModal");
    const text = document.getElementById("popupText");

if (type === "manual") {
    text.innerHTML = `
        <b>User Manual</b><br><br>
        ADD A POINT:<br>
        • Make sure you inserted a bottle to our machine.<br>
        • Scan your QR code<br>
        • It will automatically add a point.<br><br>

        CLAIM POINTS:<br>
        • Go to our machine.<br>
        • Click the button.<br>
        • Show your QR code<br>
        • It will automatically read your points and give you a prize<br><br><br>

        If you need help, contact support.
    `;
}

if (type === "about") {
    text.innerHTML = `
        <b>About TrashToKash</b><br><br>
        TrashToKash is a simple and friendly capstone project designed to encourage everyone—especially students—to recycle their waste. 
        Our goal is to make recycling easier and more rewarding by offering useful features and small incentives that motivate users to 
        build better habits. With TrashToKash, we hope to introduce a fun, convenient, and meaningful way to take care of the environment.
    `;
}

if (type === "help") {
    text.innerHTML = `
        <b>Help & Support</b><br><br>
        If you ever experience errors or have any questions, feel free to reach out to us anytime at <br><br>
        ktrashto@gmail.com<br><br>
        We’re always here to help!
    `;
}


    popup.style.display = "flex";
    toggleSettings();
}

function closePopup() {
    document.getElementById("popupModal").style.display = "none";
}

function confirmDelete() {
    if (confirm("Are you sure you want to permanently delete your account? This cannot be undone.")) {
        window.location.href = "delete_account.php";
    }
}
</script>

</body>
</html>
