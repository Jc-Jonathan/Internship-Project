<?php
// admin_login.php - Admin Login Page (Separate from Client)
session_start();
require_once 'config.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userid = $_POST['userid'];
    $password = $_POST['password'];

    // Admin login - must have admin role
    $stmt = $conn->prepare("SELECT * FROM staff WHERE user_id = ? AND password = ? AND status = 'Enable' AND role = 'admin'");
    if ($stmt === false) {
        error_log('DB prepare error (admin): ' . $conn->error);
        $error_message = "System error. Please try again.";
    } else {
        $stmt->bind_param("ss", $userid, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows == 1) {
            $user = $result->fetch_assoc();

            $_SESSION['loggedin'] = true;
            $_SESSION['role'] = 'admin';
            $_SESSION['userid'] = $user['id'];
            $_SESSION['user_id_string'] = $userid;
            $_SESSION['name'] = $user['name'];
            $_SESSION['client_name'] = $user['client_name'];

            header("location: admin_dashboard.php");
            exit;
        } else {
            $error_message = "Invalid admin credentials or access denied.";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - DS Diamonds</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .brand-font {
            font-family: 'Sora', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>

<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="flex items-center justify-center mb-4">
                <i class="fas fa-crown text-5xl gradient-text"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 brand-font mb-2">Administrator Login</h1>
            <p class="text-gray-600">DS Diamonds Admin Panel</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <?php if (!empty($error_message)): ?>
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="admin_login.php">
                <!-- Username -->
                <div class="mb-6">
                    <label for="userid" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-gray-400"></i>Admin Username
                    </label>
                    <input type="text" id="userid" name="userid" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                        placeholder="Enter admin username">
                </div>

                <!-- Password -->
                <div class="mb-6">
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-gray-400"></i>Password
                    </label>
                    <input type="password" id="password" name="password" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                        placeholder="Enter password">
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full gradient-bg text-white py-3 rounded-lg font-semibold hover:shadow-lg transition transform hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login as Administrator
                </button>
            </form>
        </div>

        <!-- Footer Links -->
        <div class="text-center mt-6 space-y-2">
            <a href="index.php" class="text-sm text-gray-600 hover:text-purple-600 transition">
                <i class="fas fa-user mr-1"></i>Client Login Instead
            </a>
            <span class="text-gray-400 mx-2">•</span>
            <a href="landing.php" class="text-sm text-gray-600 hover:text-purple-600 transition">
                <i class="fas fa-home mr-1"></i>Back to Home
            </a>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 text-center text-xs text-gray-500">
            <i class="fas fa-shield-alt mr-1"></i>
            Admin access only. All login attempts are monitored.
        </div>
    </div>
</body>

</html>