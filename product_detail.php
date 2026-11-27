<?php
require_once 'common/config.php';
if(!isLoggedIn()) redirect('login.php');

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
if($product_id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
}
if(!$product) redirect('index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($product['name']); ?> - CrazyBD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .loader-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #2563eb; margin: 0 4px; animation: dot 1.4s infinite; }
        .loader-dot:nth-child(2) { animation-delay: 0.2s; }
        .loader-dot:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dot { 0%,80%,100%{transform:scale(0)} 40%{transform:scale(1)} }
        .modal-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); }
        .slider-btn { position: absolute; top: 50%; transform: translateY(-50%); background: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.15); cursor: pointer; }
    </style>
</head>
<body class="bg-gray-50 pb-20">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-lg mx-auto px-4 py-4 space-y-6">
        <div class="bg-white rounded-2xl p-4 shadow-sm">
            <!-- Image Slider -->
            <div class="relative">
                <img id="mainImage" src="<?php echo !empty($product['image']) ? $product['image'] : 'https://placehold.co/400x300/2563eb/white?text=Product'; ?>" 
                     class="w-full rounded-xl h-64 object-cover" alt="<?php echo htmlspecialchars($product['name']); ?>">
                <div class="slider-btn left-2" onclick="prevImage()"><i class="fas fa-chevron-left"></i></div>
                <div class="slider-btn right-2" onclick="nextImage()"><i class="fas fa-chevron-right"></i></div>
                <div class="absolute top-2 right-2 bg-green-500 text-white px-2 py-1 rounded-full text-xs">
                    <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                </div>
            </div>
            
            <h2 class="text-xl font-bold mt-3"><?php echo htmlspecialchars($product['name']); ?></h2>
            <div class="flex items-center gap-2 mt-1">
                <span class="text-2xl font-bold text-blue-600"><?php echo formatCurrency($product['price']); ?></span>
            </div>
            <p class="text-gray-600 text-sm mt-2"><?php echo htmlspecialchars($product['description']); ?></p>
            
            <div class="flex items-center gap-4 mt-4">
                <label class="text-sm font-medium">Qty</label>
                <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                       class="w-16 border rounded-lg px-2 py-1 text-center focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <button onclick="addToCart(<?php echo $product['id']; ?>)" class="w-full bg-blue-600 text-white py-3 rounded-xl mt-4 font-semibold hover:bg-blue-700 transition">
                <i class="fas fa-shopping-cart mr-2"></i> Add to Cart
            </button>
        </div>
        
        <!-- Related Products -->
        <h3 class="font-semibold text-lg mt-6">Related Products</h3>
        <div class="grid grid-cols-2 gap-3 mt-2">
            <?php
            $stmt = $pdo->prepare("SELECT * FROM products WHERE cat_id = ? AND id != ? LIMIT 4");
            $stmt->execute([$product['cat_id'], $product['id']]);
            while($related = $stmt->fetch()):
            ?>
            <div class="bg-white p-2 rounded-xl shadow-sm" onclick="window.location.href='product_detail.php?id=<?php echo $related['id']; ?>'">
                <img src="<?php echo !empty($related['image']) ? $related['image'] : 'https://placehold.co/150x150/10b981/white?text=Product'; ?>" 
                     class="w-full rounded-lg h-24 object-cover" alt="<?php echo htmlspecialchars($related['name']); ?>">
                <p class="text-sm font-medium mt-1 truncate"><?php echo htmlspecialchars($related['name']); ?></p>
                <p class="text-blue-600 text-sm font-bold"><?php echo formatCurrency($related['price']); ?></p>
            </div>
            <?php endwhile; ?>
        </div>
    </main>
    
    <?php include 'common/bottom.php'; ?>
    
    <div id="loadingModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center shadow-2xl">
            <div class="flex"><span class="loader-dot"></span><span class="loader-dot"></span><span class="loader-dot"></span></div>
            <span class="text-sm text-gray-500 mt-3">Processing...</span>
        </div>
    </div>
    
    <script>
        let currentImageIndex = 0;
        const images = ['<?php echo !empty($product["image"]) ? $product["image"] : "https://placehold.co/400x300/2563eb/white?text=Product"; ?>'];
        
        function showLoader() { document.getElementById('loadingModal').classList.remove('hidden'); }
        function hideLoader() { document.getElementById('loadingModal').classList.add('hidden'); }
        
        function prevImage() {
            currentImageIndex = (currentImageIndex - 1 + images.length) % images.length;
            document.getElementById('mainImage').src = images[currentImageIndex];
        }
        
        function nextImage() {
            currentImageIndex = (currentImageIndex + 1) % images.length;
            document.getElementById('mainImage').src = images[currentImageIndex];
        }
        
        function addToCart(productId) {
            showLoader();
            const quantity = document.getElementById('quantity').value;
            fetch('cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=add&id=' + productId + '&quantity=' + quantity
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) {
                    document.getElementById('cartBadge').textContent = data.cart_count || 0;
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