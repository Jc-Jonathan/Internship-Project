<?php
// diamond_master.php
session_start();
require_once 'config.php';

include 'header.php';
include 'sidebar.php';

// --- Column Settings Logic ---
// Define all possible columns
$all_columns = [
    'sr_no' => 'SR NO.',
    'stock_no' => 'Stock',
    'shape' => 'Shape',
    'size' => 'Size',
    'color' => 'Color',
    'clarity' => 'Clarity',
    'cut' => 'Cut',
    'polish' => 'Polish',
    'symmetry' => 'Symmetry',
    'diamond_type' => 'Diamond Type'
];

// Set default columns to show if not set in session
if (!isset($_SESSION['diamond_columns'])) {
    $_SESSION['diamond_columns'] = array_keys($all_columns);
}
$visible_columns = $_SESSION['diamond_columns'];

// --- Search Logic ---
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT * FROM diamonds";

if (!empty($search_term)) {
    $search_like = "%" . $search_term . "%";
    $sql .= " WHERE stock_no LIKE ? OR shape LIKE ? OR color LIKE ? OR clarity LIKE ? OR cut LIKE ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $search_like, $search_like, $search_like, $search_like, $search_like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql .= " ORDER BY id DESC";
    $result = $conn->query($sql);
}

// --- Message Handling (from upload/column settings) ---
$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <div class="flex justify-between items-center mb-6">
        <h4 class="text-2xl font-bold text-gray-700">Diamond Master</h4>
    </div>

    <?php if ($message)
        echo $message; ?>

    <!-- Top Action Buttons & Search -->
    <div class="flex flex-wrap justify-between items-center mb-6 gap-4">
        <div class="flex flex-wrap gap-2">
            <?php if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer'): ?>
                <a href="diamond_add.php"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-plus mr-2"></i> Add</a>
                <button onclick="openModal('uploadModal')"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-upload mr-2"></i> Upload</button>
                <a href="diamond_download.php?type=demo"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-download mr-2"></i> Download Demo</a>
                <a href="diamond_download.php?type=sold"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-download mr-2"></i> Demo Sold Excel</a>
                <button onclick="openModal('uploadSoldModal')"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-upload mr-2"></i> Upload Sold</button>
                <button onclick="openModal('columnsModal')"
                    class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded flex items-center"><i
                        class="fas fa-cog mr-2"></i> Column Settings</button>
            <?php else: ?>
                <!-- Customer: no action buttons (view-only) -->
            <?php endif; ?>
        </div>
        <!-- Search Form -->
        <form action="diamond_master.php" method="GET" class="flex items-center">
            <label for="search" class="mr-2 text-gray-600">Search:</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                class="shadow-sm border rounded py-2 px-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-pink-500"
                placeholder="Search diamonds...">
            <button type="submit" class="ml-2 bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded"><i
                    class="fas fa-search"></i></button>
        </form>
    </div>

    <!-- Data Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                <tr>
                    <?php foreach ($all_columns as $key => $value): ?>
                        <?php if (in_array($key, $visible_columns)): ?>
                            <th class="py-3 px-6 text-left"><?php echo $value; ?></th>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <th class="py-3 px-6 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 text-sm font-light">
                <?php
                if ($result && $result->num_rows > 0) {
                    $sr_no = 1;
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr class='border-b border-gray-200 hover:bg-gray-100'>";
                        if (in_array('sr_no', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . $sr_no++ . "</td>";
                        if (in_array('stock_no', $visible_columns))
                            echo "<td class='py-3 px-6 text-left font-semibold'>" . htmlspecialchars($row["stock_no"]) . "</td>";
                        if (in_array('shape', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["shape"]) . "</td>";
                        if (in_array('size', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["size"]) . "</td>";
                        if (in_array('color', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["color"]) . "</td>";
                        if (in_array('clarity', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["clarity"]) . "</td>";
                        if (in_array('cut', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["cut"]) . "</td>";
                        if (in_array('polish', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["polish"]) . "</td>";
                        if (in_array('symmetry', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["symmetry"]) . "</td>";
                        if (in_array('diamond_type', $visible_columns))
                            echo "<td class='py-3 px-6 text-left'>" . htmlspecialchars($row["diamond_type"]) . "</td>";
                        echo "<td class='py-3 px-6 text-center'><div class='flex item-center justify-center'>";
                        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
                            echo "<a href='diamond_edit.php?id=" . $row['id'] . "' class='w-4 mr-2 transform hover:text-purple-500 hover:scale-110' title='Edit'><i class='fas fa-pencil-alt'></i></a>";
                            echo "<a href='diamond_delete.php?id=" . $row['id'] . "' onclick='return confirm(\"Are you sure?\");' class='w-4 mr-2 transform hover:text-red-500 hover:scale-110' title='Delete'><i class='fas fa-trash-alt'></i></a>";
                        } else {
                            // Customer: show only view icon/link (optional)
                            echo "<a href='diamond_master.php#' class='w-4 mr-2 text-gray-400' title='View only'><i class='fas fa-eye'></i></a>";
                        }
                        echo "</div></td>";
                        echo "</tr>";
                    }
                } else {
                    $colspan = count($visible_columns) + 1;
                    echo "<tr><td colspan='" . $colspan . "' class='text-center py-4'>No diamonds found.</td></tr>";
                }
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Upload Modal -->
<div id="uploadModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Upload Via Excel</h3>
            <div class="mt-2 px-7 py-3">
                <form action="diamond_upload.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="upload_type" value="new">
                    <input type="file" name="excel_file"
                        class="text-sm text-grey-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-pink-50 file:text-pink-700 hover:file:bg-pink-100" />
                    <div class="items-center px-4 py-3">
                        <button type="button" onclick="closeModal('uploadModal')"
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 mr-2">Close</button>
                        <button type="submit"
                            class="px-4 py-2 bg-pink-600 text-white rounded hover:bg-pink-700">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Upload Sold Modal -->
<div id="uploadSoldModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Upload Sold Diamonds</h3>
            <div class="mt-2 px-7 py-3">
                <form action="diamond_upload.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="upload_type" value="sold">
                    <input type="file" name="excel_file"
                        class="text-sm text-grey-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-pink-50 file:text-pink-700 hover:file:bg-pink-100" />
                    <div class="items-center px-4 py-3">
                        <button type="button" onclick="closeModal('uploadSoldModal')"
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 mr-2">Close</button>
                        <button type="submit"
                            class="px-4 py-2 bg-pink-600 text-white rounded hover:bg-pink-700">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Column Settings Modal -->
<div id="columnsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-1/3 shadow-lg rounded-md bg-white">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Column Settings</h3>
        <form action="diamond_columns.php" method="post">
            <div class="grid grid-cols-2 gap-4">
                <?php foreach ($all_columns as $key => $value): ?>
                    <div>
                        <input type="checkbox" name="columns[]" value="<?php echo $key; ?>" id="col_<?php echo $key; ?>"
                            <?php echo in_array($key, $visible_columns) ? 'checked' : ''; ?>>
                        <label for="col_<?php echo $key; ?>" class="ml-2"><?php echo $value; ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="items-center px-4 py-3 text-right">
                <button type="button" onclick="closeModal('columnsModal')"
                    class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 mr-2">Close</button>
                <button type="submit" class="px-4 py-2 bg-pink-600 text-white rounded hover:bg-pink-700">Save
                    Settings</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
    }
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }
</script>

<?php
include 'footer.php';
?>