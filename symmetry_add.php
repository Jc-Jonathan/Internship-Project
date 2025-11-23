<?php
// symmetry_add.php
include 'header.php';
include 'sidebar.php';

// Prevent customers from accessing write endpoints
if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

$add_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $symmetry_name = trim($_POST['symmetry_name']);
    $status = trim($_POST['status']);

    $sql = "INSERT INTO symmetries (symmetry_name, status) VALUES (?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ss", $symmetry_name, $status);
        if ($stmt->execute()) {
            $add_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>New symmetry record added successfully!</div>";
        } else {
            $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Add New Symmetry</h4>
    <?php echo $add_message; ?>
    <form action="symmetry_add.php" method="post">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Symmetry Name</label>
                <input type="text" name="symmetry_name" required
                    class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                <select name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <option value="Enable">Enable</option>
                    <option value="Disable">Disable</option>
                </select>
            </div>
        </div>
        <div class="mt-8 flex justify-end">
            <a href="symmetry_master.php"
                class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">Back to List</a>
            <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">Add
                Symmetry</button>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>