
<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

// Error display
function showError($message)
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Excel Import Error</title>
        <style>
            body {
                background: #0b1120;
                color: white;
                font-family: Arial, sans-serif;
                padding: 40px;
                text-align: center;
            }
            .box {
                background: #172238;
                padding: 30px;
                border-radius: 12px;
                max-width: 600px;
                margin: 50px auto;
                border: 1px solid #263650;
            }
            h2 { color: #ffd700; }
            a {
                display: inline-block;
                background: #ffd700;
                color: #111;
                padding: 12px 25px;
                border-radius: 6px;
                text-decoration: none;
                font-weight: bold;
                margin-top: 15px;
            }
        </style>
    </head>
    <body>
        <div class="box">
            <h2>Excel Import Error</h2>
            <p><?= htmlspecialchars($message) ?></p>
            <a href="contacts.php">Back to Contacts</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Check request
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    showError("Invalid request.");
}

// Check uploaded file
if (
    !isset($_FILES["excel_file"]) ||
    $_FILES["excel_file"]["error"] !== UPLOAD_ERR_OK
) {
    showError("Please select a valid Excel file.");
}

$file = $_FILES["excel_file"];

// File size limit 5MB
if ($file["size"] > 5 * 1024 * 1024) {
    showError("Excel file size must be less than 5MB.");
}

// Check extension
$extension = strtolower(
    pathinfo($file["name"], PATHINFO_EXTENSION)
);

if ($extension !== "xlsx") {
    showError("Only .xlsx Excel files are supported.");
}

// Check PhpSpreadsheet
$autoload = __DIR__ . "/vendor/autoload.php";

if (!file_exists($autoload)) {
    showError("PhpSpreadsheet library not found. Please check vendor/autoload.php.");
}

require_once $autoload;

// Normalize mobile number
function normalizeMobile($mobile)
{
    $mobile = preg_replace('/[^0-9]/', '', (string)$mobile);

    if (substr($mobile, 0, 3) === "940") {
        $mobile = "0" . substr($mobile, 3);
    } elseif (substr($mobile, 0, 2) === "94" && strlen($mobile) === 11) {
        $mobile = "0" . substr($mobile, 2);
    } elseif (strlen($mobile) === 9) {
        $mobile = "0" . $mobile;
    }

    return $mobile;
}

// Validate Sri Lankan mobile
function validMobile($mobile)
{
    return preg_match('/^07[0-9]{8}$/', $mobile);
}

// Convert Excel date
function convertBirthDate($value)
{
    if ($value === null || trim((string)$value) === "") {
        return false;
    }

    try {
        if (is_numeric($value)) {
            $date = ExcelDate::excelToDateTimeObject((float)$value);
            return $date->format("Y-m-d");
        }

        $value = trim((string)$value);

        $formats = [
            "Y-m-d",
            "d-m-Y",
            "d/m/Y",
            "m/d/Y",
            "Y/m/d"
        ];

        foreach ($formats as $format) {
            $date = DateTime::createFromFormat("!" . $format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format("Y-m-d");
            }
        }

        return false;

    } catch (Throwable $e) {
        return false;
    }
}

try {

    // Read Excel
    $spreadsheet = IOFactory::load($file["tmp_name"]);
    $sheet = $spreadsheet->getActiveSheet();

    $highestRow = $sheet->getHighestDataRow();

    if ($highestRow < 2) {
        showError("Excel file does not contain contact records.");
    }

    // Check headings
    $expectedHeaders = [
        "Full Name",
        "Mobile",
        "Birth Date",
        "Notes",
        "WhatsApp Consent"
    ];

    foreach ($expectedHeaders as $index => $expected) {
       $actual = trim((string)$sheet->getCell(chr(65 + $index) . "1")->getValue());

        if (strcasecmp($actual, $expected) !== 0) {
            showError("Invalid Excel headings. Please download and use our official template.");
        }
    }

    // Existing mobile numbers
    $stmt = $pdo->query("SELECT mobile FROM contacts");
    $existingNumbers = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $number = normalizeMobile($row["mobile"]);

        if ($number !== "") {
            $existingNumbers[$number] = true;
        }
    }

    $imported = 0;
    $skipped = 0;

    $pdo->beginTransaction();

    $insert = $pdo->prepare("
        INSERT INTO contacts
        (full_name, mobile, birth_date, notes, whatsapp_consent)
        VALUES (?, ?, ?, ?, ?)
    ");

    for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {

        $name = trim((string)$sheet->getCell("A" . $rowNumber)->getValue());

        $mobileValue = $sheet->getCell("B" . $rowNumber)->getValue();
        $mobile = normalizeMobile($mobileValue);

        $birthValue = $sheet->getCell("C" . $rowNumber)->getValue();
        $birthDate = convertBirthDate($birthValue);

        $notes = trim((string)$sheet->getCell("D" . $rowNumber)->getValue());

        $consentValue = strtolower(
            trim((string)$sheet->getCell("E" . $rowNumber)->getValue())
        );

        // Ignore completely empty rows
        if ($name === "" && $mobile === "" && $birthValue === null) {
            continue;
        }

        // Validate
        if (
            $name === "" ||
            !validMobile($mobile) ||
            $birthDate === false
        ) {
            $skipped++;
            continue;
        }

        // Duplicate mobile check
        if (isset($existingNumbers[$mobile])) {
            $skipped++;
            continue;
        }

        // WhatsApp consent
        $consent = in_array(
            $consentValue,
            ["1", "yes", "true", "allowed", "y"],
            true
        ) ? 1 : 0;

        $insert->execute([
            $name,
            $mobile,
            $birthDate,
            $notes !== "" ? $notes : null,
            $consent
        ]);

        $existingNumbers[$mobile] = true;
        $imported++;
    }

    $pdo->commit();

    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet);

    header(
        "Location: contacts.php?imported=" .
        $imported . "&skipped=" . $skipped
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    showError("Import failed: " . $e->getMessage());
}
