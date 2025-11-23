<?php
ob_start(); // Start output buffering to prevent header errors
// diamond_filter_action.php
require 'vendor/autoload.php';
include 'config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// --- Validate Input ---
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_POST['diamond_ids']) || empty($_POST['customer_id_for_action'])) {
    // Redirect back with an error if no diamonds or customer are selected
    $_SESSION['message'] = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error: Please select a customer and at least one diamond.</div>";
    header("location: diamond_filter.php");
    exit;
}

// --- Collect Data from Form ---
$diamond_ids = $_POST['diamond_ids']; // Array of selected diamond IDs
$customer_id = intval($_POST['customer_id_for_action']);

// Configuration data
$show_video = $_POST['show_video'] ?? 'NO';
$show_images = $_POST['show_images'] ?? 'NO';
$show_sheet = $_POST['show_sheet'] ?? 'NO';
$show_certificate = $_POST['show_certificate'] ?? 'NO';


// --- 1. Create a record in the `shared_links` table ---
$now = date("Y-m-d H:i:s");
$stmt = $conn->prepare("INSERT INTO shared_links (customer_id, video, image, sheet, certificate, status, date_time) VALUES (?, ?, ?, ?, ?, 'ENABLED', ?)");
$stmt->bind_param("isssss", $customer_id, $show_video, $show_images, $show_sheet, $show_certificate, $now);
$stmt->execute();
$stmt->close();


// --- 2. Generate and Download Excel File ---
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set Headers for the Excel file based on your requirement
$headers = ['Stock No', 'Shape', 'Size', 'Color', 'Clarity'];
$sheet->fromArray($headers, NULL, 'A1');

// Fetch data for the selected diamonds, only selecting the required columns
$ids_placeholder = implode(',', array_fill(0, count($diamond_ids), '?'));
$types = str_repeat('i', count($diamond_ids));

$sql = "SELECT stock_no, shape, size, color, clarity FROM diamonds WHERE id IN ($ids_placeholder)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$diamond_ids);
$stmt->execute();
$result = $stmt->get_result();

// Populate the Excel sheet with data
$rowIndex = 2;
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sheet->fromArray(array_values($row), NULL, 'A' . $rowIndex);
        $rowIndex++;
    }
}
$stmt->close();
$conn->close();

// Set headers for browser to trigger download
$filename = 'shared_diamonds_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
ob_end_flush(); // Flush the output buffer
exit();

?>