<?php
// staff_add.php
include 'header.php';
include 'sidebar.php';

$add_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $client_name = trim($_POST['client_name']);
    $name = trim($_POST['name']);
    $user_id = trim($_POST['user_id']);
    $status = trim($_POST['status']);
    // IMPORTANT: Storing passwords in plaintext is not secure. 
    // In a real application, you MUST hash the password.
    // $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $password = trim($_POST['password']); // For demonstration purposes only

    $sql = "INSERT INTO staff (client_name, name, user_id, password, status) VALUES (?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sssss", $client_name, $name, $user_id, $password, $status);

        if ($stmt->execute()) {
            $add_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded'>New staff added successfully!</div>";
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
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Add New Staff</h4>
    <?php echo $add_message; ?>
    <form action="staff_add.php" method="post">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Client Name</label>
                <input type="text" name="client_name" class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Name</label>
                <input type="text" name="name" required class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">User ID (Email/Username)</label>
                <input type="text" name="user_id" required class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                <input type="password" name="password" required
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
            <a href="staff_master.php"
                class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">Back to List</a>
            <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">Add
                Staff</button>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>