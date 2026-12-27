
<?php

ini_set('display_errors', '0');
error_reporting(E_ALL);

ob_start();

try {

    require_once __DIR__ . "/vendor/autoload.php";

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->setTitle("Birthday Contacts");

    // Headings
    $headers = [
        "Full Name",
        "Mobile",
        "Birth Date",
        "Notes",
        "WhatsApp Consent"
    ];

    $sheet->fromArray($headers, null, "A1");

    // Example data
    $sheet->setCellValue("A2", "Example Person");

    $sheet->setCellValueExplicit(
        "B2",
        "0771234567",
        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
    );

    $sheet->setCellValueExplicit(
        "C2",
        "1990-05-20",
        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
    );

    $sheet->setCellValue("D2", "Example note");
    $sheet->setCellValue("E2", 1);

    // Heading design
    $sheet->getStyle("A1:E1")->getFont()
        ->setBold(true)
        ->getColor()
        ->setARGB("FFFFFFFF");

    $sheet->getStyle("A1:E1")->getFill()
        ->setFillType(
            \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
        )
        ->getStartColor()
        ->setRGB("263650");

    // Column widths
    $widths = [
        "A" => 25,
        "B" => 18,
        "C" => 18,
        "D" => 30,
        "E" => 22
    ];

    foreach ($widths as $column => $width) {
        $sheet->getColumnDimension($column)->setWidth($width);
    }

    $sheet->getRowDimension(1)->setRowHeight(25);
    $sheet->getRowDimension(2)->setRowHeight(22);

    $sheet->freezePane("A2");
    $sheet->setAutoFilter("A1:E2");

    // Create temporary Excel file
    $tempFile = tempnam(sys_get_temp_dir(), "birthday_");

    if ($tempFile === false) {
        throw new Exception("Temporary file could not be created.");
    }

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save($tempFile);

    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet);

    // Remove unwanted output
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Download
    $filename = "Birthday_Contacts_Template.xlsx";

    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Content-Length: " . filesize($tempFile));
    header("Cache-Control: no-store, no-cache, must-revalidate");

    readfile($tempFile);

    unlink($tempFile);
    exit;

} catch (Throwable $e) {

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);
    echo "Excel Template Error: " . htmlspecialchars($e->getMessage());
    exit;
}
