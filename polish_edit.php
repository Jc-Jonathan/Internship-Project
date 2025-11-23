<?php
// polish_edit.php
include 'header.php';
include 'sidebar.php';

// Prevent customers from accessing write endpoints
if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

$polish_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$update_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['polish_id'])) {
    $polish_id = intval($_POST['polish_id']);
    $polish_name = trim($_POST['polish_name']);
    $status = trim($_POST['status']);

    $sql = "UPDATE polishes SET polish_name=?, status=? WHERE id=?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssi", $polish_name, $status, $polish_id);
        if ($stmt->execute()) {
            $update_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>Polish record updated successfully!</div>";
        } else {
            $update_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

$polish = null;
if ($polish_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM polishes WHERE id = ?");
    $stmt->bind_param("i", $polish_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $polish = $result->fetch_assoc();
    }
    $stmt->close();
}
$conn->close();
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Edit Polish</h4>
    <?php echo $update_message; ?>
    <?php if ($polish): ?>
        <form action="polish_edit.php?id=<?php echo $polish_id; ?>" method="post">
            <input type="hidden" name="polish_id" value="<?php echo $polish['id']; ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Polish Name</label>
                    <input type="text" name="polish_name" required
                        value="<?php echo htmlspecialchars($polish['polish_name']); ?>"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                    <select name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                        <option value="Enable" <?php echo ($polish['status'] == 'Enable') ? 'selected' : ''; ?>>Enable
                        </option>
                        <option value="Disable" <?php echo ($polish['status'] == 'Disable') ? 'selected' : ''; ?>>Disable
                        </option>
                    </select>
                </div>
            </div>
            <div class="mt-8 flex justify-end">
                <a href="polish_master.php"
                    class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">Back to List</a>
                <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">Save
                    Changes</button>
            </div>
        </form>
    <?php else: ?>
        <p class="text-red-500">Polish record not found.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>