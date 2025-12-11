<?php
session_start();
include "dbcon.php";
if (!isset($_SESSION["user_id"])){
    header("Location: register.php");
    exit();
}

$userUniqueID = $_SESSION["user_id"];
$stmt = $conn->prepare("SELECT points_total FROM users WHERE user_unique_id=?");
$stmt->bind_param("s",$userUniqueID);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$points = $user ? (int)$user['points_total'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrashToKash - Home</title>
<style>
/* Keep all your original design */
body {margin:0; font-family: Arial, sans-serif; background:#d1ecec; min-height: 100vh; display: flex; flex-direction: column;}
.topbar {background:#8cc9c9; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; position: relative; z-index: 100;}
.logo {font-size:18px; font-weight:bold; line-height:16px;}
.logo span {display:block;}
.profile-icon {font-size:28px; text-decoration: none; color: #0f3f3f; padding: 8px; border-radius: 8px; display: inline-block; transition: background-color 0.2s;}
.profile-icon:hover {background-color: #7ababa; cursor: pointer;}
.main {flex-grow: 1; text-align:center; padding:30px 10px 120px 10px; display: flex; flex-direction: column; align-items: center;}
.title {font-size:50px; margin-bottom:30px; color:#35524a; font-family: monolisa;}
.points-circle {width:60vw; max-width:300px; height:60vw; max-height:300px; border-radius:50%; border:4px solid #5f8f8f; display:flex; justify-content:center; align-items:center; margin:0 auto 10px auto; font-size:calc(30px + 3vw); font-weight:bold; color:#35524a;}
.points-text {font-size:calc(20px + 2vw); margin-top:5px; color:#35524a; margin-bottom:30px;}
.targets-box {margin-top: 5%; background: #a5d5d0; padding:20px; border-radius: 15px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width:90%; max-width:400px; text-align: center; color: #0f3f3f;}
.targets-box h3 {margin-top:0; font-size:1.2em; font-weight: bold; color: #1e3b36; margin-bottom: 15px; text-align:left;}
.targets-list {list-style:none; padding:0; line-height:1.6; font-size:1em; text-align:center;}
.footer {position:fixed; bottom:0; left:0; width:100%; background:#8cc9c9; padding:12px 0; display:flex; justify-content:space-around; align-items:center; z-index:999;}
.footer a {text-decoration:none; text-align:center; color:#0f3f3f; font-size:12px; flex-grow:1;}
.nav-icon {display:block; font-size:24px; margin-bottom:2px;}
.footer a.active {font-weight: bold; color: #1e3b36;}
.footer a:hover {opacity:0.7;}
@media (max-width: 600px) {
    .title {font-size:50px;margin-bottom:30px;color:#35524a;font-family: monolisa;}
    .points-circle {width:60vw; height:60vw; font-size:calc(30px + 3vw);}
    .points-text {margin-top: 5%; font-size:calc(20px + 1.5vw);}
    .targets-box {margin-top: 15%; padding:10px;}
}
</style>
</head>
<body>
<div class="topbar">
<div class="logo"><span>Trash</span><span>to</span><span>Kash</span></div>
<a href="user.php" class="profile-icon">👤</a>
</div>

<div class="main">
<div class="title">TrashToKash</div>
<div class="points-circle" id="pointsCircle"><?= $points ?></div>
<div class="points-text">Points</div>

<div class="targets-box">
<h3>Keep on Collecting...</h3>
<ul class="targets-list">
<li>50 bottles = 10 pesos prize</li>
<li>100 bottles = 20 pesos prize</li>
<li>150 bottles = 30 pesos prize</li>
<li>200 bottles = 40 pesos prize</li>
</ul>
</div>

<!-- Hidden input for QR scanning -->
<input type="text" id="qrInput" autofocus style="opacity:0;position:absolute;">

</div>

<div class="footer">
<a href="home.php" class="active"><span class="nav-icon">⌂</span>Home</a>
<a href="trans.php"><span class="nav-icon">⎙</span>Transactions</a>
<a href="qr.php"><span class="nav-icon">⛶</span>QR code</a>
</div>

<script>
// FIXED QR SCANNER – NOW MATCHES YOUR NEW API
const qrInput = document.getElementById('qrInput');
qrInput.focus();

qrInput.addEventListener('change', function(){
    const qr = qrInput.value.trim();
    if (!qr) return;

    fetch('receive.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:
            'user_unique_id=' + encodeURIComponent(qr) +
            '&points_added=2' +
            '&qr_code=' + encodeURIComponent(qr) +
            '&source=HomePage'
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            document.getElementById('pointsCircle').textContent = data.new_points_total;
        } else {
            alert(data.message);
        }
        qrInput.value = '';
        qrInput.focus();
    });
});
</script>

</body>
</html>
