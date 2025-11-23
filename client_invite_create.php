<?php
// client_invite_create.php - Create Invite Link
require_once 'auth_check.php';
require_client(); // Only clients can create invites

$client_id = get_user_id();
$error_message = '';
$success_message = '';

// Pre-select diamond if provided in URL
$preselected_diamond = isset($_GET['diamond_id']) ? intval($_GET['diamond_id']) : null;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_contact = trim($_POST['customer_contact'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $expiry_days = intval($_POST['expiry_days'] ?? 7);
    $selected_diamonds = $_POST['diamonds'] ?? [];

    // Validation
    if (empty($selected_diamonds)) {
        $error_message = "Please select at least one diamond to share.";
    } elseif ($expiry_days < 1 || $expiry_days > 90) {
        $error_message = "Expiry must be between 1 and 90 days.";
    } elseif (!check_invite_rate_limit($client_id)) {
        $max_daily = get_setting('invite_max_per_client_daily', 20);
        $error_message = "Daily invite limit reached ($max_daily invites per day). Please try again tomorrow.";
    } else {
        // Generate secure token
        $token = generate_secure_token(32); // 64 hex chars

        // Calculate expiry date
        $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));

        // Encode diamond IDs as JSON
        $diamonds_json = json_encode(array_map('intval', $selected_diamonds));

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO invites (client_id, token, customer_name, customer_contact, note, diamonds_shared, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)");

        if ($stmt) {
            $stmt->bind_param("issssss", $client_id, $token, $customer_name, $customer_contact, $note, $diamonds_json, $expires_at);

            if ($stmt->execute()) {
                $invite_id = $stmt->insert_id;

                // Generate invite URL
                $base_url = get_base_url();
                $invite_url = $base_url . "/invite_view.php?token=" . $token;

                log_activity("invite_created", "Invite ID: $invite_id, Diamonds: " . count($selected_diamonds), $client_id);

                set_flash_message("Invite created successfully!", "success");
                header("Location: client_invites.php?new_invite=$invite_id");
                exit;
            } else {
                $error_message = "Error creating invite. Please try again.";
                error_log("Invite creation error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $error_message = "Database error. Please try again.";
            error_log("Invite prepare error: " . $conn->error);
        }
    }
}

// Fetch available diamonds
$diamonds_result = $conn->query("SELECT id, stock_no, shape, size, color, clarity, cut, status FROM diamonds WHERE status = 'Available' ORDER BY stock_no");
$diamonds = [];
if ($diamonds_result) {
    while ($row = $diamonds_result->fetch_assoc()) {
        $diamonds[] = $row;
    }
}

$default_expiry = get_setting('invite_default_expiry_days', 7);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Invite - DS Diamonds</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .sidebar {
            width: 260px;
        }

        .main-content {
            margin-left: 260px;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #7b2ff7, #f83077);
        }

        .diamond-checkbox:checked+label {
            border-color: #7b2ff7;
            background-color: #f3f0ff;
        }
    </style>
</head>

<body class="bg-gray-50">

    <div class="flex">
        <!-- Sidebar -->
        <aside class="sidebar fixed h-screen bg-white border-r border-gray-200 overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center mb-8">
                    <i class="far fa-gem text-3xl text-purple-600 mr-2"></i>
                    <span class="text-xl font-bold">DS<span class="text-pink-600">Diamonds</span></span>
                </div>

                <nav class="space-y-2">
                    <a href="client_dashboard.php"
                        class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-th-large w-5"></i>
                        <span class="ml-3">Dashboard</span>
                    </a>
                    <a href="client_invites.php"
                        class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-link w-5"></i>
                        <span class="ml-3">My Invites</span>
                    </a>
                    <a href="client_invite_create.php"
                        class="flex items-center px-4 py-3 text-white gradient-bg rounded-lg">
                        <i class="fas fa-plus-circle w-5"></i>
                        <span class="ml-3">Create Invite</span>
                    </a>
                    <a href="home.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-home w-5"></i>
                        <span class="ml-3">Home</span>
                    </a>
                    <a href="logout.php" class="flex items-center px-4 py-3 text-red-600 hover:bg-red-50 rounded-lg">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span class="ml-3">Logout</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content flex-1 p-8">
            <div class="max-w-5xl">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Create Invite Link</h1>
                    <p class="text-gray-600">Generate a secure, time-limited invite link to share diamonds with your
                        customers.</p>
                </div>

                <!-- Error/Success Messages -->
                <?php if ($error_message): ?>
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                        <i class="fas fa-exclamation-circle mr-2"></i><?php echo h($error_message); ?>
                    </div>
                <?php endif; ?>

                <form action="client_invite_create.php" method="POST"
                    x-data="{ selectedCount: <?php echo $preselected_diamond ? 1 : 0; ?> }">
                    <div class="grid md:grid-cols-2 gap-8">
                        <!-- Left Column: Customer Info & Settings -->
                        <div class="space-y-6">
                            <!-- Customer Info Card -->
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                                    <i class="fas fa-user mr-2 text-purple-600"></i>Customer Information
                                </h3>

                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Customer Name <span class="text-gray-400">(Optional)</span>
                                        </label>
                                        <input type="text" name="customer_name" maxlength="255"
                                            placeholder="e.g., John Doe"
                                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Contact Number <span class="text-gray-400">(Optional)</span>
                                        </label>
                                        <input type="text" name="customer_contact" maxlength="100"
                                            placeholder="e.g., +1 234 567 8900"
                                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Internal Note <span class="text-gray-400">(Optional)</span>
                                        </label>
                                        <textarea name="note" rows="3" maxlength="500"
                                            placeholder="Private note for your reference..."
                                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Invite Settings Card -->
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                                    <i class="fas fa-cog mr-2 text-purple-600"></i>Invite Settings
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Expires In (Days) <span class="text-red-600">*</span>
                                    </label>
                                    <input type="number" name="expiry_days" min="1" max="90"
                                        value="<?php echo $default_expiry; ?>" required
                                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                    <p class="text-xs text-gray-500 mt-1">Link will expire after this many days (1-90)
                                    </p>
                                </div>
                            </div>

                            <!-- Info Box -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex">
                                    <i class="fas fa-info-circle text-blue-600 mt-1 mr-3"></i>
                                    <div class="text-sm text-blue-800">
                                        <p class="font-semibold mb-1">How it works:</p>
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>Select diamonds to share</li>
                                            <li>Generate secure invite link</li>
                                            <li>Share link with your customer</li>
                                            <li>Customer views read-only details</li>
                                            <li>Link expires automatically</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Diamond Selection -->
                        <div class="space-y-6">
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        <i class="fas fa-gem mr-2 text-purple-600"></i>Select Diamonds
                                    </h3>
                                    <span class="text-sm font-medium text-purple-600"
                                        x-text="selectedCount + ' selected'"></span>
                                </div>

                                <?php if (empty($diamonds)): ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="far fa-gem text-4xl mb-3"></i>
                                        <p>No available diamonds found.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="space-y-2 max-h-[600px] overflow-y-auto pr-2">
                                        <?php foreach ($diamonds as $diamond): ?>
                                            <div>
                                                <input type="checkbox" name="diamonds[]" value="<?php echo $diamond['id']; ?>"
                                                    id="diamond_<?php echo $diamond['id']; ?>" class="diamond-checkbox hidden"
                                                    <?php echo ($preselected_diamond == $diamond['id']) ? 'checked' : ''; ?>
                                                    @change="selectedCount = $el.closest('form').querySelectorAll('input[name=\'diamonds[]\']:checked').length">
                                                <label for="diamond_<?php echo $diamond['id']; ?>"
                                                    class="block p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-purple-300 transition">
                                                    <div class="flex justify-between items-start">
                                                        <div class="flex-1">
                                                            <div class="font-semibold text-gray-800">
                                                                <?php echo h($diamond['stock_no']); ?></div>
                                                            <div class="text-sm text-gray-600 mt-1">
                                                                <?php echo h(ucfirst(strtolower($diamond['shape']))); ?> ·
                                                                <?php echo h($diamond['size']); ?> ct ·
                                                                <?php echo h($diamond['color']); ?> ·
                                                                <?php echo h($diamond['clarity']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="ml-3">
                                                            <i class="far fa-square text-gray-400"></i>
                                                            <i class="fas fa-check-square text-purple-600 hidden"></i>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-8 flex gap-4">
                        <button type="submit"
                            class="gradient-bg text-white px-8 py-3 rounded-lg font-semibold hover:opacity-90 transition flex items-center">
                            <i class="fas fa-link mr-2"></i>Generate Invite Link
                        </button>
                        <a href="client_dashboard.php"
                            class="bg-gray-200 text-gray-700 px-8 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Toggle checkbox icon visually
        document.querySelectorAll('.diamond-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                const label = this.nextElementSibling;
                const icons = label.querySelectorAll('i');
                if (this.checked) {
                    icons[0].classList.add('hidden');
                    icons[1].classList.remove('hidden');
                } else {
                    icons[0].classList.remove('hidden');
                    icons[1].classList.add('hidden');
                }
            });

            // Initialize on page load
            if (checkbox.checked) {
                const label = checkbox.nextElementSibling;
                const icons = label.querySelectorAll('i');
                icons[0].classList.add('hidden');
                icons[1].classList.remove('hidden');
            }
        });
    </script>

</body>

</html>

<?php $conn->close(); ?>