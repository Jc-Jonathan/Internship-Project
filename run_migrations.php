<?php
/**
 * Migration Runner
 * Run this file once to create all necessary database tables and columns
 * Access via: http://localhost/ds_diamonds/run_migrations.php
 */

require_once 'config.php';

// Read the SQL migration file
$sql_file = __DIR__ . '/migrations.sql';

if (!file_exists($sql_file)) {
    die("<h2 style='color:red;'>Error: migrations.sql file not found!</h2>");
}

$sql_content = file_get_contents($sql_file);

// Remove single-line comments but preserve multi-statement blocks
$sql_lines = explode("\n", $sql_content);
$cleaned_lines = [];
foreach ($sql_lines as $line) {
    $trimmed = trim($line);
    // Skip empty lines and comment-only lines
    if (empty($trimmed) || substr($trimmed, 0, 2) === '--') {
        continue;
    }
    $cleaned_lines[] = $line;
}
$sql_content = implode("\n", $cleaned_lines);

// Remove multi-line comments
$sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);

// Split by semicolon, but keep prepared statement blocks together
// We'll process each statement, and group PREPARE/EXECUTE/DEALLOCATE together
$raw_statements = array_map('trim', explode(';', $sql_content));
$statements = [];
$current_block = '';

foreach ($raw_statements as $stmt) {
    if (empty($stmt) || strtoupper(substr($stmt, 0, 3)) === 'USE') {
        continue;
    }

    // If this is part of a prepared statement block, accumulate it
    if (
        stripos($stmt, 'SET @col_exists') !== false ||
        stripos($stmt, 'SET @sql') !== false ||
        stripos($stmt, 'PREPARE stmt') !== false ||
        stripos($stmt, 'EXECUTE stmt') !== false ||
        stripos($stmt, 'DEALLOCATE PREPARE') !== false
    ) {

        $current_block .= $stmt . ';' . "\n";

        // If this is DEALLOCATE, the block is complete
        if (stripos($stmt, 'DEALLOCATE PREPARE') !== false) {
            $statements[] = trim($current_block);
            $current_block = '';
        }
    } else {
        // Regular statement
        if (!empty($current_block)) {
            $statements[] = trim($current_block);
            $current_block = '';
        }
        $statements[] = $stmt;
    }
}

// Add any remaining block
if (!empty($current_block)) {
    $statements[] = trim($current_block);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Migration - DS Diamonds</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #6366f1; padding-bottom: 10px; }
        .success { color: #22c55e; padding: 10px; margin: 10px 0; background: #f0fdf4; border-left: 4px solid #22c55e; }
        .error { color: #ef4444; padding: 10px; margin: 10px 0; background: #fef2f2; border-left: 4px solid #ef4444; }
        .info { color: #3b82f6; padding: 10px; margin: 10px 0; background: #eff6ff; border-left: 4px solid #3b82f6; }
        .statement { background: #f9fafb; padding: 15px; margin: 15px 0; border-radius: 4px; font-family: monospace; font-size: 12px; overflow-x: auto; }
        .summary { margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0; }
        .btn { display: inline-block; padding: 12px 24px; background: #6366f1; color: white; text-decoration: none; border-radius: 6px; margin-top: 20px; }
        .btn:hover { background: #4f46e5; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚀 DS Diamonds Database Migration</h1>
        <p><strong>Date:</strong> " . date('Y-m-d H:i:s') . "</p>
        <hr style='margin: 20px 0; border: none; border-top: 1px solid #e5e7eb;'>";

$success_count = 0;
$error_count = 0;
$skipped_count = 0;

foreach ($statements as $index => $statement) {
    $stmt_preview = strlen($statement) > 200 ? substr($statement, 0, 200) . '...' : $statement;

    echo "<div class='statement'><strong>Statement #" . ($index + 1) . ":</strong><br><code>" . htmlspecialchars($stmt_preview) . "</code></div>";

    try {
        // Check if this is a multi-statement block (prepared statements)
        if (stripos($statement, 'PREPARE stmt') !== false && stripos($statement, 'DEALLOCATE PREPARE') !== false) {
            // Multi-query execution for prepared statement blocks
            if ($conn->multi_query($statement)) {
                // Process all results
                $has_error = false;
                $error_msg = '';

                do {
                    if ($result = $conn->store_result()) {
                        $result->free();
                    }

                    if ($conn->error) {
                        $has_error = true;
                        $error_msg = $conn->error;
                        break;
                    }
                } while ($conn->more_results() && $conn->next_result());

                if ($has_error) {
                    // Check if it's a benign error (column already exists)
                    if (
                        stripos($error_msg, 'Duplicate column') !== false ||
                        stripos($error_msg, 'already exists') !== false
                    ) {
                        echo "<div class='info'>⚠️ Already exists (skipped): " . htmlspecialchars($error_msg) . "</div>";
                        $skipped_count++;
                    } else {
                        echo "<div class='error'>❌ Error: " . htmlspecialchars($error_msg) . "</div>";
                        $error_count++;
                    }
                } else {
                    echo "<div class='success'>✅ Executed successfully</div>";
                    $success_count++;
                }
            } else {
                echo "<div class='error'>❌ Error: " . htmlspecialchars($conn->error) . "</div>";
                $error_count++;
            }
        } else {
            // Single statement execution
            $result = $conn->query($statement);

            if ($result === false) {
                // Check if it's a benign error
                if (
                    stripos($conn->error, 'Duplicate column') !== false ||
                    stripos($conn->error, 'already exists') !== false ||
                    stripos($conn->error, 'Table') !== false && stripos($conn->error, 'already exists') !== false
                ) {
                    echo "<div class='info'>⚠️ Already exists (skipped): " . htmlspecialchars($conn->error) . "</div>";
                    $skipped_count++;
                } else {
                    echo "<div class='error'>❌ Error: " . htmlspecialchars($conn->error) . "</div>";
                    $error_count++;
                }
            } else {
                echo "<div class='success'>✅ Executed successfully</div>";
                $success_count++;
            }
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</div>";
        $error_count++;
    }
}

echo "<div class='summary'>
        <h2>📊 Migration Summary</h2>
        <p><strong>Total Statements:</strong> " . count($statements) . "</p>
        <p><strong>✅ Successful:</strong> $success_count</p>
        <p><strong>⚠️ Skipped (already exists):</strong> $skipped_count</p>
        <p><strong>❌ Errors:</strong> $error_count</p>
      </div>";

if ($error_count === 0) {
    echo "<div class='success' style='font-size: 18px; text-align: center; margin-top: 30px;'>
            <strong>🎉 Migration completed successfully!</strong><br>
            <a href='index.php' class='btn'>Go to Login</a>
            <a href='client_dashboard.php' class='btn' style='background: #8b5cf6;'>Go to Dashboard</a>
          </div>";
} else {
    echo "<div class='error' style='font-size: 16px; text-align: center; margin-top: 30px;'>
            <strong>⚠️ Migration completed with errors</strong><br>
            Please review the errors above and fix them manually.
          </div>";
}

echo "    </div>
</body>
</html>";

$conn->close();
?>