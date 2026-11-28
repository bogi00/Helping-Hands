<?php

require_once __DIR__ . '/functions.php';

if (isset($_POST['newPassbtn'])) {
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $passwordError = validate_password_policy($password);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        render_js_alert('Érvényes email címet adj meg.');
    } elseif ($code === '') {
        render_js_alert('A kapott kód kötelező.');
    } elseif ($passwordError !== null) {
        render_js_alert($passwordError);
    } else {
        $stmt = $conn->prepare('
            SELECT verification_code, req_date
            FROM passreset
            WHERE email = ?
            LIMIT 1
        ');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $resetRequest = $stmt->get_result()->fetch_assoc();

        if (!$resetRequest) {
            render_js_alert('Nincs ezen az email címen aktív kérelem.');
        } elseif (strtotime((string)$resetRequest['req_date']) < strtotime('-2 days')) {
            $stmt = $conn->prepare('DELETE FROM passreset WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            render_js_alert('A visszaállítási kérelem lejárt. Kérj új kódot.');
        } elseif (!hash_equals((string)$resetRequest['verification_code'], $code)) {
            render_js_alert('A megadott kód hibás.');
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare('UPDATE users SET password = ? WHERE email = ?');
                $stmt->bind_param('ss', $hashedPassword, $email);
                $stmt->execute();

                $stmt = $conn->prepare('DELETE FROM passreset WHERE email = ?');
                $stmt->bind_param('s', $email);
                $stmt->execute();

                $conn->commit();
                render_js_alert('A jelszó sikeresen megváltozott.');
            } catch (Throwable $exception) {
                $conn->rollback();
                error_log('HelpingHands jelszó-visszaállítás hiba: ' . $exception->getMessage());
                render_js_alert('A jelszó frissítése sikertelen.');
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
        <form method="post" action="passNew.php">
            <label class="form-label">Email</label>
            <input type="email" class="form-control form-control-lg" name="email" required/>
            <hr>
            <label class="form-label">Kapott kod</label>
            <input type="text" class="form-control form-control-lg" name="code" required/>
            <hr>
            <label class="form-label">Új jelszó</label>
            <input type="password" class="form-control form-control-lg" id="password" placeholder="Jelszó" name="password" required/>
            <hr>
            <div class="pass">
                <label><span id="length-check"></span> A jelszavad legalább 8 karakter legyen.</label><br>
                <label><span id="upper-check"></span> A jelszavad tartalmazzon minimum egy nagybetűt.</label>
            </div>
            <hr>
            <input type="submit" value="Jelszó frissítése" name="newPassbtn" class="custom-btn btn-1">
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
<script>
    document.getElementById('password').addEventListener('keyup', function (e) {
        var password = e.target.value;
        document.getElementById('length-check').innerHTML = password.length >= 8 ? 'OK' : '';
        document.getElementById('upper-check').innerHTML = /[A-Z]/.test(password) ? 'OK' : '';
    });

    document.querySelector('.uploadForm form').addEventListener('submit', function (e) {
        var password = document.getElementById('password').value;
        if (password.length < 8 || !/[A-Z]/.test(password)) {
            e.preventDefault();
            alert('A jelszónak legalább 8 karakter hosszúságúnak kell lennie és tartalmaznia kell legalább egy nagybetűt.');
        }
    });
</script>
