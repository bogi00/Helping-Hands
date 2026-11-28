<?php

require_once __DIR__ . '/functions.php';

$postId = filter_var($_GET['postid'] ?? null, FILTER_VALIDATE_INT);
if ($postId === false || $postId === null || $postId < 1) {
    app_redirect('hirdetesek.php');
}

$loadPost = static function (mysqli $conn, int $postId): ?array {
    $stmt = $conn->prepare('
        SELECT
            posts.*,
            users.id AS author_id,
            users.vezeteknev,
            users.keresztnev,
            users.felhasznalonev,
            users.prof_img
        FROM posts
        INNER JOIN users ON users.id = posts.userid
        WHERE posts.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();

    return $post ?: null;
};

$hirdetes = $loadPost($conn, $postId);
if (!$hirdetes) {
    app_redirect('hirdetesek.php');
}

if ((int)$hirdetes['status'] === 2 && !is_admin_logged_in()) {
    app_redirect('hirdetesek.php');
}

if (isset($_POST['comment-btn'])) {
    $userId = require_login();
    $commentText = trim($_POST['comment-text'] ?? '');

    if ($commentText === '') {
        render_js_alert('A komment nem lehet üres.');
    } elseif (strlen($commentText) > 100) {
        render_js_alert('A komment legfeljebb 100 karakter lehet.');
    } else {
        $replyTo = 0;
        $stmt = $conn->prepare('INSERT INTO comments (postid, userid, text, commentid) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iisi', $postId, $userId, $commentText, $replyTo);
        $stmt->execute();
        app_redirect('hirdetes.php?postid=' . $postId);
    }
}

if (isset($_POST['onComment-btn'])) {
    $userId = require_login();
    $commentText = trim($_POST['onComment-text'] ?? '');
    $parentCommentId = filter_var($_POST['commentid'] ?? null, FILTER_VALIDATE_INT);

    if ($commentText === '') {
        render_js_alert('A válasz nem lehet üres.');
    } elseif ($parentCommentId === false || $parentCommentId === null || $parentCommentId < 1) {
        render_js_alert('A válasz célja érvénytelen.');
    } elseif (strlen($commentText) > 100) {
        render_js_alert('A válasz legfeljebb 100 karakter lehet.');
    } else {
        $stmt = $conn->prepare('SELECT id FROM comments WHERE id = ? AND postid = ? AND commentid = 0 LIMIT 1');
        $stmt->bind_param('ii', $parentCommentId, $postId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            render_js_alert('A válaszolt komment már nem érhető el.');
        } else {
            $stmt = $conn->prepare('INSERT INTO comments (postid, userid, text, commentid) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('iisi', $postId, $userId, $commentText, $parentCommentId);
            $stmt->execute();
            app_redirect('hirdetes.php?postid=' . $postId);
        }
    }
}

if (isset($_POST['reportbtn'])) {
    $userId = require_login();

    if ($userId === (int)$hirdetes['userid']) {
        render_js_alert('A saját hirdetésedet nem jelentheted.');
    } else {
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare('SELECT id FROM reports WHERE userid = ? AND postid = ? LIMIT 1');
            $stmt->bind_param('ii', $userId, $postId);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                $conn->rollback();
                render_js_alert('Ezt a hirdetést már jelentetted.');
            } else {
                $stmt = $conn->prepare('INSERT INTO reports (userid, postid) VALUES (?, ?)');
                $stmt->bind_param('ii', $userId, $postId);
                $stmt->execute();

                $stmt = $conn->prepare('SELECT reports, status FROM posts WHERE id = ? LIMIT 1 FOR UPDATE');
                $stmt->bind_param('i', $postId);
                $stmt->execute();
                $postState = $stmt->get_result()->fetch_assoc();

                $newReportCount = ((int)($postState['reports'] ?? 0)) + 1;
                $newStatus = $newReportCount >= REPORT_AUTO_BLOCK_THRESHOLD
                    ? 2
                    : (int)($postState['status'] ?? 0);

                $stmt = $conn->prepare('UPDATE posts SET reports = ?, status = ? WHERE id = ?');
                $stmt->bind_param('iii', $newReportCount, $newStatus, $postId);
                $stmt->execute();
                $conn->commit();

                $hirdetes = $loadPost($conn, $postId);
                if ($hirdetes && (int)$hirdetes['status'] === 2) {
                    render_js_alert('A jelentés rögzítve. A küszöbérték elérése miatt a hirdetés automatikusan tiltva lett.');
                } else {
                    render_js_alert('A jelentés rögzítve.');
                }
            }
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('HelpingHands report hiba: ' . $exception->getMessage());
            render_js_alert('A jelentés rögzítése most nem sikerült.');
        }
    }
}

$categoryLabels = [
    1 => 'Utazás',
    2 => 'Vásárlás',
    3 => 'Otthon',
    4 => 'Tanítás',
    5 => 'Egyéb',
];
$category = $categoryLabels[(int)$hirdetes['category']] ?? 'Egyéb';
$statusLabels = [
    0 => 'Aktív',
    1 => 'Jegelve',
    2 => 'Letiltva',
];
$hirStatus = $statusLabels[(int)$hirdetes['status']] ?? 'Ismeretlen';

$stmt = $conn->prepare('
    SELECT
        comments.*,
        users.id AS commenter_id,
        users.keresztnev,
        users.felhasznalonev
    FROM comments
    LEFT JOIN users ON users.id = comments.userid
    WHERE comments.postid = ?
    ORDER BY comments.id ASC
');
$stmt->bind_param('i', $postId);
$stmt->execute();
$commentResult = $stmt->get_result();
$commentsByParent = [];

while ($comment = $commentResult->fetch_assoc()) {
    $parentId = (int)$comment['commentid'];
    $commentsByParent[$parentId][] = $comment;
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
	<link rel="stylesheet" href="css/hirdetes.css" type="text/css">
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

	<div class="hirdetes-body">
		<div class="container-fluid">
			<div class="row">
				<div class="col-sm-8 hirdetes-card">
					<h1 class="title"><?= e($hirdetes['title']); ?></h1>
					<br><br>
					<div class="row" id="row">
						<div class="col-sm-7">
							<?php if ($hirdetes['mainPic'] !== 'default.jpg' && $hirdetes['mainPic'] !== ''): ?>
                                <img class="main-picture" src="users/<?= e($hirdetes['felhasznalonev']); ?>/adPic/<?= e($hirdetes['mainPic']); ?>">
                            <?php else: ?>
                                <img class="main-picture" src="img/defaultAd.jpg">
                            <?php endif; ?>
						</div>
						<div class="col-sm-5">
                            <?php foreach (['secondPic', 'thirdPic'] as $pictureColumn): ?>
                                <?php if ($hirdetes[$pictureColumn] !== 'default.jpg' && $hirdetes[$pictureColumn] !== ''): ?>
                                    <img class="main-picture" src="users/<?= e($hirdetes['felhasznalonev']); ?>/adPic/<?= e($hirdetes[$pictureColumn]); ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
						</div>
					</div>
					<br><br>
					<h3><i>Leírás</i></h3>
					<hr>
					<p><?= nl2br(e($hirdetes['text'])); ?></p>
					<hr>
					<h3><i>Adatok</i></h3>
					<p>
                        Hely: <?= e($hirdetes['location']); ?><br>
                        Kategória: <?= e($category); ?><br>
                        Közzétéve: <?= e($hirdetes['uploadDate']); ?><br>
                        Státusz: <?= e($hirStatus); ?><br>
                        Jelentések: <?= (int)$hirdetes['reports']; ?>/<?= REPORT_AUTO_BLOCK_THRESHOLD; ?>
                    </p>
					<form method="post" action="hirdetes.php?postid=<?= $postId; ?>">
						<button class="report custom-btn btn-13" name="reportbtn">Jelentés</button>
					</form>
				</div>
				<div class="col-sm-3 profil-card">
					<h3><b><a href="profile.php?userid=<?= (int)$hirdetes['author_id']; ?>"><?= e($hirdetes['keresztnev']); ?> <?= e($hirdetes['vezeteknev']); ?></a></b></h3>
                    <?php if ($hirdetes['prof_img'] === 'default.jpg'): ?>
                        <img class="img-profil" src="img/default.jpg">
                    <?php else: ?>
                        <img class="img-profil" src="users/<?= e($hirdetes['felhasznalonev']); ?>/profilePic/<?= e($hirdetes['prof_img']); ?>">
                    <?php endif; ?>
                    <?php if (is_logged_in() && current_user_id() !== (int)$hirdetes['author_id']): ?>
                        <a class="custom-btn btn-5 chat-open-btn" href="chat.php?postid=<?= $postId; ?>">Üzenet küldése</a>
                    <?php elseif (!is_logged_in()): ?>
                        <a class="custom-btn btn-5 chat-open-btn" href="reg_log.php">Bejelentkezés üzenethez</a>
                    <?php endif; ?>
				</div>
			</div>
		</div>

		<div class="container-fluid">
			<div class="row">
				<div class="col-sm-8 hirdetes-card">
				    <h3><i>Hozzászólások:</i></h3>
				    <br><br>
				    <form method="post" action="hirdetes.php?postid=<?= $postId; ?>">
					    <input type="text" name="comment-text" maxlength="100" placeholder="Hozzászólás">
					    <button class="custom-btn btn-5" name="comment-btn">Hozzászólok</button>
				    </form>

                    <?php foreach ($commentsByParent[0] ?? [] as $komment): ?>
                        <hr>
                        <p>
                            <a href="profile.php?userid=<?= (int)$komment['commenter_id']; ?>">
                                <?= e($komment['keresztnev'] ?: 'Törölt felhasználó'); ?>
                            </a>:
                            <?= e($komment['text']); ?>
                        </p>
                        <form style="margin-left: 50px;" method="post" action="hirdetes.php?postid=<?= $postId; ?>">
                            <input type="hidden" name="commentid" value="<?= (int)$komment['id']; ?>">
                            <input type="text" name="onComment-text" maxlength="100" placeholder="Válasz">
                            <button class="custom-btn btn-5" name="onComment-btn">Válasz</button>
                        </form>

                        <?php foreach ($commentsByParent[(int)$komment['id']] ?? [] as $reply): ?>
                            <p style="margin-left: 50px;">
                                <a href="profile.php?userid=<?= (int)$reply['commenter_id']; ?>">
                                    <?= e($reply['keresztnev'] ?: 'Törölt felhasználó'); ?>
                                </a>:
                                <?= e($reply['text']); ?>
                            </p>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
				</div>
			</div>
		</div>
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
	@media (max-width: 900px) {
		.hirdetes-card,
		.profil-card {
			width: 100%;
			margin-left: 0;
		}
		.title {
			font-size: 30px;
		}
	}
</style>
