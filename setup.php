
<?php
require_once "config/db.php";

$count = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

$message = "";

if ($count > 0) {
    die("Admin account already exists. Setup is disabled.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || strlen($password) < 8) {
        $message = "Username ඇතුළත් කරන්න. Password අක්ෂර 8කට වැඩි විය යුතුයි.";
    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO admins (username, password) VALUES (?, ?)"
        );

        $stmt->execute([$username, $hash]);

        header("Location: index.php?setup=success");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Setup</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="login-box">
<h2>Birthday Wishes Bot</h2>
<h3>Admin ගිණුම සාදන්න</h3>

<p style="color:red">
<?= htmlspecialchars($message) ?>
</p>

<form method="POST">
<label>Username</label>
<input type="text" name="username" required>

<label>Password</label>
<input type="password" name="password" minlength="8" required>

<button type="submit">Create Admin</button>
</form>
</div>

</body>
</html>
