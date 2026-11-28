<?php
require_once __DIR__ . "/config.php";

require_admin_login();

$filter = $_POST['sorter'] ?? "all";
$search = trim($_GET['search_query'] ?? "");

// Státusz módosítás
if (isset($_POST['status2BTN']) || isset($_POST['status0BTN'])) {
    $postId = (int)$_POST['id'];
    $newStatus = isset($_POST['status2BTN']) ? 2 : 0;

    $stmt = $conn->prepare("UPDATE posts SET status = ? WHERE id = ?");
    $stmt->bind_param("ii", $newStatus, $postId);
    $stmt->execute();

    header("Location: adminAds.php");
    exit();
}

// Kommentek oldalra irányítás
if (isset($_POST['commentBTN'])) {
    $postId = (int)$_POST['id'];
    header("Location: adminComments.php?postid=" . $postId);
    exit();
}

// Hirdetés törlése
if (isset($_POST['deleteBTN'])) {
    $postId = (int)$_POST['id'];

    $stmt = $conn->prepare("
        SELECT posts.mainPic, posts.secondPic, posts.thirdPic, users.felhasznalonev
        FROM posts
        INNER JOIN users ON posts.userid = users.id
        WHERE posts.id = ?
    ");
    $stmt->bind_param("i", $postId);
    $stmt->execute();

    $result = $stmt->get_result();
    $post = $result->fetch_assoc();

    if ($post) {
        $pictures = [
            $post['mainPic'],
            $post['secondPic'],
            $post['thirdPic']
        ];

        foreach ($pictures as $picture) {
            if (!empty($picture) && $picture !== "default.jpg") {
                $path = __DIR__ . "/users/" . $post['felhasznalonev'] . "/adPic/" . $picture;

                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }

        $stmt = $conn->prepare("DELETE FROM comments WHERE postid = ?");
        $stmt->bind_param("i", $postId);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM reports WHERE postid = ?");
        $stmt->bind_param("i", $postId);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->bind_param("i", $postId);
        $stmt->execute();
    }

    header("Location: adminAds.php");
    exit();
}

// Hirdetések lekérése
$sql = "SELECT * FROM posts WHERE 1";
$params = [];
$types = "";

if ($filter === "reported") {
    $sql .= " AND reports > 0";
}

if (!empty($search)) {
    $sql .= " AND title LIKE ?";
    $searchParam = "%" . $search . "%";
    $params[] = $searchParam;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$posts = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <title>Helping Hands Admin - Hirdetések</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="css/style.css" type="text/css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <link rel="apple-touch-icon" sizes="180x180" href="img/fav/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="img/fav/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="img/fav/favicon-16x16.png">
</head>

<body>

<nav class="navbar navbar-expand-sm bg-dark navbar-dark fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="admin.php">ADMIN</a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="admin.php">Üzenetek</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="adminAds.php">Hirdetések</a>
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

<main class="container adminContent">

    <h2>Hirdetések kezelése</h2>

    <form method="GET" action="adminAds.php" class="searchBox">
        <input 
            class="form-control" 
            name="search_query" 
            type="text" 
            placeholder="Keresés cím alapján"
            value="<?= htmlspecialchars($search); ?>"
        >
        <button class="btn btn-primary" type="submit">Keresés</button>
    </form>

    <form method="POST" class="filterBox">
        <label for="rep">Megjelenítés:</label>
        <select class="form-control" name="sorter" id="rep" onchange="this.form.submit()">
            <option value="all" <?= $filter === "all" ? "selected" : ""; ?>>Összes hirdetés</option>
            <option value="reported" <?= $filter === "reported" ? "selected" : ""; ?>>Csak jelentett hirdetések</option>
        </select>
    </form>

    <?php if ($posts->num_rows > 0): ?>

        <?php while ($post = $posts->fetch_assoc()): ?>
            <div class="adCard">

                <a href="hirdetes.php?postid=<?= $post['id']; ?>" target="_blank">
                    <div class="card">
                        <div class="card-header">
                            <strong>Cím:</strong> <?= htmlspecialchars($post['title']); ?>
                        </div>

                        <div class="card-body">
                            <?= nl2br(htmlspecialchars($post['text'])); ?>
                        </div>

                        <div class="card-footer">
                            Feltöltő ID: <?= (int)$post['userid']; ?> |
                            Feltöltve: <?= htmlspecialchars($post['uploadDate']); ?> |
                            Jelentések: <?= (int)$post['reports']; ?> |
                            Státusz: <?= (int)$post['status']; ?>
                        </div>
                    </div>
                </a>

                <form method="POST" action="adminAds.php" class="buttonBox">
                    <input type="hidden" name="id" value="<?= (int)$post['id']; ?>">

                    <?php if ($post['status'] == 0 || $post['status'] == 1): ?>
                        <button class="btn btn-warning" type="submit" name="status2BTN">
                            Letiltás
                        </button>
                    <?php else: ?>
                        <button class="btn btn-success" type="submit" name="status0BTN">
                            Visszaállítás
                        </button>
                    <?php endif; ?>

                    <button 
                        class="btn btn-danger" 
                        type="submit" 
                        name="deleteBTN"
                        onclick="return confirm('Biztosan törölni szeretnéd ezt a hirdetést?');"
                    >
                        Törlés
                    </button>

                    <button class="btn btn-primary" type="submit" name="commentBTN">
                        Kommentek
                    </button>
                </form>

            </div>
        <?php endwhile; ?>

    <?php else: ?>
        <div class="alert alert-info text-center">
            Nincs megjeleníthető hirdetés.
        </div>
    <?php endif; ?>

</main>

<footer class="bg-dark adminFooter">
    <h3>@HELPING HANDS</h3>
</footer>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>

<style>
    body {
        background-color: #f4f4f4;
    }

    .adminContent {
        margin-top: 90px;
        max-width: 900px;
    }

    h2 {
        text-align: center;
        margin-bottom: 30px;
    }

    .searchBox {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .filterBox {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 30px;
    }

    .filterBox label {
        margin: 0;
        font-weight: bold;
        white-space: nowrap;
    }

    .adCard {
        margin-bottom: 35px;
    }

    .adCard a {
        text-decoration: none;
        color: black;
    }

    .adCard a:hover {
        text-decoration: none;
        color: black;
    }

    .card {
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
        border-radius: 6px;
    }

    .card-header {
        background-color: #e9ecef;
    }

    .buttonBox {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-top: 8px;
    }

    .adminFooter {
        margin-top: 80px;
        height: 90px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .adminFooter h3 {
        color: white;
        font-size: 26px;
        margin: 0;
    }

    @media (max-width: 768px) {
        .searchBox,
        .filterBox {
            flex-direction: column;
            align-items: stretch;
        }

        .buttonBox {
            grid-template-columns: 1fr;
        }
    }
</style>
