<?php
// header.php - Top navigation
?>
<header class="bg-white px-4 py-3 flex items-center justify-between shadow-sm sticky top-0 z-30">
    <div class="flex items-center gap-2">
        <i class="fas fa-bars text-xl text-gray-700" id="menuToggle"></i>
        <a href="index.php" class="font-bold text-xl text-blue-600">Crazy<span class="text-orange-500">BD</span></a>
    </div>
    <div class="flex items-center gap-3 text-gray-600">
        <i class="fas fa-search text-lg"></i>
        <a href="cart.php" class="relative">
            <i class="fas fa-shopping-cart text-lg"></i>
            <span id="cartBadge" class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] w-4 h-4 rounded-full flex items-center justify-center">0</span>
        </a>
    </div>
</header>