<?php
// home.php
include 'header.php';
include 'sidebar.php';
?>

<div class="bg-white p-8 rounded-lg shadow-md">
    <h3 class="text-2xl font-semibold text-gray-700">Welcome <?php echo htmlspecialchars($_SESSION['name']); ?></h3>
    <p class="text-gray-500 mt-2">This is the central hub for managing your diamond inventory and <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'customer') ? 'customer information.' : 'client information.'; ?>
    </p>
    <div class="flex justify-center mt-10">
        <!-- You can place a logo or an illustrative image here -->
        <i class="far fa-gem text-9xl text-gray-300"></i>
    </div>
</div>

<?php
include 'footer.php';
?>