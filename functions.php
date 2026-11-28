<?php

require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

function emailsend(string $useremail, string $subject, string $body): bool
{
    $smtpHost = getenv('HH_SMTP_HOST') ?: 'smtp.gmail.com';
    $smtpPort = (int)(getenv('HH_SMTP_PORT') ?: 465);
    $smtpUser = getenv('HH_SMTP_USER') ?: '';
    $smtpPass = getenv('HH_SMTP_PASS') ?: '';
    $smtpSecure = getenv('HH_SMTP_SECURE') ?: 'ssl';
    $from = getenv('HH_SMTP_FROM') ?: $smtpUser;

    if ($smtpUser === '' || $smtpPass === '' || $from === '') {
        error_log('HelpingHands SMTP adatok nincsenek beallitva.');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = $smtpSecure;
        $mail->Port = $smtpPort;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($from, 'Helping Hands');
        $mail->addAddress($useremail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();

        return true;
    } catch (Exception $exception) {
        error_log('HelpingHands email hiba: ' . $exception->getMessage());
        return false;
    }
}

function generateRandomString(int $length = 6): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $randomString = '';
    $maxIndex = strlen($characters) - 1;

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $maxIndex)];
    }

    return $randomString;
}

function verify_user_password(array $user, string $password): bool
{
    global $conn;

    $storedPassword = (string)$user['password'];
    $userId = (int)$user['id'];

    if (password_verify($password, $storedPassword)) {
        if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $rehash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $rehash, $userId);
            $stmt->execute();
        }

        return true;
    }

    $passwordInfo = password_get_info($storedPassword);
    $isLegacyPlaintext = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';

    if ($isLegacyPlaintext && hash_equals($storedPassword, $password)) {
        $rehash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $rehash, $userId);
        $stmt->execute();

        return true;
    }

    return false;
}

function verify_admin_password(array $admin, string $password): bool
{
    global $conn;

    $storedPassword = (string)$admin['adminPass'];
    $adminId = (int)$admin['id'];

    if (password_verify($password, $storedPassword)) {
        if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $rehash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE admins SET adminPass = ? WHERE id = ?');
            $stmt->bind_param('si', $rehash, $adminId);
            $stmt->execute();
        }

        return true;
    }

    $passwordInfo = password_get_info($storedPassword);
    $isLegacyPlaintext = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';

    if ($isLegacyPlaintext && hash_equals($storedPassword, $password)) {
        $rehash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE admins SET adminPass = ? WHERE id = ?');
        $stmt->bind_param('si', $rehash, $adminId);
        $stmt->execute();

        return true;
    }

    return false;
}

function validate_password_policy(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'A jelszónak legalább 8 karakter hosszúságúnak kell lennie.';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return 'A jelszónak tartalmaznia kell legalább egy nagybetűt.';
    }

    return null;
}

function Reg(string $vezeteknev, string $keresztnev, string $felh, string $email, string $pass): void
{
    global $conn;

    $vezeteknev = trim($vezeteknev);
    $keresztnev = trim($keresztnev);
    $felh = trim($felh);
    $email = trim($email);

    if ($vezeteknev === '' || $keresztnev === '' || $felh === '' || $email === '' || $pass === '') {
        render_js_alert('Minden mezőt ki kell tölteni.');
        return;
    }

    if (!preg_match('/^[\p{L}\p{N}_-]{3,20}$/u', $felh)) {
        render_js_alert('A felhasználónév 3-20 karakteres lehet, betűt, számot, kötőjelet vagy aláhúzást tartalmazhat.');
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        render_js_alert('Érvényes email címet adj meg.');
        return;
    }

    $passwordError = validate_password_policy($pass);
    if ($passwordError !== null) {
        render_js_alert($passwordError);
        return;
    }

    $stmt = $conn->prepare('SELECT id FROM users WHERE felhasznalonev = ? LIMIT 1');
    $stmt->bind_param('s', $felh);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        render_js_alert('A felhasználónév már foglalt.');
        return;
    }

    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        render_js_alert('Ezzel az email címmel már regisztráltak.');
        return;
    }

    $userDirectory = __DIR__ . '/users/' . $felh;
    $profileDirectory = $userDirectory . '/profilePic';
    $adDirectory = $userDirectory . '/adPic';

    foreach ([$profileDirectory, $adDirectory] as $directory) {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            render_js_alert('Nem sikerult letrehozni a felhasznaloi mappakat.');
            return;
        }
    }

    $hashedPass = password_hash($pass, PASSWORD_DEFAULT);
    $defaultProfileImage = 'default.jpg';
    $stmt = $conn->prepare('
        INSERT INTO users (vezeteknev, keresztnev, felhasznalonev, email, password, prof_img)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->bind_param('ssssss', $vezeteknev, $keresztnev, $felh, $email, $hashedPass, $defaultProfileImage);
    $stmt->execute();

    app_redirect('reg_log.php?registered=1');
}

function adUpload(
    int $userid,
    string $title,
    string $location,
    string $description,
    int $category,
    array $uploadedFiles
): void {
    global $conn;

    $mainPic = $uploadedFiles[0] ?? 'default.jpg';
    $secondPic = $uploadedFiles[1] ?? 'default.jpg';
    $thirdPic = $uploadedFiles[2] ?? 'default.jpg';

    $stmt = $conn->prepare('
        INSERT INTO posts (userid, title, location, text, category, mainPic, secondPic, thirdPic, status, reports)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0)
    ');
    $stmt->bind_param(
        'isssisss',
        $userid,
        $title,
        $location,
        $description,
        $category,
        $mainPic,
        $secondPic,
        $thirdPic
    );
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        app_redirect('siker.php?page=3');
    }

    app_redirect('siker.php?page=4');
}

function save_uploaded_image(array $file, string $directory, int $maxBytes = 5242880): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('A kép feltöltése megszakadt.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    $size = (int)($file['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('A feltoltott fajl nem ervenyes.');
    }

    if ($size <= 0 || $size > $maxBytes) {
        throw new RuntimeException('A kép legfeljebb 5 MB lehet.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $tmpName) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    if ($mimeType === false || !isset($allowedMimeTypes[$mimeType]) || @getimagesize($tmpName) === false) {
        throw new RuntimeException('Csak valódi JPG, PNG, GIF vagy WEBP kép tölthető fel.');
    }

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('A célmappa nem hozható létre.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
    $destination = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('A kép mentése sikertelen.');
    }

    return $fileName;
}
