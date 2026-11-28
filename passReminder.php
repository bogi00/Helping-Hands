<?php

require_once __DIR__ . '/functions.php';

if (isset($_POST['forgotbtn'])) {
    $useremail = trim($_POST['email'] ?? '');

    if (!filter_var($useremail, FILTER_VALIDATE_EMAIL)) {
        render_js_alert('Érvényes email címet adj meg.');
    } else {
        $stmt = $conn->prepare('SELECT id FROM passreset WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $useremail);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            render_js_alert('Már van ezzel az email címmel aktív kérelem.');
        } else {
            $stmt = $conn->prepare('SELECT vezeteknev, keresztnev FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $useremail);
            $stmt->execute();
            $felhasznalo = $stmt->get_result()->fetch_assoc();

            if (!$felhasznalo) {
                render_js_alert('Nincs felhasználó ezzel az email címmel.');
            } else {
                $verificationCode = generateRandomString();
                $timestamp = date('Y-m-d');
                $stmt = $conn->prepare('INSERT INTO passreset (email, verification_code, req_date) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $useremail, $verificationCode, $timestamp);
                $stmt->execute();

                $subject = 'Jelszó emlékeztető';
                $body = 'Kedves ' . e($felhasznalo['vezeteknev']) . ' ' . e($felhasznalo['keresztnev'])
                    . ',<br><br>A jelszó frissítéséhez nyisd meg a passNew.php oldalt, és add meg ezt a kódot: <b>'
                    . e($verificationCode) . '</b>.';

                if (emailsend($useremail, $subject, $body)) {
                    render_js_alert('A visszaállítási levél elküldve.');
                } else {
                    render_js_alert('A kérelem rögzítve, de az emailküldés nincs beállítva ezen a környezeten.');
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="hu">

<head>
	<meta charset="UTF-8">
    <meta name="description" content="Ogani Template">
    <meta name="keywords" content="Ogani, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="robots" content="noindex, nofollow" />
    <title>Helping Hands</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
	<link rel="stylesheet" href="css/sajat_css.css" type="text/css">
    <link rel="stylesheet" href="css/hirdetesFel.css" type="text/css">
    <link rel="stylesheet" href="css/logBtn.css" type="text/css">
    <link rel="apple-touch-icon" sizes="180x180" href="img/fav/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="img/fav/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="img/fav/favicon-16x16.png">
    <link rel="manifest" href="img/fav/site.webmanifest">
	<script src="https://code.jquery.com/jquery-latest.js"></script>
</head>
<body>
    <div id="headerOne">
        <?php include 'header.php';?>
    </div>
	<br>
    <div class="uploadForm">
        <form method="post" action="passReminder.php">
            <p>Add meg az email címet, és elküldjük a további teendőket.</p>
            <label class="form-label">Email</label>
            <input type="email" class="form-control form-control-lg" name="email" required/>
            <hr>
            <input type="submit" value="Új jelszó" name="forgotbtn" class="custom-btn btn-1">
        </form>
    </div>

    <div id="footerOne">
		<?php include 'footer.php';?>
    </div>
	
	<script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
	<script src="https://kit.fontawesome.com/6881cff645.js" crossorigin="anonymous"></script>
</body>
</html>
