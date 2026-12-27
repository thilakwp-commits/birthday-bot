
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    exit("Invalid Contact ID.");
}

$stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    exit("Contact not found.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $name = trim($_POST["full_name"] ?? "");
    $mobile = preg_replace('/\s+/', '', $_POST["mobile"] ?? "");
    $birth = $_POST["birth_date"] ?? "";
    $notes = trim($_POST["notes"] ?? "");
    $consent = isset($_POST["whatsapp_consent"]) ? 1 : 0;

    if (
        $name === "" ||
        $birth === "" ||
        !preg_match('/^\+?[0-9]{9,15}$/', $mobile)
    ) {

        $error = "කරුණාකර නිවැරදි තොරතුරු ඇතුළත් කරන්න.";

    } else {

        $update = $pdo->prepare(
            "UPDATE contacts SET
                full_name = ?,
                mobile = ?,
                birth_date = ?,
                notes = ?,
                whatsapp_consent = ?
             WHERE id = ?"
        );

        $update->execute([
            $name,
            $mobile,
            $birth,
            $notes,
            $consent,
            $id
        ]);

        header("Location: contacts.php?updated=1");
        exit;
    }

    // Keep entered values if validation fails
    $c["full_name"] = $name;
    $c["mobile"] = $mobile;
    $c["birth_date"] = $birth;
    $c["notes"] = $notes;
    $c["whatsapp_consent"] = $consent;
}

$page_title = "Edit Birthday Contact";

require_once __DIR__ . "/header.php";
?>

<style>

/* =====================================
   EDIT CONTACT - DARK BLUE DESIGN
===================================== */

.edit-contact-card {
    background: #131e32;
    border: 1px solid #263650;
    border-radius: 12px;
    padding: 25px;
    max-width: 850px;
    margin: 10px auto 25px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.25);
}

.edit-contact-card h3 {
    color: #ffd700;
    margin: 0 0 22px;
    padding-bottom: 13px;
    border-bottom: 1px solid #66552c;
    font-size: 20px;
}

.edit-contact-card label {
    display: block;
    color: #d6bd7b;
    font-weight: 600;
    margin: 17px 0 8px;
}

.edit-contact-card input[type="text"],
.edit-contact-card input[type="date"],
.edit-contact-card textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 14px;
    background: #0b1120;
    color: #ffffff;
    border: 1px solid #354968;
    border-radius: 7px;
    outline: none;
    font-size: 15px;
    font-family: inherit;
}

.edit-contact-card input:focus,
.edit-contact-card textarea:focus {
    border-color: #ffd700;
    box-shadow: 0 0 5px rgba(255,215,0,0.2);
}

.edit-contact-card input[type="date"] {
    color-scheme: dark;
}

.edit-contact-card textarea {
    min-height: 100px;
    resize: vertical;
}

.edit-contact-card input::placeholder,
.edit-contact-card textarea::placeholder {
    color: #8795aa;
}

.edit-consent-box {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #172238;
    border: 1px solid #354968;
    border-radius: 8px;
    padding: 14px;
    margin-top: 22px;
}

.edit-contact-card .edit-consent-box label {
    color: #ffffff;
    margin: 0;
    font-weight: normal;
    line-height: 1.6;
    cursor: pointer;
}

.edit-consent-box input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-top: 3px;
    accent-color: #ffd700;
    cursor: pointer;
    flex-shrink: 0;
}

.edit-contact-error {
    background: #512626;
    color: #ffcccc;
    border: 1px solid #963d3d;
    padding: 12px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.edit-contact-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.edit-contact-actions button {
    background: linear-gradient(135deg, #b99742, #80651f);
    color: #ffffff;
    border: 1px solid #d6bd7b;
    padding: 12px 28px;
    border-radius: 7px;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
}

.edit-contact-actions button:hover {
    background: linear-gradient(135deg, #d6bd7b, #a18432);
}

.edit-contact-actions a {
    display: inline-block;
    background: #263650;
    color: #ffffff;
    text-decoration: none;
    border: 1px solid #526783;
    padding: 12px 25px;
    border-radius: 7px;
}

.edit-contact-actions a:hover {
    background: #354968;
}

@media(max-width:600px) {

    .edit-contact-card {
        padding: 16px;
    }

    .edit-contact-actions {
        flex-direction: column;
    }

    .edit-contact-actions button,
    .edit-contact-actions a {
        text-align: center;
        width: 100%;
        box-sizing: border-box;
    }
}

</style>

<div class="edit-contact-card">

    <h3>✏️ පුද්ගල තොරතුරු සංස්කරණය</h3>

    <?php if ($error !== ""): ?>
        <div class="edit-contact-error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>සම්පූර්ණ නම *</label>

        <input
            type="text"
            name="full_name"
            required
            value="<?= htmlspecialchars($c["full_name"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>Mobile Number *</label>

        <input
            type="text"
            name="mobile"
            required
            value="<?= htmlspecialchars($c["mobile"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>උපන් දිනය *</label>

        <input
            type="date"
            name="birth_date"
            required
            value="<?= htmlspecialchars($c["birth_date"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>වෙනත් තොරතුරු</label>

        <textarea name="notes"><?= htmlspecialchars(
            $c["notes"] ?? "",
            ENT_QUOTES,
            "UTF-8"
        ) ?></textarea>

        <div class="edit-consent-box">

            <input
                type="checkbox"
                id="whatsapp_consent"
                name="whatsapp_consent"
                value="1"
                <?= !empty($c["whatsapp_consent"]) ? "checked" : "" ?>
            >

            <label for="whatsapp_consent">
                WhatsApp පණිවිඩ සඳහා කැමැත්ත ලබාදී ඇත.
            </label>

        </div>

        <div class="edit-contact-actions">

            <button type="submit">
                💾 Update Details
            </button>

            <a href="contacts.php">
                ✖ Cancel
            </a>

        </div>

    </form>

</div>

<?php require_once __DIR__ . "/footer.php"; ?>
