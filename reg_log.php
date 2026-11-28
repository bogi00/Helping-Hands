<?php

require_once __DIR__ . '/functions.php';

if (isset($_GET['registered'])) {
    render_js_alert('A regisztráció sikeres. Most már be tudsz jelentkezni.');
}

if (isset($_POST['loginbtn'])) {
    $email = trim($_POST['email'] ?? '');
    $pass = (string)($_POST['password'] ?? '');

    if ($email === '' || $pass === '') {
        render_js_alert('Minden mezőt ki kell tölteni.');
    } else {
        $stmt = $conn->prepare('
            SELECT id, email, vezeteknev, keresztnev, felhasznalonev, password
            FROM users
            WHERE email = ?
            LIMIT 1
        ');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $felhasznalo = $stmt->get_result()->fetch_assoc();

        if ($felhasznalo && verify_user_password($felhasznalo, $pass)) {
            session_regenerate_id(true);
            $_SESSION['id'] = (int)$felhasznalo['id'];
            $_SESSION['email'] = $felhasznalo['email'];
            $_SESSION['vezeteknev'] = $felhasznalo['vezeteknev'];
            $_SESSION['keresztnev'] = $felhasznalo['keresztnev'];
            $_SESSION['felhasznalonev'] = $felhasznalo['felhasznalonev'];

            foreach (['userID', 'userEmail', 'userVeznev', 'userKernev', 'userFelhnev'] as $legacyCookie) {
                setcookie($legacyCookie, '', time() - 3600, '/');
            }

            app_redirect('index.php?id=' . (int)$felhasznalo['id']);
        }

        render_js_alert('Hibás email cím vagy jelszó.');
    }
}

if (isset($_POST['registbtn'])) {
    Reg(
        (string)($_POST['vezeteknev'] ?? ''),
        (string)($_POST['keresztnev'] ?? ''),
        (string)($_POST['felhasznalonev'] ?? ''),
        (string)($_POST['email'] ?? ''),
        (string)($_POST['password'] ?? '')
    );
}

?>
<!DOCTYPE html>
<html lang="hu">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <script src="https://kit.fontawesome.com/6881cff645.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/log_reg_style.css" type="text/css">
    <title>HelpingHands</title>
    <link rel="apple-touch-icon" sizes="180x180" href="img/fav/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="img/fav/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="img/fav/favicon-16x16.png">
    <link rel="manifest" href="img/fav/site.webmanifest">
  </head>
  <body>
    <div class="container">
      <div class="forms-container">
        <div class="signin-signup">
          <form method="post" action="reg_log.php" class="sign-in-form">
            <h2 class="title">Bejelentkezés</h2>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="email" placeholder="Email" name="email" required />
            </div>
            <div class="input-field">
              <i class="fas fa-lock"></i>
              <input type="password" placeholder="Jelszó" name="password" required />
            </div>
            <input type="submit" value="BEJELENTKEZEK" class="btn solid logbtn" name="loginbtn" />
            <a href="passReminder.php" class="al">Elfelejtettem a jelszavam</a>
            <br>
            <a href="index.php" class="al">Vissza a főoldalra</a>
          </form>

          <form method="post" action="reg_log.php" class="sign-up-form">
            <h2 class="title">Regisztráció</h2>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="text" placeholder="Vezetéknév" name="vezeteknev" required />
            </div>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="text" placeholder="Keresztnév" name="keresztnev" required />
            </div>
            <div class="input-field">
              <i class="fas fa-user"></i>
              <input type="text" placeholder="Felhasználónév" name="felhasznalonev" maxlength="20" required />
            </div>
            <div class="input-field">
              <i class="fas fa-envelope"></i>
              <input type="email" placeholder="Email" name="email" required />
            </div>
            <div class="input-field">
              <i class="fas fa-lock"></i>
              <input type="password" id="password" placeholder="Jelszó" name="password" required />
            </div>
            <div class="pass">
              <label><span id="length-check"></span> A jelszavad legalább 8 karakter legyen.</label><br>
              <label><span id="upper-check"></span> A jelszavad tartalmazzon minimum egy nagybetűt.</label>
            </div>
            <div class="checksty">
              <input type="checkbox" required> Az <a href="dataSec.html" target="_blank">Adatvédelmi nyilatkozatot</a> és a <a href="rules.html" target="_blank">Szabályzatot</a> elolvastam és elfogadom.
            </div>
            <input type="submit" class="btn" value="REGISZTRÁLOK" name="registbtn" />
            <a href="index.php" class="al">Vissza a főoldalra</a>
          </form>
        </div>
      </div>

      <div class="panels-container">
        <div class="panel left-panel">
          <div class="content">
            <h3>Nincs még fiókod?</h3>
            <p>A "Regisztráció" gombra nyomva új fiókot hozhatsz létre.</p>
            <button class="btn transparent" id="sign-up-btn">REGISZTRÁCIÓ</button>
          </div>
        </div>
        <div class="panel right-panel">
          <div class="content">
            <h3>Van már fiókod?</h3>
            <p>A "Bejelentkezés" gombra nyomva beléphetsz.</p>
            <button class="btn transparent" id="sign-in-btn">BEJELENTKEZÉS</button>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
<script>
  function containsUppercase(str) {
    return /[A-Z]/.test(str);
  }

  function validatePassword() {
    var password = document.getElementById('password').value;
    if (password.length >= 8 && containsUppercase(password)) {
      return true;
    }

    alert('A jelszónak legalább 8 karakter hosszúságúnak kell lennie és tartalmaznia kell legalább egy nagybetűt.');
    return false;
  }

  document.getElementById('password').addEventListener('keyup', function (e) {
    var password = e.target.value;
    document.getElementById('length-check').innerHTML = password.length >= 8 ? 'OK' : '';
    document.getElementById('upper-check').innerHTML = containsUppercase(password) ? 'OK' : '';
  });

  document.querySelector('.sign-up-form').addEventListener('submit', function (e) {
    if (!validatePassword()) {
      e.preventDefault();
    }
  });
</script>
<script src="js/app.js"></script>
<style>
  .al {
    color: black;
    text-decoration: none;
  }

  .al:hover {
    color: #7fad39;
  }

  @media (max-width: 768px) {
    .pass {
      height: 110px;
    }
  }
</style>
