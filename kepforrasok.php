<?php
require_once __DIR__ . '/config.php';

$credits = [
    [64, 'Volunteer helping senior.jpg', '梁柏堅 Pakkin Leung', 'CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/'],
    [65, 'Groceries at a door.jpg', 'Tkarcher', 'CC0', 'https://creativecommons.org/publicdomain/zero/1.0/'],
    [66, 'Cordless electric (screw) drill.jpg', 'Fructibus', 'CC0', 'https://creativecommons.org/publicdomain/zero/1.0/'],
    [67, 'Tutoring Math.jpg', 'Preply.com Images', 'CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/'],
    [68, 'Dog walking in West Park - geograph.org.uk - 998126.jpg', 'David Lally', 'CC BY-SA 2.0', 'https://creativecommons.org/licenses/by-sa/2.0/'],
    [69, 'Book donation box.jpg', 'E4024', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/'],
    [70, 'Pharmacy, Medicine Store.jpg', 'ManzoorRph', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/'],
    [71, 'Leaf rake and autumn leaves 1.jpg', 'David Morris', 'CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/'],
    [72, 'Woman smiling and using laptop during video call in cozy wooden room.jpg', 'Shixart1985', 'CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/'],
    [73, 'Communal Gardening.jpg', 'd-olwen-dee', 'CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/'],
];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Képforrások – Helping Hands</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="container" style="padding: 48px 15px;">
    <h1>Képforrások</h1>
    <p>A mintahirdetések képei a Wikimedia Commonsról származnak. A weboldalon használt fájlok az eredeti képek méretre csökkentett változatai.</p>
    <ul>
        <?php foreach ($credits as [$postId, $fileName, $author, $license, $licenseUrl]): ?>
            <?php $sourceUrl = 'https://commons.wikimedia.org/wiki/File:' . rawurlencode($fileName); ?>
            <li>
                <a href="hirdetes.php?postid=<?= $postId; ?>">Hirdetés #<?= $postId; ?></a>:
                <a href="<?= e($sourceUrl); ?>" rel="noopener noreferrer"><?= e($fileName); ?></a>
                – <?= e($author); ?>,
                <a href="<?= e($licenseUrl); ?>" rel="noopener noreferrer"><?= e($license); ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</main>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
