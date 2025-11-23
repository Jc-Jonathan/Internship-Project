<?php
/**
 * Admin - Client Registrations Management
 * List and manage pending/approved/rejected client registrations
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';
require_once __DIR__ . '/../auth_check.php'; // Ensure admin is logged in

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$pdo = getDbConnection();

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = [];
$params = [];

if ($statusFilter !== 'all') {
    $whereConditions[] = "c.status = :status";
    $params['status'] = $statusFilter;
}

if (!empty($searchQuery)) {
    $whereConditions[] = "(c.full_name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search)";
    $params['search'] = "%$searchQuery%";
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM clients c $whereClause");
$countStmt->execute($params);
$totalClients = $countStmt->fetch()['total'];
$totalPages = ceil($totalClients / $perPage);

// Get clients
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        s.name as approved_by_name
    FROM clients c
    LEFT JOIN staff s ON c.approved_by = s.id
    $whereClause
    ORDER BY 
        CASE 
            WHEN c.status = 'pending' THEN 1
            WHEN c.status = 'approved' THEN 2
            WHEN c.status = 'rejected' THEN 3
        END,
        c.created_at DESC
    LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $stmt->bindValue(":$key", $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$clients = $stmt->fetchAll();

// Get status counts
$statusCounts = [
    'all' => $totalClients,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0
];

$countsStmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM clients 
    GROUP BY status
");

foreach ($countsStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = $row['count'];
}

$pageTitle = "Client Registrations";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - DS Diamonds Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body class="bg-gray-50">

    <?php include __DIR__ . '/../header.php'; ?>

    <div class="flex">
        <?php include __DIR__ . '/../sidebar.php'; ?>

        <main class="flex-1 p-6">
            <!-- Header -->
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 flex items-center">
                            <i class="fas fa-users mr-3 text-purple-600"></i>
                            Client Registrations
                        </h1>
                        <p class="text-gray-600 mt-1">Review and manage client registration requests</p>
                    </div>
                    <div class="text-sm text-gray-500">
                        Total: <?php echo number_format($totalClients); ?> registrations
                    </div>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div class="bg-white rounded-lg shadow-sm mb-6 p-1">
                <div class="flex flex-wrap gap-2">
                    <?php
                    $tabs = [
                        'all' => ['label' => 'All', 'icon' => 'list', 'color' => 'gray'],
                        'pending' => ['label' => 'Pending Review', 'icon' => 'clock', 'color' => 'yellow'],
                        'approved' => ['label' => 'Approved', 'icon' => 'check-circle', 'color' => 'green'],
                        'rejected' => ['label' => 'Rejected', 'icon' => 'times-circle', 'color' => 'red']
                    ];
                    
                    foreach ($tabs as $key => $tab):
                        $isActive = $statusFilter === $key;
                        $activeClasses = $isActive 
                            ? "bg-{$tab['color']}-100 text-{$tab['color']}-800 border-{$tab['color']}-300" 
                            : "bg-white text-gray-600 hover:bg-gray-50";
                    ?>
                        <a href="?status=<?php echo $key; ?>&search=<?php echo urlencode($searchQuery); ?>" 
                           class="flex items-center px-4 py-2 rounded-lg border-2 font-semibold transition <?php echo $activeClasses; ?>">
                            <i class="fas fa-<?php echo $tab['icon']; ?> mr-2"></i>
                            <?php echo $tab['label']; ?>
                            <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-bold bg-white/50">
                                <?php echo number_format($statusCounts[$key] ?? 0); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                <form method="GET" class="flex items-center gap-4">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                    
                    <div class="flex-1">
                        <div class="relative">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            <input type="text" 
                                   name="search" 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>"
                                   placeholder="Search by name, email, or phone..."
                                   class="w-full pl-10 pr-4 py-2 border-2 border-gray-300 rounded-lg focus:border-purple-500 focus:outline-none">
                        </div>
                    </div>
                    
                    <button type="submit" class="px-6 py-2 bg-purple-600 text-white rounded-lg font-semibold hover:bg-purple-700 transition">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    
                    <?php if (!empty($searchQuery) || $statusFilter !== 'all'): ?>
                        <a href="?" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition">
                            <i class="fas fa-times mr-2"></i>Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Clients Table -->
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <?php if (empty($clients)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg">No registrations found</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b-2 border-gray-200">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Photo</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Client Details</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Contact</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Submitted</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($clients as $client): 
                                    $statusColors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800'
                                    ];
                                    $statusIcons = [
                                        'pending' => 'clock',
                                        'approved' => 'check-circle',
                                        'rejected' => 'times-circle'
                                    ];
                                ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-4 py-3">
                                            <?php if ($client['thumbnail_path'] && file_exists($client['thumbnail_path'])): ?>
                                                <img src="<?php echo htmlspecialchars(str_replace(__DIR__ . '/../', '', $client['thumbnail_path'])); ?>" 
                                                     alt="<?php echo htmlspecialchars($client['full_name']); ?>"
                                                     class="w-12 h-12 rounded-full object-cover border-2 border-gray-200">
                                            <?php else: ?>
                                                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 font-bold border-2 border-gray-200">
                                                    <?php echo strtoupper(substr($client['full_name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($client['full_name']); ?></div>
                                            <div class="text-sm text-gray-500">
                                                <?php if ($client['dob']): ?>
                                                    <span class="mr-2">
                                                        <i class="fas fa-birthday-cake text-xs"></i>
                                                        <?php echo date('M d, Y', strtotime($client['dob'])); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($client['gender']): ?>
                                                    <span class="capitalize"><?php echo htmlspecialchars($client['gender']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="text-sm">
                                                <div class="flex items-center mb-1">
                                                    <i class="fas fa-envelope text-gray-400 w-4 mr-2"></i>
                                                    <a href="mailto:<?php echo htmlspecialchars($client['email']); ?>" 
                                                       class="text-purple-600 hover:underline">
                                                        <?php echo htmlspecialchars($client['email']); ?>
                                                    </a>
                                                </div>
                                                <?php if ($client['phone']): ?>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-phone text-gray-400 w-4 mr-2"></i>
                                                        <span class="text-gray-700"><?php echo htmlspecialchars($client['phone']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?php echo $statusColors[$client['status']]; ?>">
                                                <i class="fas fa-<?php echo $statusIcons[$client['status']]; ?> mr-1"></i>
                                                <?php echo ucfirst($client['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            <div><?php echo date('M d, Y', strtotime($client['created_at'])); ?></div>
                                            <div class="text-xs text-gray-400"><?php echo date('g:i A', strtotime($client['created_at'])); ?></div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <a href="client_view.php?id=<?php echo $client['id']; ?>" 
                                               class="inline-flex items-center px-3 py-1.5 bg-purple-600 text-white rounded-lg text-sm font-semibold hover:bg-purple-700 transition">
                                                <i class="fas fa-eye mr-1"></i>
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-600">
                                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $perPage, $totalClients); ?> 
                                    of <?php echo number_format($totalClients); ?> results
                                </div>
                                
                                <div class="flex gap-2">
                                    <?php if ($page > 1): ?>
                                        <a href="?status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>&page=<?php echo $page - 1; ?>" 
                                           class="px-3 py-1 border-2 border-gray-300 rounded-lg hover:bg-gray-100 transition">
                                            <i class="fas fa-chevron-left"></i> Previous
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                        <a href="?status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>&page=<?php echo $i; ?>" 
                                           class="px-3 py-1 border-2 rounded-lg font-semibold transition <?php echo $i === $page ? 'bg-purple-600 text-white border-purple-600' : 'border-gray-300 hover:bg-gray-100'; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <a href="?status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>&page=<?php echo $page + 1; ?>" 
                                           class="px-3 py-1 border-2 border-gray-300 rounded-lg hover:bg-gray-100 transition">
                                            Next <i class="fas fa-chevron-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <?php include __DIR__ . '/../footer.php'; ?>

</body>
</html>
