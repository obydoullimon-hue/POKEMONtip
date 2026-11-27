<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

// Get stats
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'delivered'")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();
$cancelled_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn();
$shipped_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'shipped'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Dashboard - CrazyBD Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .stat-card { background: white; border-radius: 16px; padding: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); transition: 0.2s; }
        .stat-card:active { transform: scale(0.98); }
    </style>
</head>
<body class="bg-gray-50 pb-8">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-7xl mx-auto px-4 py-4">
        <h2 class="text-xl font-bold text-gray-800 mb-4">📊 Dashboard</h2>
        
        <!-- Quick Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Users</span>
                    <i class="fas fa-users text-blue-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $total_users; ?></p>
                <a href="user.php" class="text-xs text-blue-600 mt-2 inline-block">Manage</a>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Orders</span>
                    <i class="fas fa-shopping-bag text-green-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $total_orders; ?></p>
                <a href="order.php" class="text-xs text-blue-600 mt-2 inline-block">View All</a>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Revenue</span>
                    <i class="fas fa-taka-sign text-yellow-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo formatCurrency($total_revenue ?? 0); ?></p>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Products</span>
                    <i class="fas fa-box text-purple-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $total_products; ?></p>
                <a href="product.php" class="text-xs text-blue-600 mt-2 inline-block">Manage</a>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Pending</span>
                    <i class="fas fa-clock text-orange-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $pending_orders; ?></p>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Shipped</span>
                    <i class="fas fa-truck text-indigo-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $shipped_orders; ?></p>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 text-sm">Cancelled</span>
                    <i class="fas fa-times-circle text-red-500 text-xl"></i>
                </div>
                <p class="text-2xl font-bold mt-1"><?php echo $cancelled_orders; ?></p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 grid grid-cols-2 gap-3">
            <a href="product.php" class="bg-blue-600 text-white p-4 rounded-xl text-center hover:bg-blue-700 transition">
                <i class="fas fa-plus-circle text-2xl block mb-1"></i>
                <span class="text-sm font-medium">Add Product</span>
            </a>
            <a href="user.php" class="bg-green-600 text-white p-4 rounded-xl text-center hover:bg-green-700 transition">
                <i class="fas fa-users text-2xl block mb-1"></i>
                <span class="text-sm font-medium">Manage Users</span>
            </a>
        </div>
    </main>
    
    <script>
        // Sidebar toggle
        document.getElementById('adminMenuToggle').addEventListener('click', function() {
            document.getElementById('adminSidebar').classList.remove('-translate-x-full');
            document.getElementById('adminSidebarOverlay').classList.remove('hidden');
        });
        document.getElementById('closeAdminSidebar').addEventListener('click', function() {
            document.getElementById('adminSidebar').classList.add('-translate-x-full');
            document.getElementById('adminSidebarOverlay').classList.add('hidden');
        });
        document.getElementById('adminSidebarOverlay').addEventListener('click', function() {
            document.getElementById('adminSidebar').classList.add('-translate-x-full');
            document.getElementById('adminSidebarOverlay').classList.add('hidden');
        });
        
        document.addEventListener('contextmenu', e => e.preventDefault());
    </script>
</body>
</html>