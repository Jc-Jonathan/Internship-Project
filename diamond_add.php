<?php
// diamond_add.php
include 'header.php';
include 'sidebar.php';

$add_message = '';

// Create uploads directories if they don't exist
$cert_dir = 'uploads/certificates/';
$image_dir = 'uploads/diamonds/';
if (!file_exists($cert_dir)) {
    mkdir($cert_dir, 0777, true);
}
if (!file_exists($image_dir)) {
    mkdir($image_dir, 0777, true);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize input
    $stock_no = trim($_POST['stock_no']);
    $shape = trim($_POST['shape']);
    $size = trim($_POST['size']);
    $color = trim($_POST['color']);
    $clarity = trim($_POST['clarity']);
    $cut = trim($_POST['cut']);
    $polish = trim($_POST['polish']);
    $symmetry = trim($_POST['symmetry']);
    $diamond_type = trim($_POST['diamond_type']);

    // Handle certificate upload
    $certificate_url = null;
    if (isset($_FILES['certificate']) && $_FILES['certificate']['error'] == 0) {
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $file_type = $_FILES['certificate']['type'];

        if (in_array($file_type, $allowed_types)) {
            $file_extension = pathinfo($_FILES['certificate']['name'], PATHINFO_EXTENSION);
            $new_filename = 'cert_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $cert_dir . $new_filename;

            if (move_uploaded_file($_FILES['certificate']['tmp_name'], $upload_path)) {
                $certificate_url = $upload_path;
            } else {
                $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error uploading certificate file.</div>";
            }
        } else {
            $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Invalid certificate file type. Only PDF, JPG, and PNG files are allowed.</div>";
        }
    }

    // Handle diamond image upload
    $image_url = null;
    if (isset($_FILES['diamond_image']) && $_FILES['diamond_image']['error'] == 0) {
        $allowed_image_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $image_type = $_FILES['diamond_image']['type'];

        if (in_array($image_type, $allowed_image_types)) {
            $image_extension = pathinfo($_FILES['diamond_image']['name'], PATHINFO_EXTENSION);
            $new_image_name = 'diamond_' . time() . '_' . uniqid() . '.' . $image_extension;
            $image_upload_path = $image_dir . $new_image_name;

            if (move_uploaded_file($_FILES['diamond_image']['tmp_name'], $image_upload_path)) {
                $image_url = $image_upload_path;
            } else {
                $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error uploading diamond image.</div>";
            }
        } else {
            $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Invalid image file type. Only JPG, PNG, and WebP images are allowed.</div>";
        }
    }

    if (empty($add_message)) {
        // Prepare an insert statement
        $sql = "INSERT INTO diamonds (stock_no, shape, size, color, clarity, cut, polish, symmetry, diamond_type, certificate_url, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssdssssssss", $stock_no, $shape, $size, $color, $clarity, $cut, $polish, $symmetry, $diamond_type, $certificate_url, $image_url);

            if ($stmt->execute()) {
                $uploads = [];
                if ($certificate_url)
                    $uploads[] = "certificate";
                if ($image_url)
                    $uploads[] = "image";
                $upload_text = !empty($uploads) ? " with " . implode(" and ", $uploads) : "";

                $add_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4'>
                    <strong>Success!</strong> New diamond added successfully" . $upload_text . "!
                </div>";
            } else {
                $add_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
    }
}

// Fetch data for dropdowns
$shapes = $conn->query("SELECT shape_name FROM shapes WHERE status='Enable' ORDER BY shape_name");
$colors = $conn->query("SELECT color_name FROM colors WHERE status='Enable' ORDER BY color_name");
$clarities = $conn->query("SELECT clarity_name FROM clarities WHERE status='Enable' ORDER BY clarity_name");
$cuts = $conn->query("SELECT cut_name FROM cuts WHERE status='Enable' ORDER BY cut_name");
$polishes = $conn->query("SELECT polish_name FROM polishes WHERE status='Enable' ORDER BY polish_name");
// Assuming you have a symmetries table now
// $symmetries = $conn->query("SELECT symmetry_name FROM symmetries WHERE status='Enable' ORDER BY symmetry_name");

?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <h4 class="text-2xl font-bold text-gray-700 mb-6">Add New Diamond</h4>

    <?php echo $add_message; ?>

    <form action="diamond_add.php" method="post" enctype="multipart/form-data">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Stock No -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Stock No</label>
                <input type="text" name="stock_no" required
                    class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <!-- Shape -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Shape</label>
                <select name="shape" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <?php while ($row = $shapes->fetch_assoc())
                        echo "<option value='" . $row['shape_name'] . "'>" . $row['shape_name'] . "</option>"; ?>
                </select>
            </div>
            <!-- Size -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Size</label>
                <input type="number" step="0.01" name="size"
                    class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <!-- Color -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Color</label>
                <select name="color" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <?php while ($row = $colors->fetch_assoc())
                        echo "<option value='" . $row['color_name'] . "'>" . $row['color_name'] . "</option>"; ?>
                </select>
            </div>
            <!-- Clarity -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Clarity</label>
                <select name="clarity" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <?php while ($row = $clarities->fetch_assoc())
                        echo "<option value='" . $row['clarity_name'] . "'>" . $row['clarity_name'] . "</option>"; ?>
                </select>
            </div>
            <!-- Cut -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Cut</label>
                <select name="cut" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <?php while ($row = $cuts->fetch_assoc())
                        echo "<option value='" . $row['cut_name'] . "'>" . $row['cut_name'] . "</option>"; ?>
                </select>
            </div>
            <!-- Polish -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Polish</label>
                <select name="polish" class="shadow border rounded w-full py-2 px-3 text-gray-700">
                    <?php while ($row = $polishes->fetch_assoc())
                        echo "<option value='" . $row['polish_name'] . "'>" . $row['polish_name'] . "</option>"; ?>
                </select>
            </div>
            <!-- Symmetry -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Symmetry</label>
                <input type="text" name="symmetry" class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
            <!-- Diamond Type -->
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Diamond Type</label>
                <input type="text" name="diamond_type" class="shadow border rounded w-full py-2 px-3 text-gray-700">
            </div>
        </div>

        <!-- Upload Section -->
        <div class="mt-6 grid md:grid-cols-2 gap-6">
            <!-- Diamond Image Upload -->
            <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border-2 border-blue-200">
                <div class="flex items-center mb-4">
                    <i class="fas fa-image text-2xl text-blue-600 mr-3"></i>
                    <h5 class="text-lg font-bold text-gray-700">Diamond Image</h5>
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        Upload Image (JPG, PNG, or WebP)
                        <span class="text-gray-500 font-normal italic">- Optional</span>
                    </label>
                    <input type="file" name="diamond_image" accept=".jpg,.jpeg,.png,.webp"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700 bg-white file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Accepted formats: JPG, PNG, WebP. Max: 10MB
                    </p>
                </div>
            </div>

            <!-- Certificate Upload -->
            <div class="p-6 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border-2 border-purple-200">
                <div class="flex items-center mb-4">
                    <i class="fas fa-certificate text-2xl text-purple-600 mr-3"></i>
                    <h5 class="text-lg font-bold text-gray-700">Diamond Certificate</h5>
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        Upload Certificate (PDF, JPG, or PNG)
                        <span class="text-gray-500 font-normal italic">- Optional</span>
                    </label>
                    <input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700 bg-white file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100">
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Accepted formats: PDF, JPG, PNG. Max: 10MB
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-8 flex justify-end">
            <a href="diamond_master.php"
                class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded mr-2">
                Back to List
            </a>
            <button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded">
                Add Diamond
            </button>
        </div>
    </form>
</div>

<?php
$conn->close();
include 'footer.php';
?>