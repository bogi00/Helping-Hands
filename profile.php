<?php

require_once __DIR__ . '/functions.php';

$userid = filter_var($_GET['userid'] ?? null, FILTER_VALIDATE_INT);
if ($userid === false || $userid === null || $userid < 1) {
    app_redirect('index.php');
}

$stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userid);
$stmt->execute();
$felhasznalo = $stmt->get_result()->fetch_assoc();

if (!$felhasznalo) {
    app_redirect('index.php');
}

$isOwner = current_user_id() === $userid;

if (isset($_POST['hirtor-btn']) || isset($_POST['hirfagy-btn']) || isset($_POST['hirvissza-btn'])) {
    if (!$isOwner) {
        http_response_code(403);
        exit('Nincs jogosultsag ehhez a muvelethez.');
    }

    $postId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($postId === false || $postId === null || $postId < 1) {
        app_redirect('profile.php?userid=' . $userid);
    }

    $stmt = $conn->prepare('SELECT * FROM posts WHERE id = ? AND userid = ? LIMIT 1');
    $stmt->bind_param('ii', $postId, $userid);
    $stmt->execute();
    $ownedPost = $stmt->get_result()->fetch_assoc();

    if (!$ownedPost) {
        http_response_code(404);
        exit('A hirdetés nem található.');
    }

    if (isset($_POST['hirtor-btn'])) {
        $pictures = [$ownedPost['mainPic'], $ownedPost['secondPic'], $ownedPost['thirdPic']];
        foreach ($pictures as $picture) {
            if ($picture !== '' && $picture !== 'default.jpg') {
                $path = __DIR__ . '/users/' . $felhasznalo['felhasznalonev'] . '/adPic/' . $picture;
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('DELETE FROM comments WHERE postid = ?');
            $stmt->bind_param('i', $postId);
            $stmt->execute();

            $stmt = $conn->prepare('DELETE FROM reports WHERE postid = ?');
            $stmt->bind_param('i', $postId);
            $stmt->execute();

            $stmt = $conn->prepare('DELETE FROM posts WHERE id = ? AND userid = ?');
            $stmt->bind_param('ii', $postId, $userid);
            $stmt->execute();

            $conn->commit();
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('HelpingHands post torles hiba: ' . $exception->getMessage());
            render_js_alert('A hirdetés törlése sikertelen.');
        }

        app_redirect('profile.php?userid=' . $userid);
    }

    $newStatus = isset($_POST['hirfagy-btn']) ? 1 : 0;
    $stmt = $conn->prepare('UPDATE posts SET status = ? WHERE id = ? AND userid = ? AND status <> 2');
    $stmt->bind_param('iii', $newStatus, $postId, $userid);
    $stmt->execute();
    app_redirect('profile.php?userid=' . $userid);
}

$sql = 'SELECT * FROM posts WHERE userid = ?';
if (!$isOwner && !is_admin_logged_in()) {
    $sql .= ' AND status <> 2';
}
$sql .= ' ORDER BY id DESC';
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userid);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categoryLabels = [
    1 => 'Utazás',
    2 => 'Vásárlás',
    3 => 'Otthon',
    4 => 'Tanítás',
    5 => 'Egyéb',
];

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
	<link rel="stylesheet" href="css/sajat_css.css" type="text/css">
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

    <div class="container profstyle">
        <?php if ($felhasznalo['prof_img'] === 'default.jpg'): ?>
            <img class="profimg" src="img/default.jpg">
        <?php else: ?>
            <img class="profimg" src="users/<?= e($felhasznalo['felhasznalonev']); ?>/profilePic/<?= e($felhasznalo['prof_img']); ?>">
        <?php endif; ?>
        <h3 id="kv"><b><?= e($felhasznalo['vezeteknev']); ?> <?= e($felhasznalo['keresztnev']); ?></b></h3>
        <h4 id="em"><b><?= e($felhasznalo['email']); ?></b></h4>

        <?php if ($isOwner): ?>
            <a href="editprofile.php?userid=<?= $userid; ?>" id="profszer">Profil szerkesztése</a>
            <a href="hirdetesFel.php" id="hirfel">Hirdetés feladás</a>
        <?php endif; ?>
    </div>

    <?php foreach ($posts as $hirdetes): ?>
        <?php
            $adText = strlen($hirdetes['text']) > 50 ? substr($hirdetes['text'], 0, 50) . '...' : $hirdetes['text'];
            $category = $categoryLabels[(int)$hirdetes['category']] ?? 'Egyéb';
        ?>
        <div class="container hirdetesek-tabla">
            <table>
                <tr>
                    <?php if ($hirdetes['mainPic'] === 'default.jpg' || $hirdetes['mainPic'] === ''): ?>
                        <td rowspan="3"><img class="ad-cover-img" src="img/defaultAd.jpg"></td>
                    <?php else: ?>
                        <td rowspan="3"><img class="ad-cover-img" src="users/<?= e($felhasznalo['felhasznalonev']); ?>/adPic/<?= e($hirdetes['mainPic']); ?>"></td>
                    <?php endif; ?>
                    <td colspan="2"><?= e($hirdetes['title']); ?></td>
                    <?php if ($isOwner): ?>
                        <td rowspan="3">
                            <form method="post" action="profile.php?userid=<?= $userid; ?>" id="hirform">
                                <input type="hidden" name="id" value="<?= (int)$hirdetes['id']; ?>">
                                <?php if ((int)$hirdetes['status'] === 0): ?>
                                    <input type="submit" class="fagy" name="hirfagy-btn" value="Fagyasztás">
                                <?php elseif ((int)$hirdetes['status'] === 1): ?>
                                    <input type="submit" class="vissza" name="hirvissza-btn" value="Kifagyaszt">
                                <?php else: ?>
                                    <input type="submit" class="tiltva" name="hirtiltva-btn" value="Letiltva" disabled>
                                <?php endif; ?>
                                <input type="submit" class="torles" name="hirtor-btn" value="Törlés">
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td colspan="2"><i><?= e($adText); ?></i></td>
                </tr>
                <tr>
                    <?php if ((int)$hirdetes['status'] === 0): ?>
                        <td colspan="2"><?= e($category); ?> | <?= e($hirdetes['location']); ?> | <?= e($hirdetes['uploadDate']); ?></td>
                    <?php elseif ((int)$hirdetes['status'] === 1): ?>
                        <td colspan="2">Jegelve!</td>
                    <?php else: ?>
                        <td colspan="2">Letiltva</td>
                    <?php endif; ?>
                </tr>
            </table>
        </div>
    <?php endforeach; ?>

    <?php if ($posts === []): ?>
        <div class="container hirdetesek-tabla">
            <p>Nincs megjeleníthető hirdetés.</p>
        </div>
    <?php endif; ?>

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
