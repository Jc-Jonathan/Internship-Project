<?php
// diamond_upload.php
require 'vendor/autoload.php'; // Include Composer's autoloader
include 'config.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == 0) {
    $upload_type = $_POST['upload_type'];
    $file_tmp_path = $_FILES['excel_file']['tmp_name'];

    try {
        $spreadsheet = IOFactory::load($file_tmp_path);
        $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        $isFirstRow = true;
        foreach ($sheetData as $row) {
            if ($isFirstRow) {
                $isFirstRow = false; // Skip header row
                continue;
            }

            if ($upload_type == 'new') {
                // Assumes Excel columns are in this order
                $sql = "INSERT INTO diamonds (stock_no, shape, size, color, clarity, cut, polish, symmetry, diamond_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE shape=VALUES(shape), size=VALUES(size), color=VALUES(color), clarity=VALUES(clarity), cut=VALUES(cut), polish=VALUES(polish), symmetry=VALUES(symmetry), diamond_type=VALUES(diamond_type)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssdssssss", $row['A'], $row['B'], $row['C'], $row['D'], $row['E'], $row['F'], $row['G'], $row['H'], $row['I']);
                $stmt->execute();
            } elseif ($upload_type == 'sold') {
                // Assumes Excel has one column with stock numbers to mark as sold
                $sql = "UPDATE diamonds SET status = 'Sold' WHERE stock_no = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $row['A']);
                $stmt->execute();
            }
        }
        $_SESSION['message'] = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>File processed successfully.</div>";

    } catch (Exception $e) {
        $_SESSION['message'] = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error processing file: " . $e->getMessage() . "</div>";
    }
} else {
    $_SESSION['message'] = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>No file uploaded or an error occurred.</div>";
}

header("location: diamond_master.php");
exit();
?>