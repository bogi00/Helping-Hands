<?php

require_once __DIR__ . '/functions.php';

$userId = require_login();

$stmt = $conn->prepare('SELECT felhasznalonev FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$currentUser = $stmt->get_result()->fetch_assoc();

if (!$currentUser) {
    app_redirect('logout.php');
}

if (isset($_POST['uploadBTN'])) {
    $title = trim($_POST['title'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = filter_var($_POST['category'] ?? 5, FILTER_VALIDATE_INT);
    $category = in_array($category, [1, 2, 3, 4, 5], true) ? $category : 5;

    if ($title === '' || $location === '' || $description === '') {
        render_js_alert('A cím, hely és leírás kötelező.');
    } else {
        $fileNames = $_FILES['feltoltendo']['name'] ?? [];
        $uploadedCount = count(array_filter($fileNames, static fn($name) => $name !== ''));

        if ($uploadedCount > 3) {
            render_js_alert('Legfeljebb 3 kép tölthető fel.');
        } else {
            $uploadedFiles = [];
            $uploadFailed = false;
            $adDirectory = __DIR__ . '/users/' . $currentUser['felhasznalonev'] . '/adPic';

            foreach ($fileNames as $index => $ignoredName) {
                if ($index >= 3) {
                    break;
                }

                $file = [
                    'name' => $_FILES['feltoltendo']['name'][$index] ?? '',
                    'type' => $_FILES['feltoltendo']['type'][$index] ?? '',
                    'tmp_name' => $_FILES['feltoltendo']['tmp_name'][$index] ?? '',
                    'error' => $_FILES['feltoltendo']['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $_FILES['feltoltendo']['size'][$index] ?? 0,
                ];

                try {
                    $savedFile = save_uploaded_image($file, $adDirectory);
                    if ($savedFile !== null) {
                        $uploadedFiles[] = $savedFile;
                    }
                } catch (RuntimeException $exception) {
                    render_js_alert($exception->getMessage());
                    $uploadFailed = true;
                    break;
                }
            }

            if (!$uploadFailed) {
                adUpload($userId, $title, $location, $description, $category, $uploadedFiles);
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
        <form method="post" action="hirdetesFel.php" enctype="multipart/form-data">
            <label class="form-label">Hirdetés címe:</label>
            <input type="text" class="form-control form-control-lg" name="title" maxlength="100" required/>
            <hr>
            <label class="form-label">Hirdetés helye</label>
            <input type="text" class="form-control form-control-lg" name="location" maxlength="100" required/>
            <hr>
            <label class="form-label">Leírás</label>
            <br><br>
            <textarea placeholder="Hirdetésed leírása" class="form-control form-control-lg" name="description" maxlength="1000" required></textarea>
            <hr>
            <label class="form-label">Kategória</label>
            <br><br>
            <select name="category" id="category" class="selectCategory">
                <option value="1">Utazás</option>
                <option value="2">Vásárlás</option>
                <option value="3">Otthon</option>
                <option value="4">Tanítás</option>
                <option value="5" selected>Egyéb</option>
            </select>
            <br><br>
            <hr>
            <label>Képek</label>
            <br><br>
            <input name="feltoltendo[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
            <br><br>
            <hr>
            <input type="submit" value="Feltöltés" name="uploadBTN" class="custom-btn btn-1">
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
<style>
    textarea { resize: none; }

	@media (max-width: 768px) {
		.uploadForm {
			margin-left: 25px;
            margin-right: 25px;
            max-width: 100%;
		}
	}
</style>
