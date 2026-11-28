<?php

require_once __DIR__ . '/config.php';

require_admin_login();

$postid = filter_var($_GET['postid'] ?? $_POST['postid'] ?? null, FILTER_VALIDATE_INT);
if ($postid === false || $postid === null || $postid < 1) {
    app_redirect('adminAds.php');
}

if (isset($_POST['deleteBTN'])) {
    $commentId = filter_var($_POST['commentId'] ?? null, FILTER_VALIDATE_INT);

    if ($commentId !== false && $commentId !== null && $commentId > 0) {
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare('DELETE FROM comments WHERE commentid = ?');
            $stmt->bind_param('i', $commentId);
            $stmt->execute();

            $stmt = $conn->prepare('DELETE FROM comments WHERE id = ? AND postid = ?');
            $stmt->bind_param('ii', $commentId, $postid);
            $stmt->execute();
            $conn->commit();
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('HelpingHands admin komment torles hiba: ' . $exception->getMessage());
            render_js_alert('A komment torlese sikertelen.');
        }
    }

    app_redirect('adminComments.php?postid=' . $postid);
}

$stmt = $conn->prepare('
    SELECT comments.*, users.felhasznalonev
    FROM comments
    LEFT JOIN users ON users.id = comments.userid
    WHERE comments.postid = ?
    ORDER BY comments.id ASC
');
$stmt->bind_param('i', $postid);
$stmt->execute();
$comments = $stmt->get_result();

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
    <title>Helping Hands Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <link rel="apple-touch-icon" sizes="180x180" href="img/fav/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="img/fav/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="img/fav/favicon-16x16.png">
    <link rel="manifest" href="img/fav/site.webmanifest">
    </head>
    <body>
    <nav class="navbar navbar-expand-sm bg-dark navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand">ADMIN</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="admin.php">Üzenetek</a></li>
                    <li class="nav-item"><a class="nav-link active" href="adminAds.php">Hirdetések</a></li>
                    <li class="nav-item"><a class="nav-link" href="adminUsers.php">Felhasználók</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Kijelentkezés</a></li>
                </ul>
            </div>
        </div>
    </nav>
        <section>
        <div class="container mt-5">
        <h2>Hirdetés hozzászólásai</h2>
        <?php while ($comment = $comments->fetch_assoc()): ?>
            <div class="card messages">
                <div class="card-header">Felhasználó: <?= e($comment['felhasznalonev'] ?: 'Törölt felhasználó'); ?></div>
                <div class="card-body">Komment: <?= e($comment['text']); ?></div>
                <form method="post" action="adminComments.php?postid=<?= $postid; ?>">
                    <input type="hidden" name="commentId" value="<?= (int)$comment['id']; ?>">
                    <input type="hidden" name="postid" value="<?= $postid; ?>">
                    <button class="btn btn-danger" name="deleteBTN">Törlés</button>
                </form>
            </div>
        <?php endwhile; ?>
        </div>
        </section>
        <footer class="bg-dark adminFooter">
            <h3 class="footerLogo">@HELPING HANDS</h3>
        </footer>
    </body>
</html>
<style>
    h2 {
        text-align: center;
        margin-bottom: 50px;
    }
    .messages {
        width: 40%;
        margin: 0 auto 60px;
    }
    .messages button {
        width: 100%;
    }
    .adminFooter {
        margin-top: 300px;
        margin-bottom: 0;
        height: 100px;
        padding: 0;
        text-align: center;
    }
    .footerLogo {
        color: white;
        font-size: 30px;
        padding: 20px;
    }
    @media (max-width: 768px) {
        .messages {
            margin-left: 10%;
            width: 80%;
        }
    }
</style>
