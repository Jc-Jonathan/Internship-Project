<?php
/**
 * Admin - View Client Registration Details
 * View full client details and approve/reject registration
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';
require_once __DIR__ . '/../auth_check.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$pdo = getDbConnection();
$clientId = intval($_GET['id'] ?? 0);

if ($clientId <= 0) {
    header("Location: clients.php");
    exit;
}

// Get client details
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        s.name as approved_by_name,
        s.user_id as approved_by_username
    FROM clients c
    LEFT JOIN staff s ON c.approved_by = s.id
    WHERE c.id = :id
");
$stmt->execute(['id' => $clientId]);
$client = $stmt->fetch();

if (!$client) {
    header("Location: clients.php");
    exit;
}

// Get audit log for this client
$logStmt = $pdo->prepare("
    SELECT 
        a.*,
        s.name as admin_name
    FROM registration_audit_log a
    LEFT JOIN staff s ON a.admin_id = s.id
    WHERE a.client_id = :client_id
    ORDER BY a.created_at DESC
");
$logStmt->execute(['client_id' => $clientId]);
$auditLogs = $logStmt->fetchAll();

$pageTitle = "View Registration - " . htmlspecialchars($client['full_name']);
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
                <a href="clients.php" class="text-purple-600 hover:text-purple-800 font-semibold mb-3 inline-block">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Registrations
                </a>
                
                <div class="flex items-center justify-between">
                    <h1 class="text-3xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-user-circle mr-3 text-purple-600"></i>
                        Client Registration Details
                    </h1>
                    <?php
                    $statusColors = [
                        'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                        'approved' => 'bg-green-100 text-green-800 border-green-300',
                        'rejected' => 'bg-red-100 text-red-800 border-red-300'
                    ];
                    $statusIcons = [
                        'pending' => 'clock',
                        'approved' => 'check-circle',
                        'rejected' => 'times-circle'
                    ];
                    ?>
                    <span class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold border-2 <?php echo $statusColors[$client['status']]; ?>">
                        <i class="fas fa-<?php echo $statusIcons[$client['status']]; ?> mr-2"></i>
                        <?php echo strtoupper($client['status']); ?>
                    </span>
                </div>
            </div>

            <!-- Messages -->
            <div id="messageContainer"></div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column - Client Info -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- Personal Information -->
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center mr-3">
                                <i class="fas fa-user text-purple-600"></i>
                            </div>
                            Personal Information
                        </h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Full Name</label>
                                <p class="text-gray-800 mt-1"><?php echo htmlspecialchars($client['full_name']); ?></p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Email Address</label>
                                <p class="text-gray-800 mt-1">
                                    <a href="mailto:<?php echo htmlspecialchars($client['email']); ?>" 
                                       class="text-purple-600 hover:underline">
                                        <?php echo htmlspecialchars($client['email']); ?>
                                    </a>
                                    <?php if ($client['email_verified']): ?>
                                        <span class="ml-2 text-green-600" title="Email verified">
                                            <i class="fas fa-check-circle"></i>
                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Phone Number</label>
                                <p class="text-gray-800 mt-1"><?php echo htmlspecialchars($client['phone'] ?: 'Not provided'); ?></p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Date of Birth</label>
                                <p class="text-gray-800 mt-1">
                                    <?php 
                                    if ($client['dob']) {
                                        echo date('F d, Y', strtotime($client['dob']));
                                        $age = date_diff(date_create($client['dob']), date_create('today'))->y;
                                        echo " <span class='text-gray-500'>($age years old)</span>";
                                    } else {
                                        echo 'Not provided';
                                    }
                                    ?>
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Gender</label>
                                <p class="text-gray-800 mt-1 capitalize"><?php echo htmlspecialchars($client['gender'] ?: 'Not provided'); ?></p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-semibold text-gray-600">Registration Date</label>
                                <p class="text-gray-800 mt-1"><?php echo date('F d, Y g:i A', strtotime($client['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($client['address']): ?>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <label class="text-sm font-semibold text-gray-600">Address</label>
                                <p class="text-gray-800 mt-1"><?php echo nl2br(htmlspecialchars($client['address'])); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($client['notes']): ?>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <label class="text-sm font-semibold text-gray-600">Additional Notes</label>
                                <p class="text-gray-800 mt-1"><?php echo nl2br(htmlspecialchars($client['notes'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Admin Decision -->
                    <?php if ($client['status'] !== 'pending'): ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg <?php echo $client['status'] === 'approved' ? 'bg-green-100' : 'bg-red-100'; ?> flex items-center justify-center mr-3">
                                    <i class="fas fa-<?php echo $client['status'] === 'approved' ? 'check' : 'times'; ?> <?php echo $client['status'] === 'approved' ? 'text-green-600' : 'text-red-600'; ?>"></i>
                                </div>
                                Admin Decision
                            </h2>
                            
                            <div class="space-y-3">
                                <div>
                                    <label class="text-sm font-semibold text-gray-600">Decision</label>
                                    <p class="text-gray-800 mt-1 capitalize font-semibold"><?php echo $client['status']; ?></p>
                                </div>
                                
                                <?php if ($client['approved_by_name']): ?>
                                    <div>
                                        <label class="text-sm font-semibold text-gray-600">Reviewed By</label>
                                        <p class="text-gray-800 mt-1"><?php echo htmlspecialchars($client['approved_by_name']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($client['reviewed_at']): ?>
                                    <div>
                                        <label class="text-sm font-semibold text-gray-600">Review Date</label>
                                        <p class="text-gray-800 mt-1"><?php echo date('F d, Y g:i A', strtotime($client['reviewed_at'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($client['admin_message']): ?>
                                    <div>
                                        <label class="text-sm font-semibold text-gray-600">Message to Client</label>
                                        <p class="text-gray-800 mt-1 p-3 bg-gray-50 rounded border border-gray-200">
                                            <?php echo nl2br(htmlspecialchars($client['admin_message'])); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Audit Log -->
                    <?php if (!empty($auditLogs)): ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center mr-3">
                                    <i class="fas fa-history text-blue-600"></i>
                                </div>
                                Activity Log
                            </h2>
                            
                            <div class="space-y-3">
                                <?php foreach ($auditLogs as $log): ?>
                                    <div class="flex items-start border-l-4 border-gray-300 pl-4 py-2">
                                        <div class="flex-1">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-semibold text-gray-800 capitalize"><?php echo htmlspecialchars($log['action']); ?></span>
                                                <?php if ($log['new_status']): ?>
                                                    <span class="text-sm text-gray-600">→ <?php echo ucfirst($log['new_status']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($log['admin_name']): ?>
                                                <p class="text-sm text-gray-500">By: <?php echo htmlspecialchars($log['admin_name']); ?></p>
                                            <?php endif; ?>
                                            <p class="text-xs text-gray-400"><?php echo date('M d, Y g:i A', strtotime($log['created_at'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Right Column - Photo & Actions -->
                <div class="space-y-6">
                    
                    <!-- Photo -->
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center mr-3">
                                <i class="fas fa-camera text-purple-600"></i>
                            </div>
                            Profile Photo
                        </h2>
                        
                        <?php if ($client['photo_path'] && file_exists($client['photo_path'])): 
                            $photoUrl = str_replace(__DIR__ . '/../', '', $client['photo_path']);
                        ?>
                            <div class="text-center">
                                <img src="../<?php echo htmlspecialchars($photoUrl); ?>" 
                                     alt="<?php echo htmlspecialchars($client['full_name']); ?>"
                                     class="w-full rounded-lg shadow-md mb-3">
                                <a href="../<?php echo htmlspecialchars($photoUrl); ?>" 
                                   target="_blank"
                                   class="text-sm text-purple-600 hover:underline">
                                    <i class="fas fa-external-link-alt mr-1"></i>View Full Size
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8 bg-gray-50 rounded-lg">
                                <i class="fas fa-user-circle text-6xl text-gray-300 mb-2"></i>
                                <p class="text-gray-500">No photo uploaded</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <?php if ($client['status'] === 'pending'): ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">Review Actions</h2>
                            
                            <form id="actionForm" class="space-y-4">
                                <input type="hidden" name="client_id" value="<?php echo $clientId; ?>">
                                <input type="hidden" name="action" id="actionInput">
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                                        Message to Client <span class="text-gray-400 font-normal">(Optional)</span>
                                    </label>
                                    <textarea name="admin_message" 
                                              id="adminMessage"
                                              rows="4"
                                              class="w-full px-3 py-2 border-2 border-gray-300 rounded-lg focus:border-purple-500 focus:outline-none"
                                              placeholder="Add a message that will be sent to the client..."></textarea>
                                </div>
                                
                                <div class="space-y-3">
                                    <button type="button" 
                                            onclick="handleAction('approve')"
                                            class="w-full py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition flex items-center justify-center">
                                        <i class="fas fa-check-circle mr-2"></i>
                                        Approve Registration
                                    </button>
                                    
                                    <button type="button" 
                                            onclick="handleAction('reject')"
                                            class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-bold rounded-lg transition flex items-center justify-center">
                                        <i class="fas fa-times-circle mr-2"></i>
                                        Reject Registration
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Info Box -->
                    <div class="bg-blue-50 border-2 border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-2 mt-1"></i>
                            <div class="text-sm text-blue-800">
                                <p class="font-semibold mb-1">Review Guidelines</p>
                                <ul class="space-y-1 text-blue-700">
                                    <li>• Verify photo matches provided information</li>
                                    <li>• Check email and phone validity</li>
                                    <li>• Ensure all required fields are complete</li>
                                    <li>• Client will receive email notification</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>

    <?php include __DIR__ . '/../footer.php'; ?>

    <script>
        async function handleAction(action) {
            const confirmed = confirm(`Are you sure you want to ${action} this registration?`);
            if (!confirmed) return;

            const form = document.getElementById('actionForm');
            const formData = new FormData(form);
            formData.set('action', action);

            // Disable buttons
            document.querySelectorAll('button[type="button"]').forEach(btn => {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            });

            try {
                const response = await fetch('client_action.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    showMessage(data.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showMessage(data.message || 'Action failed', 'error');
                    // Re-enable buttons
                    document.querySelectorAll('button[type="button"]').forEach((btn, index) => {
                        btn.disabled = false;
                        btn.innerHTML = index === 0 
                            ? '<i class="fas fa-check-circle mr-2"></i>Approve Registration'
                            : '<i class="fas fa-times-circle mr-2"></i>Reject Registration';
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                showMessage('An error occurred. Please try again.', 'error');
            }
        }

        function showMessage(message, type) {
            const colors = {
                success: 'bg-green-50 border-green-200 text-green-800',
                error: 'bg-red-50 border-red-200 text-red-800'
            };
            const icons = {
                success: 'check-circle',
                error: 'times-circle'
            };

            const container = document.getElementById('messageContainer');
            container.innerHTML = `
                <div class="rounded-lg border-2 px-4 py-3 ${colors[type]} flex items-center mb-6" role="alert">
                    <i class="fas fa-${icons[type]} text-2xl mr-3"></i>
                    <span>${message}</span>
                </div>
            `;

            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>

</body>
</html>
