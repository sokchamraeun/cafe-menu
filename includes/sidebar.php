<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="flex min-h-screen">
    <!-- Sidebar Navigation -->
    <aside class="w-[280px] bg-white p-6 flex flex-col shadow-lg">
        <!-- Logo -->
        <div class="flex items-center gap-3 mb-10">
            <i class="fas fa-utensils text-4xl text-[#b48c5c]"></i>
            <span class="text-2xl font-bold text-[#3e2c1b]">CafeDash</span>
        </div>
        
        <!-- User Info -->
        <div class="mb-6 p-4 bg-[#f5efe8] rounded-xl">
            <p class="text-sm text-[#6b5a48]">Welcome,</p>
            <p class="font-bold text-[#3e2c1b]"><?php echo getCurrentUserName(); ?></p>
            <p class="text-xs text-[#b48c5c]"><?php echo $_SESSION['user_role'] ?? 'Staff'; ?></p>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="flex flex-col gap-1 flex-1">
            <a href="dashboard.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large w-6"></i>
                <span>Dashboard</span>
            </a>
            <a href="bills.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'bills.php' ? 'active' : ''; ?>">
                <i class="fas fa-receipt w-6"></i>
                <span>Bills</span>
            </a>
            <a href="home.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'home.php' ? 'active' : ''; ?>">
                <i class="fas fa-home w-6"></i>
                <span>Home</span>
            </a>
            <a href="inventory.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'inventory.php' ? 'active' : ''; ?>">
                <i class="fas fa-box w-6"></i>
                <span>Inventory</span>
            </a>
            <a href="menu.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'menu.php' ? 'active' : ''; ?>">
                <i class="fas fa-utensils w-6"></i>
                <span>Menu</span>
            </a>
            <a href="report.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'report.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar w-6"></i>
                <span>Report</span>
            </a>
            <a href="settings.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog w-6"></i>
                <span>Settings</span>
            </a>
            <a href="user.php" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-[#6b5a48] hover:bg-[#f5efe8] hover:text-[#3e2c1b] transition-all <?php echo $current_page == 'user.php' ? 'active' : ''; ?>">
                <i class="fas fa-user w-6"></i>
                <span>Profile</span>
            </a>
        </nav>

        <!-- Quick Access to Customer Menu -->
        <div class="mb-4">
            <a href="menu.php" target="_blank" class="flex items-center gap-3 bg-[#b48c5c] text-white px-4 py-3 rounded-xl hover:bg-[#9e7a50] transition-all">
                <i class="fas fa-utensils"></i>
                <span class="font-semibold">Customer Menu</span>
                <i class="fas fa-external-link-alt ml-auto"></i>
            </a>
        </div>

        <!-- Logout Button -->
        <div class="mt-auto">
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-500 hover:bg-red-50 transition-all">
                <i class="fas fa-sign-out-alt w-6"></i>
                <span>Logout</span>
            </a>
        </div>

        <!-- Newsletter Section -->
        <div class="mt-6 p-5 bg-gradient-to-br from-[#3e2c1b] to-[#5f4a33] rounded-2xl text-white">
            <h3 class="text-lg font-bold mb-2">Newsletter</h3>
            <p class="text-sm opacity-90 mb-4 leading-relaxed">
                Join our mailing list to stay in the loop with our newest food releases, drops, tips and tricks and many more.
            </p>
            <button class="w-full bg-[#b48c5c] hover:bg-[#9e7a50] text-white font-semibold py-3 px-4 rounded-full transition-all transform hover:scale-105" onclick="showNotification('Thanks for subscribing to our newsletter!')">
                Join Now
            </button>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="flex-1 p-8 overflow-y-auto">