<?php

require_once __DIR__ . '/config.php';

require_admin_login();

$searchQuery = trim($_GET['search_query'] ?? '');

if (isset($_POST['deleteBTN'])) {
    $userId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($userId !== false && $userId !== null && $userId > 0) {
        $stmt = $conn->prepare('SELECT id, felhasznalonev FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $userToDelete = $stmt->get_result()->fetch_assoc();

        if ($userToDelete) {
            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare('
                    DELETE reports
                    FROM reports
                    INNER JOIN posts ON posts.id = reports.postid
                    WHERE posts.userid = ?
                ');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $stmt = $conn->prepare('
                    DELETE comments
                    FROM comments
                    INNER JOIN posts ON posts.id = comments.postid
                    WHERE posts.userid = ?
                ');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $stmt = $conn->prepare('DELETE FROM comments WHERE userid = ?');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $stmt = $conn->prepare('DELETE FROM reports WHERE userid = ?');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $stmt = $conn->prepare('DELETE FROM posts WHERE userid = ?');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $conn->commit();
            } catch (Throwable $exception) {
                $conn->rollback();
                error_log('HelpingHands admin user torles hiba: ' . $exception->getMessage());
                render_js_alert('A felhasznalo torlese sikertelen.');
            }

            $usersRoot = realpath(__DIR__ . '/users');
            $userFolder = realpath(__DIR__ . '/users/' . $userToDelete['felhasznalonev']);

            if ($usersRoot && $userFolder && str_starts_with($userFolder, $usersRoot . DIRECTORY_SEPARATOR)) {
                foreach (['adPic', 'profilePic'] as $folderName) {
                    $folder = $userFolder . DIRECTORY_SEPARATOR . $folderName;
                    if (is_dir($folder)) {
                        foreach (scandir($folder) ?: [] as $file) {
                            if ($file === '.' || $file === '..') {
                                continue;
                            }

                            $path = $folder . DIRECTORY_SEPARATOR . $file;
                            if (is_file($path)) {
                                unlink($path);
                            }
                        }

                        @rmdir($folder);
                    }
                }

                @rmdir($userFolder);
            }
        }
    }

    app_redirect('adminUsers.php');
}

if ($searchQuery !== '') {
    $stmt = $conn->prepare('SELECT * FROM users WHERE felhasznalonev LIKE ? ORDER BY id DESC');
    $searchParam = '%' . $searchQuery . '%';
    $stmt->bind_param('s', $searchParam);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query('SELECT * FROM users ORDER BY id DESC');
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
    <nav class="navbar navbar-expand-sm bg-dark navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand">ADMIN</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="admin.php">Üzenetek</a></li>
                    <li class="nav-item"><a class="nav-link" href="adminAds.php">Hirdetések</a></li>
                    <li class="nav-item"><a class="nav-link active" href="adminUsers.php">Felhasználók</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Kijelentkezés</a></li>
                </ul>
            </div>
        </div>
    </nav>
        <section>
        <div class="container">
            <h2>Felhasználók</h2>
        </div>
        <div class="container">
            <form class="d-flex" method="GET" action="adminUsers.php">
                <input class="form-control me-2" name="search_query" type="text" placeholder="Keresés" value="<?= e($searchQuery); ?>">
                <button class="btn btn-primary" type="submit">Keresés</button>
            </form>
        </div>
        <div class="container">
            <?php while ($user = $users->fetch_assoc()): ?>
                <a href="profile.php?userid=<?= (int)$user['id']; ?>" target="_blank">
                    <div class="card">
                        <div class="card-header">Teljes név: <?= e($user['vezeteknev']); ?> <?= e($user['keresztnev']); ?></div>
                        <div class="card-body"><?= e($user['felhasznalonev']); ?></div>
                        <div class="card-footer">Felhasználó emailje: <?= e($user['email']); ?> | Regisztrálva: <?= e($user['registDate']); ?></div>
                    </div>
                </a>
                <form method="post" action="adminUsers.php" class="adBTN">
                    <input type="hidden" name="id" value="<?= (int)$user['id']; ?>">
                    <button class="btn btn-danger bBTN" type="submit" name="deleteBTN">Törlés</button>
                </form>
            <?php endwhile; ?>
        </div>
        </section>
        <footer class="bg-dark adminFooter">
            <h3 class="footerLogo">@HELPING HANDS</h3>
        </footer>
    </body>
</html>
<style>
    .d-flex {
        margin-top: 50px;
        margin-left: 25%;
        width: 50%;
    }
    .card {
        margin-top: 100px;
        margin-left: 25%;
        width: 50%;
    }
    h2 {
        margin-top: 70px;
        text-align: center;
    }
    a {
        text-decoration: none;
        color: black;
    }
    a:hover,
    a:visited {
        text-decoration: none;
        color: black;
    }
    .adBTN {
        margin-left: 25%;
        width: 50%;
    }
    .bBTN {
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
        .d-flex,
        .card {
            margin-left: 10%;
            width: 80%;
        }
    }
</style>
