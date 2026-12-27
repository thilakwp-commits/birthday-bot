
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

$page_title = "Today's Birthdays";

$message = "";
$message_type = "success";

/* =========================================
   BIRTHDAY MESSAGE GENERATOR
========================================= */
function generateBirthdayMessage($name)
{
    return $name . "\n\n"
        . "🎂 Happy Birthday! 🎂\n\n"
        . "May your life be filled with happiness, prosperity, good health, and a wonderful year ahead filled with success and the fulfillment of all your good wishes!\n\n"
        . "Wishing you a very Happy Birthday! ❤️\n\n"
        . "Buddhist Affairs Section\n"
        . "Divisional Secretariat\n"
        . "Kuliyapitiya West";
}

/* =========================================
   MARK AS SENT
========================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $id = (int)($_POST["contact_id"] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT * FROM contacts
         WHERE id = ?
         AND whatsapp_consent = 1
         AND DATE_FORMAT(birth_date,'%m-%d') =
             DATE_FORMAT(CURDATE(),'%m-%d')"
    );

    $stmt->execute([$id]);
    $person = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$person) {

        $message = "පුද්ගලයා හමු නොවීය හෝ WhatsApp කැමැත්ත ලබාදී නැත.";
        $message_type = "error";

    } else {

        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM message_logs
             WHERE contact_id = ?
             AND sent_date = CURDATE()
             AND status = 'Sent'"
        );

        $check->execute([$id]);

        if ($check->fetchColumn() > 0) {

            $message = "අද මෙම පුද්ගලයාට පණිවිඩයක් යැවූ බව වාර්තා වී ඇත.";
            $message_type = "error";

        } else {

            $text = generateBirthdayMessage($person["full_name"]);

            $log = $pdo->prepare(
                "INSERT INTO message_logs
                (contact_id, message, sent_date, status)
                VALUES (?, ?, CURDATE(), 'Sent')"
            );

            $log->execute([$id, $text]);

            $message = "පණිවිඩය යැවූ බව වාර්තා කරන ලදී.";
            $message_type = "success";
        }
    }
}

/* =========================================
   TODAY'S BIRTHDAYS
========================================= */
$people = $pdo->query(
    "SELECT * FROM contacts
     WHERE DATE_FORMAT(birth_date,'%m-%d') =
           DATE_FORMAT(CURDATE(),'%m-%d')
     ORDER BY full_name"
)->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   PREPARE WHATSAPP INFORMATION
========================================= */
$consentCount = 0;

foreach ($people as &$p) {

    $p["already_sent"] = false;
    $p["whatsapp_url"] = "";

    if (!empty($p["whatsapp_consent"])) {

        $consentCount++;

        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM message_logs
             WHERE contact_id = ?
             AND sent_date = CURDATE()
             AND status = 'Sent'"
        );

        $check->execute([$p["id"]]);

        $p["already_sent"] = $check->fetchColumn() > 0;

        $phone = preg_replace('/\D/', '', $p["mobile"] ?? "");

        if (strlen($phone) === 10 && str_starts_with($phone, "0")) {
            $phone = "94" . substr($phone, 1);
        } elseif (strlen($phone) === 9) {
            $phone = "94" . $phone;
        }

        $validPhone = preg_match('/^94[0-9]{9}$/', $phone);

        if (!$p["already_sent"] && $validPhone) {

            $text = generateBirthdayMessage($p["full_name"]);

            $p["whatsapp_url"] =
                "https://wa.me/" . $phone .
                "?text=" . rawurlencode($text);
        }
    }
}
unset($p);

require_once __DIR__ . "/header.php";
?>

<style>
.birthday-page {
    max-width:1200px;
    margin:auto;
    padding:15px;
    color:#e5e7eb !important;
}

.birthday-page h1 {
    color:#ffffff !important;
    font-size:23px;
}

.birthday-panel {
    background:#131e32 !important;
    border:1px solid #263650;
    border-radius:12px;
    padding:18px;
    margin-bottom:18px;
    color:#ffffff !important;
}

.birthday-panel h2 {
    color:#ffd700 !important;
    font-size:18px;
    margin:0 0 15px;
    padding:12px;
    background:#263650 !important;
    border-radius:8px;
}

.birthday-summary {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:12px;
    margin-bottom:18px;
}

.summary-card {
    background:#172238;
    border:1px solid #30415d;
    border-radius:10px;
    padding:15px;
    text-align:center;
}

.summary-card h3 {
    color:#ffd700 !important;
    font-size:23px;
    margin:0 0 5px;
}

.summary-card p {
    color:#cbd5e1 !important;
    font-size:12px;
    margin:0;
}

.table-scroll {
    width:100%;
    overflow-x:auto;
}

.birthday-table {
    width:100%;
    border-collapse:collapse;
    min-width:850px;
    background:#131e32 !important;
}

.birthday-table th,
.birthday-table td {
    padding:12px 9px;
    border-bottom:1px solid #40516d;
    text-align:left;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    font-size:13px;
    background:#172238 !important;
}

.birthday-table th {
    background:#263650 !important;
    color:#ffd700 !important;
    -webkit-text-fill-color:#ffd700 !important;
    font-weight:700;
}

.birthday-table tbody tr:hover td {
    background:#293b5b !important;
}

.birthday-btn {
    border:0;
    border-radius:7px;
    padding:10px 14px;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    text-decoration:none;
    display:inline-block;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
    text-align:center;
}

.whatsapp-btn {
    background:#15803d !important;
}

.mark-btn {
    background:#2563eb !important;
}

.sent-btn {
    background:#475569 !important;
    cursor:default;
}

.no-consent {
    color:#fca5a5 !important;
    font-weight:600;
}

.sent-label {
    color:#86efac !important;
    font-weight:700;
}

.notice {
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:13px;
}

.notice.success {
    background:#14532d;
    color:#bbf7d0;
}

.notice.error {
    background:#7f1d1d;
    color:#fecaca;
}

.empty-message {
    color:#cbd5e1 !important;
    text-align:center;
    padding:25px;
    font-size:14px;
}

.bulk-panel {
    background:#172238;
    border:1px solid #40516d;
    border-radius:9px;
    padding:15px;
    margin-bottom:15px;
}

.bulk-panel label {
    color:#ffffff;
    font-size:14px;
    font-weight:600;
    cursor:pointer;
}

.bulk-button {
    background:#168c50 !important;
    margin-left:12px;
}

.next-button {
    background:#2563eb !important;
    margin-top:12px;
}

.bulk-button:disabled,
.next-button:disabled {
    background:#475569 !important;
    cursor:not-allowed;
    opacity:0.6;
}

.selection-info {
    color:#d6bd7b;
    font-size:13px;
    margin-top:12px;
}

.progress-info {
    color:#86efac;
    font-size:14px;
    font-weight:600;
    margin-top:12px;
}

.select-checkbox {
    width:17px;
    height:17px;
    accent-color:#22c55e;
    cursor:pointer;
}

.important-note {
    margin-top:15px;
    padding:13px;
    background:#172238;
    border:1px solid #30415d;
    border-left:4px solid #d4af37;
    border-radius:7px;
    color:#cbd5e1 !important;
    font-size:12px;
    line-height:1.8;
}

@media(max-width:600px) {
    .birthday-page {
        padding:8px;
    }

    .birthday-panel {
        padding:12px;
    }

    .birthday-summary {
        grid-template-columns:1fr 1fr;
    }

    .birthday-btn {
        padding:8px 10px;
        font-size:11px;
    }

    .bulk-button {
        margin:12px 0 0;
        width:100%;
    }
}
</style>

<div class="birthday-page">

    <h1>🎂 Today's Birthdays</h1>

    <p style="color:#94a3b8;font-size:12px;">
        අද උපන්දිනය ඇති පුද්ගලයන්ගේ ලැයිස්තුව
    </p>

    <?php if ($message): ?>
        <div class="notice <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="birthday-summary">

        <div class="summary-card">
            <h3><?= count($people) ?></h3>
            <p>🎂 Today's Birthdays</p>
        </div>

        <div class="summary-card">
            <h3><?= $consentCount ?></h3>
            <p>📱 WhatsApp Allowed</p>
        </div>

    </div>

    <div class="birthday-panel">

        <h2>
            📋 Today's Birthday List (<?= count($people) ?>)
        </h2>

        <?php if (!$people): ?>

            <div class="empty-message">
                🎂 අද උපන්දිනය ඇති පුද්ගලයන් නැත.
            </div>

        <?php else: ?>

            <div class="bulk-panel">

                <label>
                    <input
                        type="checkbox"
                        id="selectAll"
                        class="select-checkbox"
                    >
                    Select All
                </label>

                <button
                    type="button"
                    id="startSending"
                    class="birthday-btn bulk-button"
                    disabled
                >
                    💬 Start Sending
                </button>

                <div class="selection-info" id="selectionInfo">
                    තෝරාගත් පුද්ගලයන්: 0
                </div>

                <div id="sendingControls" style="display:none;">

                    <div class="progress-info" id="progressInfo"></div>

                    <button
                        type="button"
                        id="nextPerson"
                        class="birthday-btn next-button"
                    >
                        ➡️ Next Person
                    </button>

                </div>

            </div>

            <div class="table-scroll">

                <table class="birthday-table">

                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>#</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>WhatsApp</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($people as $index => $p): ?>

                        <tr>

                            <td>
                                <?php if ($p["whatsapp_url"] !== ""): ?>

                                    <input
                                        type="checkbox"
                                        class="person-checkbox select-checkbox"
                                        value="<?= (int)$p["id"] ?>"
                                        data-name="<?= htmlspecialchars(
                                            $p["full_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                        data-url="<?= htmlspecialchars(
                                            $p["whatsapp_url"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                    >

                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($p["full_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($p["mobile"]) ?>
                            </td>

                            <td>

                                <?php if (empty($p["whatsapp_consent"])): ?>

                                    <span class="no-consent">
                                        ❌ No Consent
                                    </span>

                                <?php elseif ($p["already_sent"]): ?>

                                    <span class="sent-label">
                                        ✅ Sent
                                    </span>

                                <?php elseif ($p["whatsapp_url"] !== ""): ?>

                                    <span style="color:#86efac;">
                                        ✅ Allowed
                                    </span>

                                <?php else: ?>

                                    <span class="no-consent">
                                        Invalid Mobile
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($p["whatsapp_url"] !== ""): ?>

                                    <a
                                        class="birthday-btn whatsapp-btn"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        href="<?= htmlspecialchars(
                                            $p["whatsapp_url"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                    >
                                        Open WhatsApp
                                    </a>

                                    <form method="POST"
                                          style="display:inline"
                                          onsubmit="return confirm('Have you actually sent the WhatsApp message?');">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?= (int)$p["id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="birthday-btn mark-btn"
                                        >
                                            Mark as Sent
                                        </button>

                                    </form>

                                <?php elseif ($p["already_sent"]): ?>

                                    <span class="birthday-btn sent-btn">
                                        Already Sent
                                    </span>

                                <?php else: ?>

                                    <span class="no-consent">
                                        WhatsApp Consent Required
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="important-note">

                <b>Important:</b><br>

                1. Only people with WhatsApp consent and not already marked as Sent can be selected.<br>

                2. Select All selects all eligible people.<br>

                3. Click Start Sending to open the first WhatsApp chat.<br>

                4. After sending the message manually, return to this page and click Next Person.<br>

                5. Finally, click Mark as Sent for each person whose message was sent.<br>

            </div>

        <?php endif; ?>

    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const selectAll = document.getElementById("selectAll");
    const checkboxes = Array.from(
        document.querySelectorAll(".person-checkbox")
    );

    const startButton = document.getElementById("startSending");
    const nextButton = document.getElementById("nextPerson");

    const selectionInfo = document.getElementById("selectionInfo");
    const sendingControls = document.getElementById("sendingControls");
    const progressInfo = document.getElementById("progressInfo");

    if (!selectAll || !startButton || !nextButton) {
        return;
    }

    let selectedPeople = [];
    let currentIndex = 0;
    let sendingWindow = null;

    function updateSelection() {

        const selected = checkboxes.filter(
            checkbox => checkbox.checked
        ).length;

        startButton.disabled = selected === 0;

        selectionInfo.textContent =
            "Selected people: " + selected;

        selectAll.checked =
            checkboxes.length > 0 &&
            selected === checkboxes.length;

        selectAll.indeterminate =
            selected > 0 && selected < checkboxes.length;
    }

    selectAll.addEventListener("change", function () {

        checkboxes.forEach(function (checkbox) {
            checkbox.checked = selectAll.checked;
        });

        updateSelection();
    });

    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener("change", updateSelection);

    });

    /* =====================================
       START SENDING - FIRST PERSON
    ===================================== */

    startButton.addEventListener("click", function () {

        selectedPeople = checkboxes
            .filter(checkbox => checkbox.checked)
            .map(checkbox => ({
                id: checkbox.value,
                name: checkbox.dataset.name,
                url: checkbox.dataset.url
            }));

        if (selectedPeople.length === 0) {
            alert("Please select people.");
            return;
        }

        if (!confirm(
            "Start opening WhatsApp messages for " +
            selectedPeople.length + " people?"
        )) {
            return;
        }

        currentIndex = 0;

        sendingWindow = window.open(
            selectedPeople[0].url,
            "BirthdayWhatsAppWindow"
        );

        if (!sendingWindow) {
            alert(
                "Browser blocked the pop-up. " +
                "Please allow pop-ups for this website and try again."
            );
            return;
        }

        sendingControls.style.display = "block";

        startButton.disabled = true;
        selectAll.disabled = true;

        checkboxes.forEach(function (checkbox) {
            checkbox.disabled = true;
        });

        updateProgress();
    });

    /* =====================================
       NEXT PERSON
    ===================================== */

    nextButton.addEventListener("click", function () {

        if (currentIndex >= selectedPeople.length - 1) {

            alert("All WhatsApp chats have been opened.");

            nextButton.disabled = true;
            nextButton.textContent = "✅ Completed";

            progressInfo.textContent =
                "All chats have been opened. " +
                "Please mark sent messages as Sent.";

            return;
        }

        currentIndex++;

        const person = selectedPeople[currentIndex];

        sendingWindow = window.open(
            person.url,
            "BirthdayWhatsAppWindow"
        );

        if (!sendingWindow) {

            alert(
                "Could not open WhatsApp. " +
                "Please check browser pop-up settings."
            );

            currentIndex--;
            return;
        }

        updateProgress();
    });

    function updateProgress() {

        const person = selectedPeople[currentIndex];

        progressInfo.textContent =
            "Current person: " +
            person.name +
            " | " +
            (currentIndex + 1) +
            " / " +
            selectedPeople.length;

        if (currentIndex === selectedPeople.length - 1) {
            nextButton.textContent = "✅ Finish";
        } else {
            nextButton.textContent = "➡️ Next Person";
        }
    }

    updateSelection();

});
</script>

<?php require_once __DIR__ . "/footer.php"; ?>
