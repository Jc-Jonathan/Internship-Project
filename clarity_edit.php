<?php
// clarity_edit.php
include 'header.php';
include 'sidebar.php';

// Prevent customers from accessing write endpoints
if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

$clarity_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$update_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['clarity_id'])) {
    $clarity_id = intval($_POST['clarity_id']);
    $clarity_name = trim($_POST['clarity_name']);
    $status = trim($_POST['status']);

    $sql = "UPDATE clarities SET clarity_name=?, status=? WHERE id=?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssi", $clarity_name, $status, $clarity_id);
        if ($stmt->execute()) {
            $update_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>Clarity updated successfully!</div>";
        } else {
            $update_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

$clarity = null;
if ($clarity_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM clarities WHERE id = ?");
    $stmt->bind_param("i", $clarity_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $clarity = $result->fetch_assoc();
    }
    $stmt->close();
}
$conn->close();
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Edit Clarity</h4>
    <?php echo $update_message; ?>
    <?php if ($clarity): ?>
        <form action="clarity_edit.php?id=<?php echo $clarity_id; ?>" method="post">
            <input type="hidden" name="clarity_id" value="<?php echo $clarity['id']; ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Clarity Name</label>
                    <input type="text" name="clarity_name" required
                        value="<?php echo htmlspecialchars($clarity['clarity_name']); ?>"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                    <select name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                        <option value="Enable" <?php echo ($clarity['status'] == 'Enable') ? 'selected' : ''; ?>>Enable
                        </option>
                        <option value="Disable" <?php echo ($clarity['status'] == 'Disable') ? 'selected' : ''; ?>>Disable
                        </option>
                    </select>
                </div>
            </div>
            <div class="mt-8 flex justify-end">
                <a href="clarity_master.php"
                    class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">Back to List</a>
                <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">Save
                    Changes</button>
            </div>
        </form>
    <?php else: ?>
        <p class="text-red-500">Clarity not found.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>