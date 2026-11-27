<?php
require_once 'common/config.php';
if(!isLoggedIn()) redirect('login.php');

// Handle AJAX requests
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $user_id = $_SESSION['user_id'];
    
    if($_POST['action'] == 'add') {
        $product_id = (int)$_POST['id'];
        $quantity = (int)$_POST['quantity'];
        
        // Check if product exists in cart
        $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $existing = $stmt->fetch();
        
        if($existing) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $user_id, $product_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $product_id, $quantity]);
        }
        
        // Get cart count
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $count = $stmt->fetch()['total'] ?? 0;
        
        echo json_encode(['success' => true, 'cart_count' => $count]);
        exit();
    }
    
    if($_POST['action'] == 'update') {
        $product_id = (int)$_POST['id'];
        $quantity = (int)$_POST['quantity'];
        
        if($quantity <= 0) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $user_id, $product_id]);
        }
        
        echo json_encode(['success' => true]);
        exit();
    }
    
    if($_POST['action'] == 'delete') {
        $product_id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        echo json_encode(['success' => true]);
        exit();
    }
}

// Get cart items
$cart_items = [];
$total = 0;
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

foreach($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Cart - CrazyBD Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .loader-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #2563eb; margin: 0 4px; animation: dot 1.4s infinite; }
        .loader-dot:nth-child(2) { animation-delay: 0.2s; }
        .loader-dot:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dot { 0%,80%,100%{transform:scale(0)} 40%{transform:scale(1)} }
        .modal-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); }
        .cart-item { transition: 0.3s; }
    </style>
</head>
<body class="bg-gray-50 pb-24">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-lg mx-auto px-4 py-4 space-y-4">
        <h2 class="text-xl font-bold text-gray-800">🛒 Your Cart</h2>
        
        <?php if(empty($cart_items)): ?>
        <div class="text-center py-12">
            <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">Your cart is empty</p>
            <a href="index.php" class="text-blue-600 mt-2 inline-block">Continue Shopping</a>
        </div>
        <?php else: ?>
        
        <div id="cartItems" class="space-y-3">
            <?php foreach($cart_items as $item): ?>
            <div class="cart-item bg-white rounded-xl p-3 flex gap-3 shadow-sm" data-id="<?php echo $item['product_id']; ?>">
                <img src="<?php echo !empty($item['image']) ? $item['image'] : 'https://placehold.co/100x100/3b82f6/white?text=Product'; ?>" 
                     class="w-20 h-20 object-cover rounded-lg" alt="<?php echo htmlspecialchars($item['name']); ?>">
                <div class="flex-1">
                    <h4 class="font-medium text-sm"><?php echo htmlspecialchars($item['name']); ?></h4>
                    <p class="text-blue-600 font-bold text-sm"><?php echo formatCurrency($item['price']); ?></p>
                    <div class="flex items-center gap-2 mt-1">
                        <button onclick="updateCart(<?php echo $item['product_id']; ?>, -1)" class="w-7 h-7 bg-gray-100 rounded-full">-</button>
                        <span class="quantity-display font-medium"><?php echo $item['quantity']; ?></span>
                        <button onclick="updateCart(<?php echo $item['product_id']; ?>, 1)" class="w-7 h-7 bg-gray-100 rounded-full">+</button>
                        <button onclick="deleteCart(<?php echo $item['product_id']; ?>)" class="ml-auto text-red-500"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="bg-white rounded-xl p-4 shadow-sm sticky bottom-20">
            <div class="flex justify-between font-bold text-lg">
                <span>Total:</span>
                <span class="text-blue-600"><?php echo formatCurrency($total); ?></span>
            </div>
            <a href="checkout.php" class="w-full bg-blue-600 text-white py-3 rounded-xl mt-3 block text-center font-semibold hover:bg-blue-700 transition">
                Proceed to Checkout
            </a>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include 'common/bottom.php'; ?>
    
    <div id="loadingModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center shadow-2xl">
            <div class="flex"><span class="loader-dot"></span><span class="loader-dot"></span><span class="loader-dot"></span></div>
            <span class="text-sm text-gray-500 mt-3">Processing...</span>
        </div>
    </div>
    
    <script>
        function showLoader() { document.getElementById('loadingModal').classList.remove('hidden'); }
        function hideLoader() { document.getElementById('loadingModal').classList.add('hidden'); }
        
        function updateCart(productId, change) {
            const item = document.querySelector(`.cart-item[data-id="${productId}"]`);
            if(!item) return;
            const quantitySpan = item.querySelector('.quantity-display');
            let currentQty = parseInt(quantitySpan.textContent);
            let newQty = currentQty + change;
            if(newQty < 0) return;
            
            showLoader();
            fetch('cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=update&id=' + productId + '&quantity=' + newQty
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) {
                    if(newQty === 0) {
                        item.remove();
                    } else {
                        quantitySpan.textContent = newQty;
                    }
                    location.reload();
                }
            })
            .catch(() => hideLoader());
        }
        
        function deleteCart(productId) {
            if(!confirm('Remove this item?')) return;
            showLoader();
            fetch('cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=delete&id=' + productId
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) {
                    location.reload();
                }
            })
            .catch(() => hideLoader());
        }
        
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
        
        document.addEventListener('contextmenu', e => e.preventDefault());
    </script>
</body>
</html>