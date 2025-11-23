<?php
// customer_edit.php
include 'header.php';
include 'sidebar.php';

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$update_message = '';

// Handle form submission for updating
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['customer_id'])) {
    $customer_id = intval($_POST['customer_id']);
    $customer_name = trim($_POST['customer_name']);
    $contact_no = trim($_POST['contact_no']);
    $status = trim($_POST['status']);

    $sql = "UPDATE customers SET customer_name=?, contact_no=?, status=? WHERE id=?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sssi", $customer_name, $contact_no, $status, $customer_id);

        if ($stmt->execute()) {
            $update_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4'>Customer details updated successfully!</div>";
        } else {
            $update_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

// Fetch the current customer data
$customer = null;
if ($customer_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $customer = $result->fetch_assoc();
    }
    $stmt->close();
}
$conn->close();
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Edit Customer</h4>

    <?php echo $update_message; ?>

    <?php if ($customer): ?>
        <form action="customer_edit.php?id=<?php echo $customer_id; ?>" method="post">
            <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Customer Name</label>
                    <input type="text" name="customer_name" required
                        value="<?php echo htmlspecialchars($customer['customer_name']); ?>"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Contact No</label>
                    <input type="text" name="contact_no" required
                        value="<?php echo htmlspecialchars($customer['contact_no']); ?>"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                    <select name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                        <option value="Enable" <?php echo ($customer['status'] == 'Enable') ? 'selected' : ''; ?>>Enable
                        </option>
                        <option value="Disable" <?php echo ($customer['status'] == 'Disable') ? 'selected' : ''; ?>>Disable
                        </option>
                    </select>
                </div>
            </div>

            <div class="mt-8 flex justify-end">
                <a href="customer_master.php"
                    class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">
                    Back to List
                </a>
                <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">
                    Save Changes
                </button>
            </div>
        </form>
    <?php else: ?>
        <p class="text-red-500">Customer not found.</p>
    <?php endif; ?>
</div>

<?php
include 'footer.php';
?>