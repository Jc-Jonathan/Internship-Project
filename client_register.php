<?php
// client_register.php - Client Registration Form
require_once 'config.php';

$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize input
    $client_name = trim($_POST['client_name']);
    $name = trim($_POST['name']);
    $user_id = trim($_POST['user_id']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validation
    if (empty($client_name) || empty($name) || empty($user_id) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT id FROM staff WHERE user_id = ?");
        $check_stmt->bind_param("s", $user_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {
            $error_message = "Username already exists. Please choose a different username.";
        } else {
            // Insert new client with Pending status
            $stmt = $conn->prepare("INSERT INTO staff (client_name, name, user_id, password, status, role) VALUES (?, ?, ?, ?, 'Pending', 'client')");
            $stmt->bind_param("ssss", $client_name, $name, $user_id, $password);

            if ($stmt->execute()) {
                $success_message = "Registration successful! Your request has been submitted for approval. You will be notified once your account is activated.";
                // Clear form
                $client_name = $name = $user_id = $password = $confirm_password = '';
            } else {
                $error_message = "Registration failed. Please try again. Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Registration - DS Diamonds</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }

        .brand-font {
            font-family: 'Sora', sans-serif;
        }

        .serif-font {
            font-family: 'Cormorant Garamond', serif;
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        .input-field {
            transition: all 0.3s ease;
        }

        .input-field:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .progress-step {
            position: relative;
        }

        .progress-step::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 100%;
            width: 100%;
            height: 2px;
            background: #e5e7eb;
            transform: translateY(-50%);
            z-index: -1;
        }

        .progress-step:last-child::after {
            display: none;
        }

        .progress-step.active .step-circle {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
    </style>
</head>

<body class="min-h-screen p-4 md:p-8 relative">

    <!-- Animated Background Elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute top-20 left-10 w-72 h-72 bg-white/5 rounded-full blur-3xl floating"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-purple-300/10 rounded-full blur-3xl floating"
            style="animation-delay: -3s;"></div>
        <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-pink-300/10 rounded-full blur-3xl floating"
            style="animation-delay: -1.5s;"></div>
    </div>

    <div class="max-w-2xl w-full mx-auto relative z-10 py-4">

        <!-- Header -->
        <div class="text-center mb-6 text-white">
            <a href="landing.php"
                class="inline-flex items-center justify-center space-x-3 mb-3 hover:opacity-80 transition">
                <div
                    class="w-12 h-12 bg-white/10 backdrop-blur-xl rounded-xl flex items-center justify-center border border-white/20">
                    <i class="fas fa-gem text-2xl text-white"></i>
                </div>
                <h1 class="text-3xl font-bold brand-font">DS Diamonds</h1>
            </a>
            <p class="text-white/80">Partner Registration</p>
        </div>

        <!-- Registration Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 md:p-10 relative z-20">

            <?php if (!empty($success_message)): ?>
                <div class="mb-6 rounded-xl bg-green-50 border-2 border-green-200 px-4 py-4 text-green-800" role="alert">
                    <div class="flex items-start">
                        <i class="fas fa-check-circle text-2xl mr-3 text-green-500 mt-1"></i>
                        <div>
                            <h4 class="font-bold mb-1">Success!</h4>
                            <p><?php echo htmlspecialchars($success_message); ?></p>
                            <div class="mt-4 flex gap-3">
                                <a href="landing.php"
                                    class="inline-flex items-center text-green-700 hover:text-green-900 font-semibold">
                                    <i class="fas fa-home mr-2"></i>Back to Home
                                </a>
                                <a href="index.php"
                                    class="inline-flex items-center text-green-700 hover:text-green-900 font-semibold">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Go to Login
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="mb-6 rounded-xl bg-red-50 border-2 border-red-200 px-4 py-3 text-red-800 flex items-center"
                    role="alert">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($success_message)): ?>

                <div class="mb-6">
                    <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2 brand-font">Become a Partner</h2>
                    <p class="text-gray-600 text-sm md:text-base">Fill out the form below to request access to our premium
                        diamond reseller portal.</p>
                </div>

                <!-- Progress Steps -->
                <div class="flex items-center justify-center gap-4 mb-6">
                    <div class="progress-step active flex items-center">
                        <div
                            class="step-circle w-8 h-8 md:w-10 md:h-10 rounded-full bg-gradient-to-br from-purple-600 to-pink-600 flex items-center justify-center font-bold text-white z-10 text-sm">
                            1</div>
                        <span class="ml-2 text-xs md:text-sm font-semibold text-gray-700">Company</span>
                    </div>
                    <div class="w-8 md:w-12 h-0.5 bg-gray-300"></div>
                    <div class="progress-step active flex items-center">
                        <div
                            class="step-circle w-8 h-8 md:w-10 md:h-10 rounded-full bg-gradient-to-br from-purple-600 to-pink-600 flex items-center justify-center font-bold text-white z-10 text-sm">
                            2</div>
                        <span class="ml-2 text-xs md:text-sm font-semibold text-gray-700">Account</span>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate
                    class="relative z-10">

                    <!-- Company Information -->
                    <div class="mb-6">
                        <h3 class="text-base md:text-lg font-bold text-gray-800 mb-3 flex items-center">
                            <div
                                class="w-8 h-8 rounded-lg bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center mr-2">
                                <i class="fas fa-building text-white text-sm"></i>
                            </div>
                            Company Information
                        </h3>

                        <div class="space-y-3">
                            <div>
                                <label for="client_name" class="block text-xs md:text-sm font-semibold text-gray-700 mb-1">
                                    Company Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="client_name" name="client_name" required
                                    value="<?php echo isset($client_name) ? htmlspecialchars($client_name) : ''; ?>"
                                    class="input-field w-full rounded-lg border-2 border-gray-200 p-3 text-gray-800 placeholder-gray-400 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 relative z-20 bg-white"
                                    placeholder="e.g., Diamond Jewelers LLC" style="pointer-events: auto;">
                            </div>

                            <div>
                                <label for="name" class="block text-xs md:text-sm font-semibold text-gray-700 mb-1">
                                    Contact Person Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="name" name="name" required
                                    value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"
                                    class="input-field w-full rounded-lg border-2 border-gray-200 p-3 text-gray-800 placeholder-gray-400 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 relative z-20 bg-white"
                                    placeholder="e.g., John Smith" style="pointer-events: auto;">
                            </div>
                        </div>
                    </div>

                    <!-- Account Setup -->
                    <div class="mb-6">
                        <h3 class="text-base md:text-lg font-bold text-gray-800 mb-3 flex items-center">
                            <div
                                class="w-8 h-8 rounded-lg bg-gradient-to-br from-pink-500 to-pink-600 flex items-center justify-center mr-2">
                                <i class="fas fa-user-lock text-white text-sm"></i>
                            </div>
                            Account Setup
                        </h3>

                        <div class="space-y-3">
                            <div>
                                <label for="user_id" class="block text-xs md:text-sm font-semibold text-gray-700 mb-1">
                                    Username <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="user_id" name="user_id" required autocomplete="username"
                                    value="<?php echo isset($user_id) ? htmlspecialchars($user_id) : ''; ?>"
                                    class="input-field w-full rounded-lg border-2 border-gray-200 p-3 text-gray-800 placeholder-gray-400 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 relative z-20 bg-white"
                                    placeholder="Choose a unique username" style="pointer-events: auto;">
                            </div>

                            <div>
                                <label for="password" class="block text-xs md:text-sm font-semibold text-gray-700 mb-1">
                                    Password <span class="text-red-500">*</span>
                                </label>
                                <input type="password" id="password" name="password" required autocomplete="new-password"
                                    class="input-field w-full rounded-lg border-2 border-gray-200 p-3 text-gray-800 placeholder-gray-400 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 relative z-20 bg-white"
                                    placeholder="Minimum 6 characters" style="pointer-events: auto;">
                            </div>

                            <div>
                                <label for="confirm_password"
                                    class="block text-xs md:text-sm font-semibold text-gray-700 mb-1">
                                    Confirm Password <span class="text-red-500">*</span>
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password" required
                                    autocomplete="new-password"
                                    class="input-field w-full rounded-lg border-2 border-gray-200 p-3 text-gray-800 placeholder-gray-400 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 relative z-20 bg-white"
                                    placeholder="Re-enter your password" style="pointer-events: auto;">
                            </div>
                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="mb-5 p-3 md:p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-2 mt-0.5 text-sm"></i>
                            <div class="text-xs md:text-sm text-blue-800">
                                <p class="font-semibold mb-1">What happens next?</p>
                                <ul class="space-y-0.5 text-blue-700">
                                    <li>• Application review by our team</li>
                                    <li>• Business verification</li>
                                    <li>• Email notification once approved</li>
                                    <li>• Login access to browse diamonds</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-3 md:py-4 rounded-xl bg-gradient-to-r from-purple-600 via-purple-700 to-pink-600 hover:from-purple-700 hover:via-purple-800 hover:to-pink-700 transition-all duration-300 text-white font-bold text-base md:text-lg shadow-lg hover:shadow-xl">
                        <i class="fas fa-paper-plane mr-2"></i>Submit Registration Request
                    </button>

                </form>

            <?php endif; ?>

            <!-- Footer Links -->
            <div class="mt-6 pt-5 border-t border-gray-200 text-center text-xs md:text-sm text-gray-600">
                <p class="mb-2">Already have an account?
                    <a href="index.php" class="text-purple-600 hover:text-purple-800 font-semibold">
                        Sign in here
                    </a>
                </p>
                <a href="landing.php"
                    class="text-gray-500 hover:text-gray-700 inline-flex items-center text-xs md:text-sm">
                    <i class="fas fa-arrow-left mr-1 text-xs"></i>
                    Back to Home
                </a>
            </div>
        </div>

    </div>

</body>

</html>