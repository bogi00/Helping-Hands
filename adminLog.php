<?php
require_once __DIR__ . '/functions.php';

if (isset($_POST['loginbtn'])) {

    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    if (empty($user) || empty($pass)) {
        echo "<script>alert('Minden mezőt ki kell tölteni!');</script>";
    } else {

        $stmt = $conn->prepare("SELECT id, adminName, adminPass FROM admins WHERE adminName = ?");
        $stmt->bind_param("s", $user);
        $stmt->execute();

        $eredmeny = $stmt->get_result();

        if ($eredmeny->num_rows == 1) {

            $admin = $eredmeny->fetch_assoc();

            if (verify_admin_password($admin, $pass)) {
                session_regenerate_id(true);
                $_SESSION['admin'] = $admin['id'];
                $_SESSION['adminName'] = $admin['adminName'];

                app_redirect("admin.php");
            } else {
                echo "<script>alert('Helytelen jelszó!');</script>";
            }

        } else {
            echo "<script>alert('Nem találtunk ilyen felhasználónevet!');</script>";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <title>Helping Hands Admin</title>
    <meta name="robots" content="noindex, nofollow" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
</head>

<body>

<div class="container formContainer">
    <h2>ADMIN BELÉPÉS</h2>

    <form method="post" action="adminLog.php">
        <div class="mb-3 mt-3">
            <label for="username" class="form-label">Felhasználónév:</label>
            <input 
                type="text" 
                class="form-control" 
                id="username" 
                placeholder="Felhasználóneved" 
                name="username"
                required
            >
        </div>

        <div class="mb-3">
            <label for="pwd" class="form-label">Jelszó:</label>
            <input 
                type="password" 
                class="form-control" 
                id="pwd" 
                placeholder="Jelszavad" 
                name="password"
                required
            >
        </div>

        <button type="submit" name="loginbtn" class="btn btn-primary">
            Bejelentkezés
        </button>

        <a href="index.php">Vissza a főoldalra</a>
    </form>
</div>

<script src="js/jquery-3.3.1.min.js"></script>
<script src="js/bootstrap.min.js"></script>

</body>
</html>

<style>
    .formContainer {
        width: 30%;
        margin-top: 50px;
        padding: 20px;
        background-color: #d3d3d3;
        border-radius: 5px;
        box-shadow: 10px 10px 5px gray;
    }

    h2 {
        text-align: center;
    }

    @media (max-width: 768px) {
        .formContainer {
            width: 80%;
            margin-left: 10%;
        }
    }
</style>
