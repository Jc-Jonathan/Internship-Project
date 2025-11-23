<?php
/**
 * Admin - Pending Client Registrations
 * View and manage client registration requests
 */

require_once __DIR__ . '/../auth_check.php';
require_admin(); // Only admins can access

require_once __DIR__ . '/../config_registration.php';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filter
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $pdo = getDbConnection();

    // Build query
    $whereConditions = [];
    $params = [];

    if (!empty($statusFilter) && $statusFilter !== 'all') {
        $whereConditions[] = "c.status = :status";
        $params['status'] = $statusFilter;
    }

    if (!empty($searchTerm)) {
        $whereConditions[] = "(c.full_name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search)";
        $params['search'] = "%$searchTerm%";
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM clients c $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalRecords = $stmt->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get clients
    $sql = "
        SELECT c.*, 
               s.name as approved_by_name
        FROM clients c
        LEFT JOIN staff s ON c.approved_by = s.id
        $whereClause
        ORDER BY 
            CASE WHEN c.status = 'pending' THEN 1 ELSE 2 END,
            c.created_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $clients = $stmt->fetchAll();

    // Get counts for badges
    $countSql = "SELECT status, COUNT(*) as count FROM clients GROUP BY status";
    $stmt = $pdo->query($countSql);
    $statusCounts = [];
    while ($row = $stmt->fetch()) {
        $statusCounts[$row['status']] = $row['count'];
    }

} catch (PDOException $e) {
    error_log("Database error in pending_registrations.php: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

include __DIR__ . '/../header.php';
include __DIR__ . '/../sidebar.php';
?>

<!-- Main Content -->
<div class="bg-white p-8 rounded-lg shadow-md w-full">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h4 class="text-2xl font-bold text-gray-700">Client Registrations</h4>
            <p class="text-sm text-gray-600 mt-1">Review and manage client registration requests</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-semibold">
                <?php echo $statusCounts['pending'] ?? 0; ?> Pending
            </span>
            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                <?php echo $statusCounts['approved'] ?? 0; ?> Approved
            </span>
            <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                <?php echo $statusCounts['rejected'] ?? 0; ?> Rejected
            </span>
        </div>
    </div>

    <!-- Filters -->
    <form action="pending_registrations.php" method="GET" class="mb-6">
        <div class="flex flex-wrap gap-4 items-end">
            <!-- Status Filter -->
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved
                    </option>
                    <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected
                    </option>
                </select>
            </div>

            <!-- Search -->
            <div class="flex-1 min-w-[300px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>"
                    placeholder="Name, email, or phone..."
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            </div>

            <!-- Buttons -->
            <div class="flex gap-2">
                <button type="submit"
                    class="bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2 px-6 rounded-lg transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <a href="pending_registrations.php"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-2 px-6 rounded-lg transition">
                    Clear
                </a>
            </div>
        </div>
    </form>

    <!-- Clients Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200 text-gray-600 uppercase text-sm">
                <tr>
                    <th class="py-3 px-6 text-left">Photo</th>
                    <th class="py-3 px-6 text-left">Name</th>
                    <th class="py-3 px-6 text-left">Email</th>
                    <th class="py-3 px-6 text-left">Phone</th>
                    <th class="py-3 px-6 text-center">Status</th>
                    <th class="py-3 px-6 text-center">Submitted</th>
                    <th class="py-3 px-6 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 text-sm">
                <?php if (empty($clients)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-2 block"></i>
                            No registration requests found
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clients as $client): ?>
                        <?php
                        $statusColors = [
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'approved' => 'bg-green-100 text-green-800',
                            'rejected' => 'bg-red-100 text-red-800'
                        ];
                        $statusColor = $statusColors[$client['status']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="py-3 px-6">
                                <?php if (!empty($client['thumbnail_path']) && file_exists($client['thumbnail_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($client['thumbnail_path']); ?>" alt="Photo"
                                        class="w-12 h-12 rounded-full object-cover border-2 border-purple-200">
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                                        <i class="fas fa-user text-purple-600"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-6 text-left">
                                <div class="font-semibold"><?php echo htmlspecialchars($client['full_name']); ?></div>
                                <?php if ($client['email_verified']): ?>
                                    <span class="text-xs text-green-600">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($client['email']); ?></td>
                            <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($client['phone'] ?? 'N/A'); ?></td>
                            <td class="py-3 px-6 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $statusColor; ?>">
                                    <?php echo ucfirst($client['status']); ?>
                                </span>
                            </td>
                            <td class="py-3 px-6 text-center text-xs">
                                <?php echo date('M d, Y', strtotime($client['created_at'])); ?>
                            </td>
                            <td class="py-3 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="client_view.php?id=<?php echo $client['id']; ?>"
                                        class="text-purple-600 hover:text-purple-800 transition" title="View Details">
                                        <i class="fas fa-eye text-lg"></i>
                                    </a>
                                    <?php if ($client['status'] === 'pending'): ?>
                                        <button
                                            onclick="quickApprove(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['full_name']); ?>')"
                                            class="text-green-600 hover:text-green-800 transition" title="Quick Approve">
                                            <i class="fas fa-check-circle text-lg"></i>
                                        </button>
                                        <button
                                            onclick="quickReject(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['full_name']); ?>')"
                                            class="text-red-600 hover:text-red-800 transition" title="Quick Reject">
                                            <i class="fas fa-times-circle text-lg"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex justify-center items-center gap-2">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchTerm); ?>"
                    class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
            <?php endif; ?>

            <span class="px-4 py-2 text-gray-600">
                Page <?php echo $page; ?> of <?php echo $totalPages; ?>
            </span>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchTerm); ?>"
                    class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    function quickApprove(clientId, clientName) {
        if (confirm(`Approve registration for ${clientName}?\n\nThey will receive an email notification.`)) {
            window.location.href = `approve_registration.php?id=${clientId}&action=approve&quick=1`;
        }
    }

    function quickReject(clientId, clientName) {
        const reason = prompt(`Reject registration for ${clientName}?\n\nOptional: Enter reason for rejection:`);
        if (reason !== null) {
            window.location.href = `approve_registration.php?id=${clientId}&action=reject&message=${encodeURIComponent(reason)}&quick=1`;
        }
    }
</script>

<?php include __DIR__ . '/../footer.php'; ?>