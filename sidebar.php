<?php
// sidebar.php - Mobile sliding menu
?>
<div id="sidebar" class="fixed top-0 left-0 w-72 h-full bg-white z-50 shadow-xl transform -translate-x-full transition-transform duration-300 ease-in-out">
    <div class="p-5 border-b flex justify-between items-center">
        <span class="text-xl font-bold text-blue-600">CrazyBD</span>
        <i class="fas fa-times text-gray-500 text-xl" id="closeSidebar"></i>
    </div>
    <nav class="p-4 space-y-4">
        <a href="index.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-home w-6"></i> Home</a>
        <a href="product.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-th-large w-6"></i> Products</a>
        <a href="cart.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-shopping-cart w-6"></i> Cart</a>
        <a href="order.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-list-ul w-6"></i> Orders</a>
        <a href="profile.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-user w-6"></i> Profile</a>
        <a href="login.php?logout=1" class="flex items-center gap-3 text-red-500 text-lg"><i class="fas fa-sign-out-alt w-6"></i> Logout</a>
        <?php if(isAdmin()): ?>
        <hr>
        <a href="admin/index.php" class="flex items-center gap-3 text-gray-700 text-lg hover:text-blue-600"><i class="fas fa-cog w-6"></i> Admin Panel</a>
        <?php endif; ?>
    </nav>
</div>
<div id="sidebarOverlay" class="fixed inset-0 bg-black/30 z-40 hidden"></div>