<?php
// One-time CLI cleanup after migrate_integrity.sql. Run from any working directory.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/config.php';

$fixedImages = 0;
$hashedPasswords = 0;
$users = $conn->query('SELECT id, felhasznalonev, prof_img, password FROM users')->fetch_all(MYSQLI_ASSOC);
$usernames = [];

foreach ($users as $user) {
    $id = (int)$user['id'];
    $usernames[$id] = $user['felhasznalonev'];
    $image = $user['prof_img'];
    if ($image !== 'default.jpg' && ($image === '' || !is_file(dirname(__DIR__) . '/users/' . $user['felhasznalonev'] . '/profilePic/' . $image))) {
        $stmt = $conn->prepare("UPDATE users SET prof_img = 'default.jpg' WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $fixedImages++;
    }

    if (password_get_info($user['password'])['algoName'] === 'unknown') {
        $hash = password_hash($user['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $hashedPasswords++;
    }
}

$posts = $conn->query('SELECT id, userid, mainPic, secondPic, thirdPic FROM posts')->fetch_all(MYSQLI_ASSOC);
foreach ($posts as $post) {
    $id = (int)$post['id'];
    foreach (['mainPic', 'secondPic', 'thirdPic'] as $column) {
        $image = $post[$column];
        if ($image === 'default.jpg') {
            continue;
        }
        $path = dirname(__DIR__) . '/users/' . $usernames[(int)$post['userid']] . '/adPic/' . $image;
        if ($image === '' || !is_file($path)) {
            $stmt = $conn->prepare("UPDATE posts SET `$column` = 'default.jpg' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $fixedImages++;
        }
    }
}

$admins = $conn->query('SELECT id, adminPass FROM admins')->fetch_all(MYSQLI_ASSOC);
foreach ($admins as $admin) {
    if (password_get_info($admin['adminPass'])['algoName'] !== 'unknown') {
        continue;
    }
    $id = (int)$admin['id'];
    $hash = password_hash($admin['adminPass'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE admins SET adminPass = ? WHERE id = ?');
    $stmt->bind_param('si', $hash, $id);
    $stmt->execute();
    $hashedPasswords++;
}

echo "Missing images reset: $fixedImages; legacy passwords hashed: $hashedPasswords\n";
