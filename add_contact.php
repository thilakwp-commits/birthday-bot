
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

verify_csrf();

$error = "";

$name = "";
$mobile = "";
$birth = "";
$notes = "";
$consent = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $mobile = preg_replace('/\s+/', '', $_POST["mobile"] ?? "");
    $birth = $_POST["birth_date"] ?? "";
    $notes = trim($_POST["notes"] ?? "");
    $consent = isset($_POST["whatsapp_consent"]) ? 1 : 0;

    if ($name === "" || $mobile === "" || $birth === "") {

        $error = "සියලුම අත්‍යවශ්‍ය තොරතුරු ඇතුළත් කරන්න.";

    } elseif (!preg_match('/^\+?[0-9]{9,15}$/', $mobile)) {

        $error = "නිවැරදි Mobile Number එකක් ඇතුළත් කරන්න.";

    } elseif (!$consent) {

        $error = "WhatsApp පණිවිඩ සඳහා පුද්ගලයාගේ කැමැත්ත ලබාගන්න.";

    } else {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO contacts
                (full_name, mobile, birth_date, notes, whatsapp_consent)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $mobile,
                $birth,
                $notes,
                $consent
            ]);

            header("Location: contacts.php?added=1");
            exit;

        } catch (PDOException $e) {

            $error = "තොරතුරු සුරැකීමේදී දෝෂයක් ඇති විය.";
        }
    }
}

$page_title = "Add Birthday Person";

require_once __DIR__ . "/header.php";
?>

<style>

/* =====================================
   ADD CONTACT - DARK BLUE DESIGN
===================================== */

.add-contact-card {
    background: #131e32;
    border: 1px solid #263650;
    border-radius: 12px;
    padding: 25px;
    max-width: 850px;
    margin: 10px auto 25px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.25);
}

.add-contact-card h3 {
    color: #ffd700;
    margin: 0 0 22px;
    padding-bottom: 13px;
    border-bottom: 1px solid #66552c;
    font-size: 20px;
}

.add-contact-card label {
    display: block;
    color: #d6bd7b;
    font-weight: 600;
    margin: 17px 0 8px;
}

.add-contact-card input[type="text"],
.add-contact-card input[type="date"],
.add-contact-card textarea {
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

.add-contact-card input:focus,
.add-contact-card textarea:focus {
    border-color: #ffd700;
    box-shadow: 0 0 5px rgba(255,215,0,0.2);
}

.add-contact-card input[type="date"] {
    color-scheme: dark;
}

.add-contact-card textarea {
    min-height: 100px;
    resize: vertical;
}

.add-contact-card input::placeholder,
.add-contact-card textarea::placeholder {
    color: #8795aa;
}

.consent-box {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #172238;
    border: 1px solid #354968;
    border-radius: 8px;
    padding: 14px;
    margin-top: 22px;
}

.add-contact-card .consent-box label {
    color: #ffffff;
    margin: 0;
    font-weight: normal;
    line-height: 1.6;
    cursor: pointer;
}

.consent-box input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-top: 3px;
    accent-color: #ffd700;
    cursor: pointer;
    flex-shrink: 0;
}

.add-contact-error {
    background: #512626;
    color: #ffcccc;
    border: 1px solid #963d3d;
    padding: 12px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.add-contact-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.add-contact-actions button {
    background: linear-gradient(135deg, #b99742, #80651f);
    color: #ffffff;
    border: 1px solid #d6bd7b;
    padding: 12px 28px;
    border-radius: 7px;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
}

.add-contact-actions button:hover {
    background: linear-gradient(135deg, #d6bd7b, #a18432);
}

.add-contact-actions a {
    display: inline-block;
    background: #263650;
    color: #ffffff;
    text-decoration: none;
    border: 1px solid #526783;
    padding: 12px 25px;
    border-radius: 7px;
}

.add-contact-actions a:hover {
    background: #354968;
}

@media(max-width:600px) {

    .add-contact-card {
        padding: 16px;
    }

    .add-contact-actions {
        flex-direction: column;
    }

    .add-contact-actions button,
    .add-contact-actions a {
        text-align: center;
        width: 100%;
        box-sizing: border-box;
    }
}

</style>

<div class="add-contact-card">

    <h3>👤 පුද්ගල තොරතුරු ඇතුළත් කරන්න</h3>

    <?php if ($error !== ""): ?>
        <div class="add-contact-error">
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
            placeholder="සම්පූර්ණ නම ඇතුළත් කරන්න"
            value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label>Mobile Number *</label>

        <input
            type="text"
            name="mobile"
            placeholder="94771234567"
            value="<?= htmlspecialchars($mobile, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label>උපන් දිනය *</label>

        <input
            type="date"
            name="birth_date"
            value="<?= htmlspecialchars($birth, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label>වෙනත් තොරතුරු</label>

        <textarea
            name="notes"
            placeholder="අමතර තොරතුරු ඇතුළත් කරන්න..."
        ><?= htmlspecialchars($notes, ENT_QUOTES, "UTF-8") ?></textarea>

        <div class="consent-box">

            <input
                type="checkbox"
                id="whatsapp_consent"
                name="whatsapp_consent"
                value="1"
                <?= $consent ? "checked" : "" ?>
                required
            >

            <label for="whatsapp_consent">
                WhatsApp සුබපැතුම් ලබාගැනීමට පුද්ගලයා කැමැත්ත ලබාදී ඇත.
            </label>

        </div>

        <div class="add-contact-actions">

            <button type="submit">
                💾 Save Details
            </button>

            <a href="contacts.php">
                ← Back to Contact List
            </a>

        </div>

    </form>

</div>

<?php require_once __DIR__ . "/footer.php"; ?>
