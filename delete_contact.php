
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contacts.php");
    exit;
}

verify_csrf();

$id = (int)($_POST["id"] ?? 0);

try {
    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: contacts.php?deleted=1");
    exit;

} catch (PDOException $e) {
    exit("මෙම පුද්ගලයා ඉවත් කළ නොහැක. අදාළ වාර්තා තිබිය හැක.");
}
?>
