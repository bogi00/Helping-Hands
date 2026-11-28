<?php

require_once __DIR__ . '/config.php';

$katId = filter_var($_GET['katId'] ?? 0, FILTER_VALIDATE_INT);
$katId = in_array($katId, [0, 1, 2, 3, 4, 5], true) ? $katId : 0;
$searchQuery = trim($_GET['search_query'] ?? '');
$sorter = $_POST['sorter'] ?? 'Dátum >';

$sortMap = [
    'a-z' => 'posts.title ASC',
    'Dátum <' => 'posts.id ASC',
    'Dátum >' => 'posts.id DESC',
];
$orderBy = $sortMap[$sorter] ?? $sortMap['Dátum >'];

$sql = '
    SELECT posts.*, users.felhasznalonev
    FROM posts
    INNER JOIN users ON users.id = posts.userid
    WHERE posts.status <> 2
';
$types = '';
$params = [];

if ($katId !== 0) {
    $sql .= ' AND posts.category = ?';
    $types .= 'i';
    $params[] = $katId;
}

if ($searchQuery !== '') {
    $sql .= ' AND posts.title LIKE ?';
    $types .= 's';
    $params[] = '%' . $searchQuery . '%';
}

$sql .= ' ORDER BY ' . $orderBy;
$stmt = $conn->prepare($sql);

if ($params !== []) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$osszes_post = $stmt->get_result();
$posts = $osszes_post->fetch_all(MYSQLI_ASSOC);
$adsPerPage = 5;
$totalPages = (int)ceil(count($posts) / $adsPerPage);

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
	<link rel="stylesheet" href="css/hirdetesek.css" type="text/css">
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
	<section class="hero pt-2">
        <div class="container szelessegNovel">
			<div class="row">
				<div class="col-lg-3"></div>
				<div class="col-lg-7">
					<div class="hero__search__form hirdetesek-kereso">
					    <form method="GET" action="hirdetesek.php">
                            <?php if ($katId !== 0): ?>
                                <input type="hidden" name="katId" value="<?= $katId; ?>">
                            <?php endif; ?>
        				    <input type="text" name="search_query" placeholder="Írd ide, mit keresel" value="<?= e($searchQuery); ?>">
        				    <button type="submit" class="site-btn">SEARCH</button>
    				    </form>
                    </div>
				</div>
				<div class="col-lg-2 sorrendDoboz">
					<p class="filter-text">Rendezés:</p>
					<form method="post">
						<select name="sorter" onchange="this.form.submit()">
							<option value="a-z" <?= $sorter === 'a-z' ? 'selected' : ''; ?>>A-Z</option>
							<option value="Dátum <" <?= $sorter === 'Dátum <' ? 'selected' : ''; ?>>Dátum &lt;</option>
							<option value="Dátum >" <?= $sorter === 'Dátum >' ? 'selected' : ''; ?>>Dátum &gt;</option>
						</select>
					</form>
				</div>
			</div>
            <div class="row">
                <div class="col-lg-2">
                    <div class="hero__categories">
                        <div class="hero__categories__all">
                            <i class="fa fa-bars"></i>
                            <span>Kategóriák</span>
                        </div>
                        <ul>
							<?php foreach ([0 => 'Összes kategória'] + $categoryLabels as $categoryId => $label): ?>
                                <li>
                                    <a href="hirdetesek.php?katId=<?= $categoryId; ?>">
                                        <?= $katId === $categoryId ? '<u>' . e($label) . '</u>' : e($label); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
        		<div class="col-lg-9">
					<div class="container hirdetesek-tabla">
                        <?php foreach ($posts as $index => $post): ?>
                            <?php
                                $page = (int)floor($index / $adsPerPage) + 1;
                                $isPageStart = $index % $adsPerPage === 0;
                                $isPageEnd = (($index + 1) % $adsPerPage === 0) || $index === array_key_last($posts);
                                $adText = strlen($post['text']) > 50 ? substr($post['text'], 0, 50) . '...' : $post['text'];
                                $category = $categoryLabels[(int)$post['category']] ?? 'Egyéb';
                            ?>
                            <?php if ($isPageStart): ?>
                                <div id="page<?= $page; ?>" class="container hirdetes-maga" <?= $page > 1 ? 'style="display:none;"' : ''; ?>>
                            <?php endif; ?>
                                <div class="hirdAnim">
                                    <a class="card-text" href="hirdetes.php?postid=<?= (int)$post['id']; ?>">
                                        <table>
                                            <tr>
                                                <?php if ($post['mainPic'] === 'default.jpg' || $post['mainPic'] === ''): ?>
                                                    <td rowspan="3"><img class="ad-cover-img" src="img/defaultAd.jpg" alt="Alapértelmezett hirdetéskép"></td>
                                                <?php else: ?>
                                                    <td rowspan="3"><img class="ad-cover-img" src="users/<?= e($post['felhasznalonev']); ?>/adPic/<?= e($post['mainPic']); ?>" alt="<?= e($post['title']); ?>"></td>
                                                <?php endif; ?>
                                                <td class="tdTitle" colspan="2"><b><?= e($post['title']); ?></b></td>
                                            </tr>
                                            <tr>
                                                <td colspan="2"><i><?= e($adText); ?></i></td>
                                            </tr>
                                            <tr>
                                                <?php if ((int)$post['status'] === 0): ?>
                                                    <td colspan="2"><?= e($category); ?> | <?= e($post['location']); ?> | <?= e($post['uploadDate']); ?></td>
                                                <?php else: ?>
                                                    <td colspan="2">Jegelve!</td>
                                                <?php endif; ?>
                                            </tr>
                                        </table>
                                    </a>
                                    <br><br>
                                </div>
                            <?php if ($isPageEnd): ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($posts === []): ?>
                            <div class="container hirdetes-maga">
                                <p>Nincs megjeleníthető hirdetés.</p>
                            </div>
                        <?php endif; ?>

						<div class="pageButtons">
							<?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <button class="numbtn" onclick="openPage(<?= $i; ?>)"><?= $i; ?></button>
                            <?php endfor; ?>
						</div>
					</div>
				</div>
				<div class="col-lg-1 sorrendDoboz"></div>
			</div>
		</div>
	</section>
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
<script>
	function openPage(pageNumber) {
		for (let i = 1; i <= <?= max($totalPages, 1); ?>; i++) {
            const page = document.getElementById('page' + i);
            if (page) {
                page.style.display = 'none';
            }
		}

        const target = document.getElementById('page' + pageNumber);
        if (target) {
            target.style.display = 'block';
        }
	}
</script>
</html>
<style>
	.card-text {
		color: black;
	}

	.card-text:hover {
		color: #7fad39;
	}
</style>
