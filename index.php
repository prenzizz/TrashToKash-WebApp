<?php
include 'dbcon.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash to Kash</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #d1ecec;
        }

        .header {
            background: #8cc9c9;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            line-height: 20px;
        }

        .logo span {
            display: block;
        }

        .signin-btn {
            background: #1e1e1e;
            color: white;
            padding: 10px 20px;
            border-radius: 15px;
            font-size: 14px;
            text-decoration: none;
        }

        .main {
            padding: 20px 10px 150px 10px;
            text-align: center;
        }

        .bottle-img {
            margin-left: 10%;
            width: 250px;
            height: 450px;
            max-width: 100%;
        }

        .paragraph-box {
            margin-top: 25px;
            background: #8cc9c9;
            padding: 50px;
            border-radius: 10px;
            text-align: center;
            max-width: 600px;
            font-family: Consolas, 'Lucida Console', 'Courier New', monospace;
            font-size: 25px;
        }

        /* DESKTOP: Two Column Layout */
        @media (min-width: 768px) {
            .main {
                display: flex;
                justify-content: center;
                align-items: flex-start;
                flex-direction: row;
                gap: 80px;
                padding: 60px 20px 200px 20px;
            }

            .paragraph-box {
                margin-top: 5px;
            }

            .bottle-img {
                width: 260px;
            }
        }

        /* FOOTER NAV */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: #8cc9c9;
            padding: 15px 0;
            display: flex;
            justify-content: space-around;
            align-items: center;
            z-index: 999;
        }

        .footer a {
            text-decoration: none;
            color: #0f3f3f;
            text-align: center;
            font-size: 12px;
        }

        .nav-icon {
            font-size: 24px;
            display: block;
        }

        .footer a:hover {
            opacity: 0.7;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="logo">
            <span>Trash</span>
            <span>to</span>
            <span>Kash</span>
        </div>

        <a href="register.php" class="signin-btn">Sign In</a>
    </div>

    <!-- MAIN -->
    <div class="main">

        <!-- LEFT / TOP: Bottle -->
        <img src="bottle.png" class="bottle-img" alt="Bottle">

        <div class="paragraph-box">
            Saving the Earth can be as easy as dropping a bottle into a machine—no capes, superpowers, 
            or dramatic speeches required. Every time you feed that bottle into the slot, you’re basically 
            telling pollution, “Not today.” It’s a tiny move with a big impact: less trash, cleaner streets, 
            and a happier planet. Who knew being an eco-hero could be this effortless? Just one bottle at a time, 
            and boom—you’re saving the world between errands.
        </div>

    </div>

    <!-- FOOTER NAV -->
    <div class="footer">

        <a href="register.php" >
      <span class="nav-icon">⌂</span>
      Home
    </a>

    <a href="register.php">
      <span class="nav-icon">⎙</span>
      Transactions
    </a>

    <a href="register.php">
        <span class="nav-icon">⛶</span>
        QR code
    </a>

    </div>

</body>
</html>
