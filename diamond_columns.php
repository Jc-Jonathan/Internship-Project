<?php
// diamond_columns.php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['columns'])) {
    // Save the selected columns to the session
    $_SESSION['diamond_columns'] = $_POST['columns'];
    $_SESSION['message'] = "<div class='bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded'>Column settings updated.</div>";
} else {
    // If no columns are selected, show all by default
    if (empty($_POST['columns'])) {
        // You might want to define a default set or show an error
        // For now, we'll just unset to revert to default on next load
        unset($_SESSION['diamond_columns']);
    }
}

// Redirect back to the diamond master page
header("location: diamond_master.php");
exit();
?>