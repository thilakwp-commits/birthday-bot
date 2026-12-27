
<?php
session_start();
require_once __DIR__ . "/config/db.php";

if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin["password"])) {

        session_regenerate_id(true);

        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_username"] = $admin["username"];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Username හෝ Password වැරදියි.";
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Birthday Wishes Bot - Admin Login</title>

<link rel="stylesheet" href="style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    background:
        radial-gradient(circle at top, #1e3a5f 0%, #0b1120 55%, #070c16 100%);
    font-family: "Noto Sans Sinhala", Arial, sans-serif;
    color: #ffffff;
}

.login-box {
    width: 100%;
    max-width: 420px;
    padding: 38px 32px;
    background: linear-gradient(145deg, #172943, #101a2d);
    border: 1px solid #344966;
    border-top: 4px solid #d6b65c;
    border-radius: 16px;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.55);
    text-align: center;
}

.login-icon {
    font-size: 55px;
    margin-bottom: 12px;
}

.login-box h2 {
    margin: 0 0 10px;
    color: #ffd700;
    font-size: 25px;
    font-weight: 700;
}

.login-box p.subtitle {
    color: #bdcbe0;
    margin: 0 0 28px;
    font-size: 15px;
}

.login-box label {
    display: block;
    text-align: left;
    margin: 16px 0 8px;
    color: #e5edf8;
    font-size: 14px;
    font-weight: 600;
}

.login-box input {
    width: 100%;
    padding: 13px 14px;
    background: #0b1526;
    border: 1px solid #405674;
    border-radius: 8px;
    color: #ffffff;
    font-size: 15px;
    outline: none;
    transition: 0.2s;
}

.login-box input:focus {
    border-color: #d6b65c;
    box-shadow: 0 0 0 3px rgba(214, 182, 92, 0.15);
}

.login-box button {
    width: 100%;
    margin-top: 25px;
    padding: 13px;
    border: none;
    border-radius: 8px;
    background: linear-gradient(135deg, #d6b65c, #a98532);
    color: #101827;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.login-box button:hover {
    background: linear-gradient(135deg, #f3d77e, #c6a044);
    transform: translateY(-2px);
}

.error {
    padding: 10px;
    margin: 15px 0;
    border-radius: 7px;
    background: rgba(180, 45, 45, 0.18);
    border: 1px solid rgba(255, 90, 90, 0.4);
    color: #ff9999;
    font-size: 14px;
}

.success {
    padding: 10px;
    margin: 15px 0;
    border-radius: 7px;
    background: rgba(35, 150, 90, 0.18);
    border: 1px solid rgba(80, 210, 130, 0.4);
    color: #8df0b2;
    font-size: 14px;
}

.login-footer {
    margin-top: 25px;
    padding-top: 16px;
    border-top: 1px solid #344966;
    color: #9aabc2;
    font-size: 12px;
}

@media (max-width: 480px) {
    .login-box {
        padding: 30px 22px;
    }

    .login-box h2 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="login-box">

    <div class="login-icon">🎂</div>

    <h2>Birthday Wishes Bot</h2>

    <p class="subtitle">Admin Login</p>

    <?php if (isset($_GET["setup"])): ?>
        <div class="success">
            Admin ගිණුම සාර්ථකව සාදන ලදී.
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            autocomplete="username"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
        >

        <button type="submit">Login</button>

    </form>

    <div class="login-footer">
        Birthday Wishes Management System
    </div>

</div>

</body>
</html>
