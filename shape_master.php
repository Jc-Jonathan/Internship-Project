<?php
// shape_master.php
include 'header.php';
include 'sidebar.php';

// --- Search Logic ---
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT * FROM shapes";

if (!empty($search_term)) {
    $search_like = "%" . $search_term . "%";
    $sql .= " WHERE shape_name LIKE ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $search_like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql .= " ORDER BY id DESC";
    $result = $conn->query($sql);
}
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <div class="flex justify-between items-center mb-6">
        <h4 class="text-2xl font-bold text-gray-700">Shape Master</h4>
        <?php if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer'): ?>
        <a href="shape_add.php"
            class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center">
            <i class="fas fa-plus mr-2"></i> Add Shape
        </a>
        <?php endif; ?>
    </div>

    <!-- Search Form -->
    <div class="mb-6 flex justify-end">
        <form action="shape_master.php" method="GET" class="flex items-center">
            <label for="search" class="mr-2 text-gray-600">Search:</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                class="shadow-sm border rounded py-2 px-3 text-gray-700" placeholder="Search by shape...">
            <button type="submit" class="ml-2 bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    <!-- Data Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                <tr>
                    <th class="py-3 px-6 text-left">SRNO</th>
                    <th class="py-3 px-6 text-left">Shape Name</th>
                    <th class="py-3 px-6 text-center">Image</th>
                    <th class="py-3 px-6 text-center">Status</th>
                    <th class="py-3 px-6 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 text-sm font-light">
                <?php
                if ($result && $result->num_rows > 0) {
                    $sr_no = 1;
                    while ($row = $result->fetch_assoc()) {
                        $status_color = $row['status'] == 'Enable' ? 'bg-green-200 text-green-800' : 'bg-red-200 text-red-800';
                        echo "<tr class='border-b border-gray-200 hover:bg-gray-100'>";
                        echo "<td class='py-3 px-6 text-left'>" . $sr_no++ . "</td>";
                        echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["shape_name"]) . "</td>";
                        echo "<td class='py-3 px-6 text-center'>";
                        if (!empty($row['image']) && file_exists($row['image'])) {
                            echo "<img src='" . htmlspecialchars($row['image']) . "' alt='" . htmlspecialchars($row['shape_name']) . "' class='h-12 w-12 object-contain mx-auto'>";
                        } else {
                            echo "No Image";
                        }
                        echo "</td>";
                        echo "<td class='py-3 px-6 text-center'><span class='py-1 px-3 rounded-full text-xs " . $status_color . "'>" . htmlspecialchars($row["status"]) . "</span></td>";
                        echo "<td class='py-3 px-6 text-center'>";
                        echo "<div class='flex item-center justify-center'>";
                        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
                            echo "<a href='shape_edit.php?id=" . $row['id'] . "' class='w-4 mr-2 transform hover:text-purple-500 hover:scale-110' title='Edit'><i class='fas fa-pencil-alt'></i></a>";
                            echo "<a href='shape_delete.php?id=" . $row['id'] . "' onclick='return confirm(\"Are you sure?\");' class='w-4 mr-2 transform hover:text-red-500 hover:scale-110' title='Delete'><i class='fas fa-trash-alt'></i></a>";
                        } else {
                            echo "<a href='#' class='w-4 mr-2 text-gray-400' title='View only'><i class='fas fa-eye'></i></a>";
                        }
                        echo "</div>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='text-center py-4'>No shapes found.</td></tr>";
                }
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>