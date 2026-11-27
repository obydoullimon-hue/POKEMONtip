<?php
// bottom.php - Bottom navigation
?>
<nav class="bottom-nav fixed bottom-0 left-0 right-0 flex justify-around items-center py-2 px-4 max-w-lg mx-auto z-40 bg-white shadow-lg">
    <a href="index.php" class="nav-icon flex flex-col items-center text-xs <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
        <i class="fas fa-home text-xl"></i><span>Home</span>
    </a>
    <a href="product.php" class="nav-icon flex flex-col items-center text-xs <?php echo basename($_SERVER['PHP_SELF']) == 'product.php' ? 'active' : ''; ?>">
        <i class="fas fa-th-large text-xl"></i><span>Products</span>
    </a>
    <a href="cart.php" class="nav-icon flex flex-col items-center text-xs <?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'active' : ''; ?>">
        <i class="fas fa-shopping-cart text-xl"></i><span>Cart</span>
    </a>
    <a href="profile.php" class="nav-icon flex flex-col items-center text-xs <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
        <i class="fas fa-user text-xl"></i><span>Profile</span>
    </a>
</nav>
<style>
.nav-icon { color: #9ca3af; transition: 0.2s; }
.nav-icon.active { color: #2563eb; }
</style>