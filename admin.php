<?php

require_once __DIR__ . '/config.php';

require_admin_login();

if (isset($_POST['deleteBTN'])) {
    $messageId = filter_var($_POST['messageId'] ?? null, FILTER_VALIDATE_INT);

    if ($messageId !== false && $messageId !== null && $messageId > 0) {
        $stmt = $conn->prepare('DELETE FROM messages WHERE id = ?');
        $stmt->bind_param('i', $messageId);
        $stmt->execute();
    }

    app_redirect('admin.php');
}

$messages = $conn->query('SELECT * FROM messages ORDER BY id ASC');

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
                    <li class="nav-item">
                        <a class="nav-link active" href="admin.php">Üzenetek</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="adminAds.php">Hirdetések</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="adminUsers.php">Felhasználók</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="logout.php">Kijelentkezés</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

        <section>
        <div class="container mt-5">
        <h2>Bejövő üzenetek</h2>
        <?php while ($message = $messages->fetch_assoc()): ?>
            <div class="card messages">
                <div class="card-header">Email: <?= e($message['email']); ?></div>
                <div class="card-body">Üzenet: <?= nl2br(e($message['text'])); ?></div>
                <form method="post" action="admin.php">
                    <input type="hidden" name="messageId" value="<?= (int)$message['id']; ?>">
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
