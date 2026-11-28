<?php

require_once __DIR__ . '/functions.php';

$loggedInUserId = require_login();
$userid = filter_var($_GET['userid'] ?? $loggedInUserId, FILTER_VALIDATE_INT);

if ($userid === false || $userid !== $loggedInUserId) {
    app_redirect('index.php');
}

$stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userid);
$stmt->execute();
$felhasznalo = $stmt->get_result()->fetch_assoc();

if (!$felhasznalo) {
    app_redirect('index.php');
}

if (isset($_POST['upload-btn'])) {
    try {
        $directory = __DIR__ . '/users/' . $felhasznalo['felhasznalonev'] . '/profilePic';
        $fileName = save_uploaded_image($_FILES['new_img'] ?? [], $directory);

        if ($fileName === null) {
            render_js_alert('Válassz ki egy képet.');
        } else {
            $stmt = $conn->prepare('UPDATE users SET prof_img = ? WHERE id = ?');
            $stmt->bind_param('si', $fileName, $userid);
            $stmt->execute();
            app_redirect('editprofile.php?userid=' . $userid);
        }
    } catch (RuntimeException $exception) {
        render_js_alert($exception->getMessage());
    }
}

if (isset($_POST['profil-btn'])) {
    $vezeteknev = trim($_POST['vezeteknev'] ?? '');
    $keresztnev = trim($_POST['keresztnev'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($vezeteknev === '' || $keresztnev === '' || $email === '') {
        render_js_alert('Minden profilmezőt ki kell tölteni.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        render_js_alert('Érvényes email címet adj meg.');
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $email, $userid);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            render_js_alert('Ezt az email címet már használja másik fiók.');
        } else {
            $stmt = $conn->prepare('UPDATE users SET vezeteknev = ?, keresztnev = ?, email = ? WHERE id = ?');
            $stmt->bind_param('sssi', $vezeteknev, $keresztnev, $email, $userid);
            $stmt->execute();

            $_SESSION['email'] = $email;
            $_SESSION['vezeteknev'] = $vezeteknev;
            $_SESSION['keresztnev'] = $keresztnev;

            app_redirect('profile.php?userid=' . $userid);
        }
    }
}

if (isset($_POST['password-btn'])) {
    $currentPassword = (string)($_POST['jelenlegi'] ?? '');
    $newPassword = (string)($_POST['uj'] ?? '');

    if ($currentPassword === '' || $newPassword === '') {
        render_js_alert('Minden jelszómezőt ki kell tölteni.');
    } elseif ($currentPassword === $newPassword) {
        render_js_alert('Az új jelszó nem lehet azonos a jelenlegivel.');
    } else {
        $passwordError = validate_password_policy($newPassword);

        if ($passwordError !== null) {
            render_js_alert($passwordError);
        } else {
            $stmt = $conn->prepare('SELECT id, password FROM users WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $userid);
            $stmt->execute();
            $userPasswordData = $stmt->get_result()->fetch_assoc();

            if (!$userPasswordData || !verify_user_password($userPasswordData, $currentPassword)) {
                render_js_alert('A jelenlegi jelszó hibás.');
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $hashedPassword, $userid);
                $stmt->execute();
                app_redirect('profile.php?userid=' . $userid);
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="hu">
	<head>
	<meta charset="UTF-8">
    <meta name="description" content="Helpinghands">
    <meta name="keywords" content="Helpinghands, helping, hands">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
	<meta name="robots" content="noindex, nofollow" />
    <title>Helping Hands</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
	<link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
	<link rel="stylesheet" href="css/style.css" type="text/css">
	<link rel="stylesheet" href="css/profil_css.css" type="text/css">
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
	
	<div class="container cardsty">
		<?php if ($felhasznalo['prof_img'] === 'default.jpg'): ?>
            <img class="profimg2" src="img/default.jpg">
        <?php else: ?>
            <img class="profimg2" src="users/<?= e($felhasznalo['felhasznalonev']); ?>/profilePic/<?= e($felhasznalo['prof_img']); ?>">
        <?php endif; ?>

		<form method="post" action="editprofile.php?userid=<?= $userid; ?>" enctype="multipart/form-data">
			<input type="file" name="new_img" id="actual-btn" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
			<label for="actual-btn" id="cucc"><i class="fa-solid fa-image"></i></label>
			<span id="file-chosen"></span>
			<input type="submit" name="upload-btn" value="Feltöltés" id="upsty">
		</form>
			
		<div class="container">
			<div class="row ">
				<div class="col">
					<form method="post" action="editprofile.php?userid=<?= $userid; ?>" id="adatsty">
						<label for="lab1">Vezetéknév:</label>
						<input type="text" id="lab1" name="vezeteknev" value="<?= e($felhasznalo['vezeteknev']); ?>" required><br>
						<label for="lab2">Keresztnév:</label>
						<input type="text" id="lab2" name="keresztnev" value="<?= e($felhasznalo['keresztnev']); ?>" required><br>
						<label for="lab3">Email:</label>
						<input type="email" id="lab3" name="email" value="<?= e($felhasznalo['email']); ?>" required><br>
						<input type="submit" name="profil-btn" id="adatfel" value="Adatok frissítése">
					</form>
				</div>
				<div class="col">
					<form method="post" action="editprofile.php?userid=<?= $userid; ?>" id="passsty">
						<label for="lab4">Jelenlegi jelszó:</label>
						<input type="password" id="lab4" name="jelenlegi" required><br>
						<label for="lab5">Új jelszó:</label>
						<input type="password" id="lab5" name="uj" required><br>
						<input type="submit" name="password-btn" id="jelszofel" value="Jelszó frissítése">
					</form>
				</div>
			</div>
		</div>
        <a href="profile.php?userid=<?= $userid; ?>" id="profszer">Vissza a profilra</a>
	</div>

    <script>
        const actualBtn = document.getElementById('actual-btn');
        const fileChosen = document.getElementById('file-chosen');

        actualBtn.addEventListener('change', function () {
            fileChosen.textContent = this.files.length ? this.files[0].name : '';
        });
    </script>
	
	<div id="footerOne">
		<?php include 'footer.php';?>
    </div>
	
    </body>
</html>
<script src="js/jquery-3.3.1.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.nice-select.min.js"></script>
<script src="js/jquery-ui.min.js"></script>
<script src="js/jquery.slicknav.js"></script>
<script src="js/mixitup.min.js"></script>
<script src="js/owl.carousel.min.js"></script>
<script src="js/main.js"></script>
<script src="https://kit.fontawesome.com/6881cff645.js" crossorigin="anonymous"></script>
<style>
  @media (max-width: 768px) {
		.cardsty {
			height: 700px;
			text-align: center;
			border-top: 0;
			position: relative;
		}
		#adatfel {
			margin: 10px;
			margin-bottom: 20px;
		}
		#jelszofel {
			margin: 10px;
		}
		#profszer {
			background-color: #008000;
			border: 1px solid black;
			padding: 6px;
			color: white;
			font-weight: bold;
			font-size: 15px;
			width: 150px;
			letter-spacing: 2px;
			margin-top: 20px;
		}
    }
</style>
