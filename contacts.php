
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Contacts Management";
$error = "";
$success = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* EXCEL IMPORT RESULT */
$importResult = null;

if (isset($_GET["imported"])) {
    $importResult = [
        "imported" => (int)$_GET["imported"],
        "skipped"  => (int)($_GET["skipped"] ?? 0),
        "invalid"  => (int)($_GET["invalid"] ?? 0)
    ];
}

/* DELETE CONTACT */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "delete"
) {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Invalid request.";
    } else {
        $id = (int)($_POST["id"] ?? 0);

        try {
            $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Contact deleted successfully.";
        } catch (PDOException $e) {
            $error = "Unable to delete this contact.";
        }
    }
}

/* ADD / UPDATE CONTACT */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    in_array($_POST["action"] ?? "", ["save", "update"], true)
) {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Invalid request.";
    } else {
        $id = (int)($_POST["id"] ?? 0);
        $name = trim($_POST["full_name"] ?? "");
        $mobile = trim($_POST["mobile"] ?? "");
        $birth_date = $_POST["birth_date"] ?? "";
        $notes = trim($_POST["notes"] ?? "");
        $consent = isset($_POST["whatsapp_consent"]) ? 1 : 0;

        if ($name === "" || $mobile === "" || $birth_date === "") {
            $error = "Please complete all required fields.";
        } else {
            try {
                if (($_POST["action"] ?? "") === "update") {
                    $stmt = $pdo->prepare(
                        "UPDATE contacts
                         SET full_name=?, mobile=?, birth_date=?,
                             notes=?, whatsapp_consent=?
                         WHERE id=?"
                    );

                    $stmt->execute([
                        $name, $mobile, $birth_date, $notes, $consent, $id
                    ]);

                    $success = "Contact updated successfully.";
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO contacts
                         (full_name, mobile, birth_date, notes, whatsapp_consent)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $name, $mobile, $birth_date, $notes, $consent
                    ]);

                    $success = "Contact added successfully.";
                }
            } catch (PDOException $e) {
                $error = "Unable to save contact.";
            }
        }
    }
}

/* EDIT RECORD */
$editContact = null;

if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->execute([(int)$_GET["edit"]]);
    $editContact = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* CONTACT LIST */
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare(
        "SELECT * FROM contacts
         WHERE full_name LIKE ? OR mobile LIKE ?
         ORDER BY full_name"
    );

    $term = "%$search%";
    $stmt->execute([$term, $term]);
} else {
    $stmt = $pdo->query("SELECT * FROM contacts ORDER BY full_name");
}

$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . "/header.php";
?>

<style>
.contacts-page {
    max-width:1200px;
    margin:auto;
    padding:15px;
    color:#e5e7eb !important;
}

.contacts-page h1 {
    color:#ffffff !important;
    font-size:23px;
}

.contact-panel {
    background:#131e32 !important;
    border:1px solid #263650;
    border-radius:12px;
    padding:18px;
    margin-bottom:18px;
    color:#ffffff !important;
}

.contact-panel h2 {
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    font-size:17px;
    font-weight:700;
    margin:0 0 15px;
    opacity:1 !important;
    visibility:visible !important;
}

.contact-form {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:13px;
}

.contact-form label {
    display:block;
    color:#cbd5e1 !important;
    font-size:12px;
    margin-bottom:6px;
}

.contact-form input,
.contact-form textarea {
    width:100%;
    box-sizing:border-box;
    padding:11px;
    background:#1a2941 !important;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    border:1px solid #40516d;
    border-radius:7px;
}

.contact-form input::placeholder,
.contact-form textarea::placeholder {
    color:#aab7cc !important;
}

.contact-form textarea {
    min-height:75px;
}

.full-width {
    grid-column:1/-1;
}

.consent-label {
    display:flex !important;
    align-items:center;
    gap:8px;
    color:#ffffff !important;
}

.consent-label input {
    width:auto;
}

.contact-btn {
    border:0;
    border-radius:7px;
    padding:10px 16px;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    background:#635bdb;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
    font-size:12px;
}

.cancel-btn { background:#475569; }
.edit-btn { background:#2563eb; }
.delete-btn { background:#dc2626; }
.import-btn { background:#15803d; }
.template-btn { background:#0e7490; }

.search-form {
    display:flex;
    gap:8px;
    margin-bottom:14px;
}

.search-form input {
    flex:1;
    min-width:0;
    background:#1a2941 !important;
    border:1px solid #40516d;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    padding:10px;
    border-radius:7px;
}

.search-form input::placeholder {
    color:#aab7cc !important;
}

.contact-table {
    width:100%;
    border-collapse:collapse;
    min-width:650px;
    background:#131e32 !important;
}

.contact-table th,
.contact-table td {
    padding:11px 9px;
    border-bottom:1px solid #40516d;
    text-align:left;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
    font-size:13px;
    font-weight:500;
    background:#172238 !important;
    opacity:1 !important;
    visibility:visible !important;
}

.contact-table th {
    background:#263650 !important;
    color:#ffd700 !important;
    -webkit-text-fill-color:#ffd700 !important;
    font-weight:700;
}

.contact-table tbody tr:hover td {
    background:#293b5b !important;
    color:#ffffff !important;
    -webkit-text-fill-color:#ffffff !important;
}

.contact-table td a,
.contact-table td button {
    margin:2px;
}

.table-scroll {
    overflow-x:auto;
}

.notice {
    padding:11px;
    border-radius:7px;
    margin-bottom:12px;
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

.import-info {
    color:#cbd5e1;
    font-size:12px;
    line-height:1.8;
    margin-bottom:12px;
}

.import-form {
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:10px;
}

.import-form input[type=file] {
    max-width:100%;
    padding:9px;
    background:#1a2941;
    border:1px solid #40516d;
    color:#fff;
    border-radius:7px;
}

/* IMPORT RESULT CARDS */
.import-result {
    background:#131e32;
    border:1px solid #40516d;
    border-radius:12px;
    padding:18px;
    margin-bottom:18px;
}

.import-result h2 {
    color:#ffd700;
    font-size:17px;
    margin:0 0 15px;
}

.result-grid {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:12px;
}

.result-card {
    padding:17px 10px;
    border-radius:9px;
    text-align:center;
    background:#1a2941;
    border:1px solid #40516d;
}

.result-card .result-number {
    display:block;
    font-size:27px;
    font-weight:bold;
    margin-bottom:5px;
}

.result-card .result-label {
    font-size:12px;
    color:#cbd5e1;
}

.result-imported .result-number {
    color:#4ade80;
}

.result-skipped .result-number {
    color:#fbbf24;
}

.result-invalid .result-number {
    color:#f87171;
}

.result-total {
    color:#cbd5e1;
    font-size:12px;
    margin-top:12px;
}

@media(max-width:600px) {
    .contact-form {
        grid-template-columns:1fr;
    }

    .full-width {
        grid-column:auto;
    }

    .contacts-page {
        padding:8px;
    }

    .contact-panel {
        padding:12px;
    }

    .search-form {
        flex-wrap:wrap;
    }

    .result-grid {
        grid-template-columns:1fr;
    }
}
</style>

<div class="contacts-page">

    <h1>👥 Contacts Management</h1>

    <p style="color:#94a3b8;font-size:12px;">
        Manage birthday contacts
    </p>

    <?php if ($importResult !== null): ?>

        <div class="import-result">

            <h2>✅ Excel Import Summary</h2>

            <div class="result-grid">

                <div class="result-card result-imported">
                    <span class="result-number">
                        <?= $importResult["imported"] ?>
                    </span>
                    <span class="result-label">
                        Successfully Imported
                    </span>
                </div>

                <div class="result-card result-skipped">
                    <span class="result-number">
                        <?= $importResult["skipped"] ?>
                    </span>
                    <span class="result-label">
                        Duplicate / Skipped
                    </span>
                </div>

                <div class="result-card result-invalid">
                    <span class="result-number">
                        <?= $importResult["invalid"] ?>
                    </span>
                    <span class="result-label">
                        Invalid Records
                    </span>
                </div>

            </div>

            <div class="result-total">
                Total imported:
                <?= $importResult["imported"] ?>
                &nbsp; | &nbsp;
                Total skipped:
                <?= $importResult["skipped"] ?>
                &nbsp; | &nbsp;
                Total invalid:
                <?= $importResult["invalid"] ?>
            </div>

        </div>

    <?php endif; ?>

    <?php if ($success): ?>
        <div class="notice success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- EXCEL IMPORT -->
    <div class="contact-panel">

        <h2>📥 Import Contacts from Excel</h2>

        <div class="import-info">
            Excel file format: .xlsx only.<br>
            Required columns: Full Name, Mobile, Birth Date.<br>
            Optional columns: Notes, WhatsApp Consent (1 = Yes, 0 = No).<br>
            Duplicate mobile numbers will be skipped.
        </div>

        <form method="POST"
              action="import_contacts.php"
              enctype="multipart/form-data"
              class="import-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <input type="file"
                   name="excel_file"
                   accept=".xlsx"
                   required>

            <button type="submit" class="contact-btn import-btn">
                📤 Import Excel
            </button>

            <a href="download_template.php"
               class="contact-btn template-btn">
                📄 Download Excel Template
            </a>

        </form>

    </div>

    <!-- ADD / EDIT CONTACT -->
    <div class="contact-panel">

        <h2>
            <?= $editContact ? "✏️ Edit Contact" : "➕ Add New Contact" ?>
        </h2>

        <form method="POST" class="contact-form">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action"
                   value="<?= $editContact ? "update" : "save" ?>">

            <?php if ($editContact): ?>
                <input type="hidden" name="id"
                       value="<?= (int)$editContact["id"] ?>">
            <?php endif; ?>

            <div>
                <label>Full Name *</label>
                <input type="text" name="full_name" required
                       value="<?= htmlspecialchars($editContact["full_name"] ?? "") ?>">
            </div>

            <div>
                <label>Mobile Number *</label>
                <input type="text" name="mobile" required
                       value="<?= htmlspecialchars($editContact["mobile"] ?? "") ?>">
            </div>

            <div>
                <label>Birth Date *</label>
                <input type="date" name="birth_date" required
                       value="<?= htmlspecialchars($editContact["birth_date"] ?? "") ?>">
            </div>

            <div class="full-width">
                <label>Notes</label>
                <textarea name="notes"><?= htmlspecialchars($editContact["notes"] ?? "") ?></textarea>
            </div>

            <div class="full-width">
                <label class="consent-label">
                    <input type="checkbox" name="whatsapp_consent"
                        <?= !empty($editContact["whatsapp_consent"]) ? "checked" : "" ?>>
                    WhatsApp message consent received
                </label>
            </div>

            <div class="full-width">

                <button type="submit" class="contact-btn">
                    <?= $editContact ? "Update Contact" : "Save Contact" ?>
                </button>

                <?php if ($editContact): ?>
                    <a href="contacts.php" class="contact-btn cancel-btn">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </div>

    <!-- CONTACT LIST -->
    <div class="contact-panel">

        <h2 style="
            color:#ffd700 !important;
            -webkit-text-fill-color:#ffd700 !important;
            background:#263650 !important;
            padding:12px;
            border-radius:8px;
            font-size:18px;
            font-weight:bold;
            display:block !important;
        ">
            📋 Contact List (<?= count($contacts) ?>)
        </h2>

        <form method="GET" class="search-form">

            <input type="text" name="search"
                   placeholder="Search name or mobile..."
                   value="<?= htmlspecialchars($search) ?>">

            <button type="submit" class="contact-btn">
                Search
            </button>

            <a href="contacts.php" class="contact-btn cancel-btn">
                Reset
            </a>

        </form>

        <div class="table-scroll">

            <table class="contact-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Birth Date</th>
                        <th>WhatsApp</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$contacts): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">
                            No contacts found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($contacts as $index => $person): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($person["full_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($person["mobile"]) ?>
                        </td>

                        <td>
                            <?= date("d-m-Y", strtotime($person["birth_date"])) ?>
                        </td>

                        <td>
                            <?= !empty($person["whatsapp_consent"])
                                ? "✅ Allowed"
                                : "❌ Not allowed" ?>
                        </td>

                        <td>

                            <a class="contact-btn edit-btn"
                               href="contacts.php?edit=<?= (int)$person["id"] ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  style="display:inline"
                                  onsubmit="return confirm('Delete this contact?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                <input type="hidden" name="action" value="delete">

                                <input type="hidden" name="id"
                                       value="<?= (int)$person["id"] ?>">

                                <button type="submit" class="contact-btn delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require_once __DIR__ . "/footer.php"; ?>
