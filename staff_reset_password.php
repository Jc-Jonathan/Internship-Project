<?php
// staff_reset_password.php
include 'header.php';
include 'sidebar.php';

$staff_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$update_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['staff_id'])) {
    $staff_id = intval($_POST['staff_id']);
    $old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);

    // 1. Get the current password from the database
    $stmt = $conn->prepare("SELECT password FROM staff WHERE id = ?");
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $staff_data = $result->fetch_assoc();
    $current_password_from_db = $staff_data['password'];
    $stmt->close();

    // 2. Verify the old password
    // IMPORTANT: This is a simple string comparison because we are not using hashed passwords.
    // In a real application, you would use: if (password_verify($old_password, $current_password_from_db))
    if ($old_password == $current_password_from_db) {
        // 3. If old password is correct, update to the new password
        // In a real app, HASH the new password: $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $hashed_password = $new_password; // For demo only

        $update_stmt = $conn->prepare("UPDATE staff SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_password, $staff_id);

        if ($update_stmt->execute()) {
            $update_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>Password has been reset successfully.</div>";
        } else {
            $update_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error resetting password.</div>";
        }
        $update_stmt->close();
    } else {
        // If old password is incorrect
        $update_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Incorrect old password. Please try again.</div>";
    }
}

// Fetch staff member's name and user ID for display
$staff = null;
if ($staff_id > 0) {
    $stmt = $conn->prepare("SELECT name, user_id FROM staff WHERE id = ?");
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $staff = $result->fetch_assoc();
    }
    $stmt->close();
}
$conn->close();
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full max-w-lg mx-auto">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Reset Password</h4>
    <?php echo $update_message; ?>
    <?php if ($staff): ?>
        <div class="mb-4">
            <p><span class="font-bold">Staff Member:</span> <?php echo htmlspecialchars($staff['name']); ?></p>
            <p><span class="font-bold">User ID:</span> <?php echo htmlspecialchars($staff['user_id']); ?></p>
        </div>
        <form action="staff_reset_password.php?id=<?php echo $staff_id; ?>" method="post">
            <input type="hidden" name="staff_id" value="<?php echo $staff_id; ?>">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Old Password</label>
                    <input type="password" name="old_password" required
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">New Password</label>
                    <input type="password" name="new_password" required
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
            </div>
            <div class="mt-8 flex justify-end">
                <a href="staff_master.php"
                    class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">Back to List</a>
                <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">Reset
                    Password</button>
            </div>
        </form>
    <?php else: ?>
        <p class="text-red-500">Staff member not found.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>