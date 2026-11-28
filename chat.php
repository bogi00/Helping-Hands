<?php

require_once __DIR__ . '/functions.php';

$userId = require_login();
$selectedThreadId = null;

$postId = filter_var($_GET['postid'] ?? null, FILTER_VALIDATE_INT);
if ($postId !== false && $postId !== null && $postId > 0) {
    $stmt = $conn->prepare('
        SELECT posts.id, posts.userid, posts.title, posts.status
        FROM posts
        WHERE posts.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();

    if (!$post || (int)$post['status'] === 2) {
        app_redirect('hirdetesek.php');
    }

    $ownerId = (int)$post['userid'];
    if ($ownerId === $userId) {
        app_redirect('chat.php');
    }

    $stmt = $conn->prepare('
        INSERT INTO chat_threads (post_id, requester_id, owner_id)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
    ');
    $stmt->bind_param('iii', $postId, $userId, $ownerId);
    $stmt->execute();

    app_redirect('chat.php?threadid=' . (int)$conn->insert_id);
}

if (isset($_POST['chat-send-btn'])) {
    $selectedThreadId = filter_var($_POST['thread_id'] ?? null, FILTER_VALIDATE_INT);
    $messageText = trim((string)($_POST['message'] ?? ''));

    if ($selectedThreadId === false || $selectedThreadId === null || $selectedThreadId < 1) {
        http_response_code(400);
        exit('Érvénytelen beszélgetés.');
    }

    $stmt = $conn->prepare('
        SELECT id
        FROM chat_threads
        WHERE id = ? AND (owner_id = ? OR requester_id = ?)
        LIMIT 1
    ');
    $stmt->bind_param('iii', $selectedThreadId, $userId, $userId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(403);
        exit('Nincs jogosultság ehhez a beszélgetéshez.');
    }

    if ($messageText === '') {
        render_js_alert('Az üzenet nem lehet üres.');
    } elseif (strlen($messageText) > 1000) {
        render_js_alert('Az üzenet legfeljebb 1000 karakter lehet.');
    } else {
        $stmt = $conn->prepare('
            INSERT INTO chat_messages (thread_id, sender_id, message)
            VALUES (?, ?, ?)
        ');
        $stmt->bind_param('iis', $selectedThreadId, $userId, $messageText);
        $stmt->execute();

        $stmt = $conn->prepare('UPDATE chat_threads SET updated_at = NOW() WHERE id = ?');
        $stmt->bind_param('i', $selectedThreadId);
        $stmt->execute();

        app_redirect('chat.php?threadid=' . $selectedThreadId);
    }
}

$stmt = $conn->prepare('
    SELECT
        chat_threads.*,
        posts.title AS post_title,
        posts.status AS post_status,
        owner.keresztnev AS owner_firstname,
        owner.vezeteknev AS owner_lastname,
        owner.felhasznalonev AS owner_username,
        requester.keresztnev AS requester_firstname,
        requester.vezeteknev AS requester_lastname,
        requester.felhasznalonev AS requester_username,
        (
            SELECT chat_messages.message
            FROM chat_messages
            WHERE chat_messages.thread_id = chat_threads.id
            ORDER BY chat_messages.id DESC
            LIMIT 1
        ) AS last_message,
        (
            SELECT COUNT(*)
            FROM chat_messages
            WHERE chat_messages.thread_id = chat_threads.id
                AND chat_messages.sender_id <> ?
                AND chat_messages.is_read = 0
        ) AS unread_count
    FROM chat_threads
    INNER JOIN posts ON posts.id = chat_threads.post_id
    INNER JOIN users owner ON owner.id = chat_threads.owner_id
    INNER JOIN users requester ON requester.id = chat_threads.requester_id
    WHERE chat_threads.owner_id = ? OR chat_threads.requester_id = ?
    ORDER BY chat_threads.updated_at DESC, chat_threads.id DESC
');
$stmt->bind_param('iii', $userId, $userId, $userId);
$stmt->execute();
$threads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if ($selectedThreadId === null) {
    $selectedThreadId = filter_var($_GET['threadid'] ?? null, FILTER_VALIDATE_INT);
}

if (($selectedThreadId === false || $selectedThreadId === null || $selectedThreadId < 1) && $threads !== []) {
    $selectedThreadId = (int)$threads[0]['id'];
}

$selectedThread = null;
$messages = [];

if ($selectedThreadId !== false && $selectedThreadId !== null && $selectedThreadId > 0) {
    $stmt = $conn->prepare('
        SELECT
            chat_threads.*,
            posts.title AS post_title,
            posts.status AS post_status,
            owner.keresztnev AS owner_firstname,
            owner.vezeteknev AS owner_lastname,
            owner.felhasznalonev AS owner_username,
            requester.keresztnev AS requester_firstname,
            requester.vezeteknev AS requester_lastname,
            requester.felhasznalonev AS requester_username
        FROM chat_threads
        INNER JOIN posts ON posts.id = chat_threads.post_id
        INNER JOIN users owner ON owner.id = chat_threads.owner_id
        INNER JOIN users requester ON requester.id = chat_threads.requester_id
        WHERE chat_threads.id = ? AND (chat_threads.owner_id = ? OR chat_threads.requester_id = ?)
        LIMIT 1
    ');
    $stmt->bind_param('iii', $selectedThreadId, $userId, $userId);
    $stmt->execute();
    $selectedThread = $stmt->get_result()->fetch_assoc() ?: null;

    if ($selectedThread === null) {
        http_response_code(403);
        exit('Nincs jogosultság ehhez a beszélgetéshez.');
    }

    $stmt = $conn->prepare('
        UPDATE chat_messages
        SET is_read = 1
        WHERE thread_id = ? AND sender_id <> ?
    ');
    $stmt->bind_param('ii', $selectedThreadId, $userId);
    $stmt->execute();

    $stmt = $conn->prepare('
        SELECT
            chat_messages.*,
            users.keresztnev,
            users.vezeteknev,
            users.felhasznalonev
        FROM chat_messages
        INNER JOIN users ON users.id = chat_messages.sender_id
        WHERE chat_messages.thread_id = ?
        ORDER BY chat_messages.created_at ASC, chat_messages.id ASC
    ');
    $stmt->bind_param('i', $selectedThreadId);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function chat_partner_name(array $thread, int $userId): string
{
    if ((int)$thread['owner_id'] === $userId) {
        return trim($thread['requester_firstname'] . ' ' . $thread['requester_lastname']) ?: $thread['requester_username'];
    }

    return trim($thread['owner_firstname'] . ' ' . $thread['owner_lastname']) ?: $thread['owner_username'];
}

?>
<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Helping Hands chat">
    <meta name="keywords" content="Helping Hands, chat, üzenetek">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="robots" content="noindex, nofollow" />
    <title>Helping Hands - Üzenetek</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <link rel="stylesheet" href="css/sajat_css.css" type="text/css">
    <link rel="stylesheet" href="css/logBtn.css" type="text/css">
    <link rel="stylesheet" href="css/chat.css" type="text/css">
    <link rel="apple-touch-icon" sizes="180x180" href="img/fav/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="img/fav/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="img/fav/favicon-16x16.png">
    <link rel="manifest" href="img/fav/site.webmanifest">
</head>

<body>
    <div id="headerOne">
        <?php include 'header.php'; ?>
    </div>

    <main class="chat-page">
        <div class="chat-layout">
            <aside class="chat-list" aria-label="Beszélgetések">
                <h2>Üzenetek</h2>

                <?php if ($threads === []): ?>
                    <p class="chat-empty">Még nincs beszélgetésed. Nyiss meg egy hirdetést, és küldj üzenetet a hirdetőnek.</p>
                <?php endif; ?>

                <?php foreach ($threads as $thread): ?>
                    <?php
                        $isActive = (int)$thread['id'] === (int)$selectedThreadId;
                        $preview = $thread['last_message'] ?: 'Még nincs üzenet.';
                        if (strlen($preview) > 70) {
                            $preview = substr($preview, 0, 70) . '...';
                        }
                    ?>
                    <a class="chat-thread <?= $isActive ? 'active' : ''; ?>" href="chat.php?threadid=<?= (int)$thread['id']; ?>">
                        <span class="chat-thread-title"><?= e(chat_partner_name($thread, $userId)); ?></span>
                        <span class="chat-thread-post"><?= e($thread['post_title']); ?></span>
                        <span class="chat-thread-preview"><?= e($preview); ?></span>
                        <?php if ((int)$thread['unread_count'] > 0): ?>
                            <span class="chat-badge"><?= (int)$thread['unread_count']; ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </aside>

            <section class="chat-window" aria-label="Aktív beszélgetés">
                <?php if ($selectedThread === null): ?>
                    <div class="chat-placeholder">
                        <h1>Válassz beszélgetést</h1>
                        <p>Itt jelennek meg a hirdetésekhez kapcsolódó privát üzeneteid.</p>
                    </div>
                <?php else: ?>
                    <div class="chat-header">
                        <div>
                            <h1><?= e(chat_partner_name($selectedThread, $userId)); ?></h1>
                            <a href="hirdetes.php?postid=<?= (int)$selectedThread['post_id']; ?>">
                                <?= e($selectedThread['post_title']); ?>
                            </a>
                        </div>
                        <?php if ((int)$selectedThread['post_status'] === 2): ?>
                            <span class="chat-status blocked">Letiltott hirdetés</span>
                        <?php else: ?>
                            <span class="chat-status">Aktív beszélgetés</span>
                        <?php endif; ?>
                    </div>

                    <div class="chat-messages">
                        <?php if ($messages === []): ?>
                            <p class="chat-empty">Írj egy rövid üzenetet, hogy elinduljon a beszélgetés.</p>
                        <?php endif; ?>

                        <?php foreach ($messages as $message): ?>
                            <?php $isOwnMessage = (int)$message['sender_id'] === $userId; ?>
                            <article class="chat-message <?= $isOwnMessage ? 'own' : 'partner'; ?>">
                                <div class="chat-message-meta">
                                    <?= e(trim($message['keresztnev'] . ' ' . $message['vezeteknev']) ?: $message['felhasznalonev']); ?>
                                    · <?= e($message['created_at']); ?>
                                </div>
                                <div class="chat-message-body"><?= nl2br(e($message['message'])); ?></div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ((int)$selectedThread['post_status'] !== 2): ?>
                        <form class="chat-form" method="post" action="chat.php?threadid=<?= (int)$selectedThread['id']; ?>">
                            <input type="hidden" name="thread_id" value="<?= (int)$selectedThread['id']; ?>">
                            <textarea name="message" maxlength="1000" placeholder="Írd ide az üzeneted..." required></textarea>
                            <button class="custom-btn btn-5" name="chat-send-btn">Küldés</button>
                        </form>
                    <?php else: ?>
                        <p class="chat-empty">Letiltott hirdetésnél új üzenet már nem küldhető.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <div id="footerOne">
        <?php include 'footer.php'; ?>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
