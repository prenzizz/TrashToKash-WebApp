<?php
session_start();
include "dbcon.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: register.php");
    exit();
}

// Code is fine as is
$userUniqueID = trim($_SESSION["user_id"]);
$qrContent = preg_replace('/[^A-Za-z0-9]/', '', $userUniqueID);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Your QR Code</title>

<style>
body {
    margin:0;
    font-family: Arial,sans-serif;
    background:#d1ecec;
    min-height:100vh;
    display:flex;
    flex-direction:column;
}

/* ------------------- TOP BAR ------------------- */
.topbar {
    background:#8cc9c9;
    padding:12px 16px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position: relative;    /* FIX */
    z-index: 1000;         /* FIX */
}
.logo { font-size:18px; font-weight:bold; }
.logo span { display:block; }

.profile-icon {
    font-size:28px;
    color:#0f3f3f;
    padding:8px;
    border-radius:8px;
    text-decoration:none;
}
.profile-icon:hover { background-color:#7ababa; }

/* ------------------- QR SECTION ------------------- */
.qr-section {
    flex:1;
    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;
    padding:20px;
    margin-top: -5%;
}
.qr-section h5 {
    margin-bottom:20px;
    color:#0f3f3f;
    font-size:1.1em;
}

.qr-box {
    background:#FFFFFF;
    padding:25px;
    border-radius:20px;
    box-shadow:0 4px 10px rgba(0,0,0,0.25);
    display:flex;
    justify-content:center;
    align-items:center;
    width:85%;
    max-width:320px;
}
.qr-box img {
    width:80%;
    height:80%;
    pointer-events:none;
}

.download-btn {
    margin-top: 20px;
    padding: 12px 25px;
    background: #74b5b4;
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    cursor: pointer;
    box-shadow: 0 3px 6px rgba(0,0,0,0.2);
}
.download-btn:active {
    background: #387171;
}

/* ------------------- FOOTER NAVIGATION ------------------- */
.footer {
    position:fixed;       /* FIX */
    bottom:0;
    width:100%;
    background:#8cc9c9;
    padding:12px 0;
    display:flex;
    justify-content:space-around;
    z-index: 1000;        /* FIX */
}
.footer a {
    text-decoration:none;
    color:#0f3f3f;
    text-align:center;
    font-size:12px;
    flex-grow:1;
}
.nav-icon { display:block; font-size:24px; }
.footer a.active {
    color:#1e3b36;
    font-weight:bold;
}

@media (max-width:600px){
    .qr-box{width:90%; padding:18px;}
    .qr-section {
    margin-top: -50%;
}
}
</style>
</head>
<body>

<div class="topbar">
    <div class="logo">
        <span>Trash</span>
        <span>to</span>
        <span>Kash</span>
    </div>
    <a href="user.php" class="profile-icon">👤</a>
</div>

<div class="qr-section">
    <h5>Show this QR to the machine:</h5>

    <div class="qr-box">
        <img id="qrImage" alt="QR Code">
    </div>

    <button class="download-btn" id="downloadBtn">Download QR</button>
</div>

<div class="footer">
    <a href="home.php"><span class="nav-icon">⌂</span>Home</a>
    <a href="trans.php"><span class="nav-icon">⎙</span>Transactions</a>
    <a href="qr.php" class="active"><span class="nav-icon">⛶</span>QR</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const qrText = <?= json_encode($qrContent, JSON_UNESCAPED_SLASHES) ?>;
    const SIZE = 600;

    const qr = new QRious({
        value: qrText,
        size: SIZE,
        level: 'H',
        foreground: '#000000',
        background: '#ffffff'
    });

    document.getElementById("qrImage").src = qr.toDataURL("image/png");

    document.getElementById("downloadBtn").addEventListener("click", function () {

        const canvas = document.createElement("canvas");
        canvas.width = SIZE;
        canvas.height = SIZE;

        const ctx = canvas.getContext("2d");

        ctx.fillStyle = "#a5d5d0";
        ctx.fillRect(0, 0, SIZE, SIZE);

        const img = new Image();
        img.src = qr.toDataURL("image/png");

        img.onload = function () {
            ctx.drawImage(img, 0, 0, SIZE, SIZE);

            canvas.toBlob(function(blob) {
                const url = URL.createObjectURL(blob);
                const link = document.createElement("a");
                link.href = url;
                link.download = "TrashToKash_QR.png";
                link.click();
                URL.revokeObjectURL(url);
            });
        };
    });
});
</script>

</body>
</html>
