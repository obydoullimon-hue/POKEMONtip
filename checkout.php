<?php
require_once 'common/config.php';
if(!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get cart items
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if(empty($cart_items)) redirect('cart.php');

$total = 0;
foreach($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Handle order placement
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $address = sanitize($_POST['address']);
    $phone = sanitize($_POST['phone']);
    $name = sanitize($_POST['name']);
    
    try {
        $pdo->beginTransaction();
        
        // Create order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, shipping_address) VALUES (?, ?, 'pending', ?)");
        $stmt->execute([$user_id, $total, $address]);
        $order_id = $pdo->lastInsertId();
        
        // Add order items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach($cart_items as $item) {
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        $_SESSION['order_placed'] = true;
        redirect('order.php');
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Failed to place order. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Checkout - CrazyBD Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .loader-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #2563eb; margin: 0 4px; animation: dot 1.4s infinite; }
        .loader-dot:nth-child(2) { animation-delay: 0.2s; }
        .loader-dot:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dot { 0%,80%,100%{transform:scale(0)} 40%{transform:scale(1)} }
        .modal-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); }
    </style>
</head>
<body class="bg-gray-50 pb-20">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-lg mx-auto px-4 py-4 space-y-4">
        <h2 class="text-xl font-bold text-gray-800">📦 Checkout</h2>
        
        <?php if(isset($error)): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded-xl text-sm"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="bg-white rounded-xl p-4 shadow-sm">
            <h3 class="font-semibold mb-3">Order Summary</h3>
            <?php foreach($cart_items as $item): ?>
            <div class="flex justify-between text-sm py-2 border-b">
                <span><?php echo htmlspecialchars($item['name']); ?> × <?php echo $item['quantity']; ?></span>
                <span><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
            </div>
            <?php endforeach; ?>
            <div class="flex justify-between font-bold mt-3 text-lg">
                <span>Total</span>
                <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
            </div>
        </div>
        
        <form method="POST" class="bg-white rounded-xl p-4 shadow-sm space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Address</label>
                <textarea name="address" rows="3" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
            </div>
            
            <div class="border-t pt-4">
                <div class="flex items-center gap-2 mb-3">
                    <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                    <span class="font-medium">Cash on Delivery (COD)</span>
                </div>
                <button type="submit" class="w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition">
                    <i class="fas fa-check mr-2"></i> Place Order
                </button>
            </div>
        </form>
    </main>
    
    <?php include 'common/bottom.php'; ?>
    
    <div id="loadingModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center shadow-2xl">
            <div class="flex"><span class="loader-dot"></span><span class="loader-dot"></span><span class="loader-dot"></span></div>
            <span class="text-sm text-gray-500 mt-3">Processing...</span>
        </div>
    </div>
    
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.remove('hidden');
        });
        document.getElementById('closeSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.add('hidden');
        });
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.add('hidden');
        });
    </script>
</body>
</html>