<?php
// diamond_download.php
require 'vendor/autoload.php';
include 'config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$type = isset($_GET['type']) ? $_GET['type'] : 'demo';

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set Headers
$headers = ['Stock No', 'Shape', 'Size', 'Color', 'Clarity', 'Cut', 'Polish', 'Symmetry', 'Diamond Type', 'Status'];
$sheet->fromArray($headers, NULL, 'A1');

// Fetch data from DB
$sql = "SELECT stock_no, shape, size, color, clarity, cut, polish, symmetry, diamond_type, status FROM diamonds";
if ($type == 'sold') {
    $sql .= " WHERE status = 'Sold'";
    $filename = 'sold_diamonds.xlsx';
} else {
    $sql .= " WHERE status = 'Available'";
    $filename = 'demo_diamonds.xlsx';
}

$result = $conn->query($sql);
$rowIndex = 2;
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sheet->fromArray(array_values($row), NULL, 'A' . $rowIndex);
        $rowIndex++;
    }
}

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>