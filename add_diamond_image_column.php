<?php
// add_diamond_image_column.php - Add image_url column to diamonds table
require_once 'config.php';

echo "Adding image_url column to diamonds table...\n";

// Check if column already exists
$check = $conn->query("SHOW COLUMNS FROM diamonds LIKE 'image_url'");
if ($check && $check->num_rows > 0) {
    echo "✓ Column 'image_url' already exists in diamonds table.\n";
} else {
    // Add the column
    $sql = "ALTER TABLE diamonds ADD COLUMN image_url VARCHAR(255) NULL AFTER certificate_url";
    if ($conn->query($sql)) {
        echo "✓ Column 'image_url' added successfully to diamonds table.\n";
    } else {
        echo "✗ Error adding column: " . $conn->error . "\n";
    }
}

// Create uploads/diamonds directory if it doesn't exist
$upload_dir = 'uploads/diamonds/';
if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "✓ Created directory: $upload_dir\n";
    } else {
        echo "✗ Error creating directory: $upload_dir\n";
    }
} else {
    echo "✓ Directory already exists: $upload_dir\n";
}

echo "\nMigration completed!\n";
echo "You can now upload diamond images when adding diamonds.\n";

$conn->close();
?>