<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

// Handle AJAX requests
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if($action == 'add' || $action == 'edit') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $cat_id = (int)$_POST['cat_id'];
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $image = sanitize($_POST['image']);
        
        if($action == 'add') {
            $stmt = $pdo->prepare("INSERT INTO products (cat_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cat_id, $name, $description, $price, $stock, $image]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET cat_id = ?, name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?");
            $stmt->execute([$cat_id, $name, $description, $price, $stock, $image, $id]);
        }
        echo json_encode(['success' => true]);
        exit();
    }
    
    if($action == 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        exit();
    }
}

$products = $pdo->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.cat_id = c.id ORDER BY p.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Products - Admin</title>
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
<body class="bg-gray-50 pb-8">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-6xl mx-auto px-4 py-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">📦 Products</h2>
            <button onclick="openProductModal()" class="bg-blue-600 text-white px-4 py-2 rounded-xl text-sm hover:bg-blue-700">
                <i class="fas fa-plus mr-1"></i> Add
            </button>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">ID</th>
                        <th class="p-3 text-left">Image</th>
                        <th class="p-3 text-left">Name</th>
                        <th class="p-3 text-left">Category</th>
                        <th class="p-3 text-left">Price</th>
                        <th class="p-3 text-left">Stock</th>
                        <th class="p-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody id="productTable">
                    <?php foreach($products as $product): ?>
                    <tr class="border-t">
                        <td class="p-3"><?php echo $product['id']; ?></td>
                        <td class="p-3">
                            <img src="<?php echo !empty($product['image']) ? $product['image'] : 'https://placehold.co/50x50/3b82f6/white?text=Product'; ?>" class="w-10 h-10 object-cover rounded">
                        </td>
                        <td class="p-3 font-medium"><?php echo htmlspecialchars($product['name']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($product['cat_name'] ?? 'Uncategorized'); ?></td>
                        <td class="p-3"><?php echo formatCurrency($product['price']); ?></td>
                        <td class="p-3"><?php echo $product['stock']; ?></td>
                        <td class="p-3">
                            <button onclick="editProduct(<?php echo $product['id']; ?>)" class="text-blue-600 mr-2"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteProduct(<?php echo $product['id']; ?>)" class="text-red-500"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <!-- Product Modal -->
    <div id="productModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 id="productModalTitle" class="text-lg font-bold">Add Product</h3>
                <button onclick="closeProductModal()" class="text-gray-500"><i class="fas fa-times"></i></button>
            </div>
            <form id="productForm" onsubmit="saveProduct(event)" class="space-y-3">
                <input type="hidden" id="productId" name="id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select id="prodCat" name="cat_id" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select Category</option>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Product Name</label>
                    <input type="text" id="prodName" name="name" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea id="prodDesc" name="description" rows="3" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Price (BDT)</label>
                    <input type="number" id="prodPrice" name="price" step="0.01" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock</label>
                    <input type="number" id="prodStock" name="stock" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Image URL</label>
                    <input type="text" id="prodImage" name="image" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none" placeholder="https://example.com/image.jpg">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-xl font-medium hover:bg-blue-700">
                    Save Product
                </button>
            </form>
        </div>
    </div>
    
    <div id="loadingModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center shadow-2xl">
            <div class="flex"><span class="loader-dot"></span><span class="loader-dot"></span><span class="loader-dot"></span></div>
            <span class="text-sm text-gray-500 mt-3">Processing...</span>
        </div>
    </div>
    
    <script>
        function showLoader() { document.getElementById('loadingModal').classList.remove('hidden'); }
        function hideLoader() { document.getElementById('loadingModal').classList.add('hidden'); }
        
        function openProductModal(data = null) {
            document.getElementById('productModal').classList.remove('hidden');
            if(data) {
                document.getElementById('productModalTitle').textContent = 'Edit Product';
                document.getElementById('productId').value = data.id;
                document.getElementById('prodCat').value = data.cat_id;
                document.getElementById('prodName').value = data.name;
                document.getElementById('prodDesc').value = data.description;
                document.getElementById('prodPrice').value = data.price;
                document.getElementById('prodStock').value = data.stock;
                document.getElementById('prodImage').value = data.image || '';
            } else {
                document.getElementById('productModalTitle').textContent = 'Add Product';
                document.getElementById('productForm').reset();
                document.getElementById('productId').value = '';
            }
        }
        
        function closeProductModal() {
            document.getElementById('productModal').classList.add('hidden');
        }
        
        function saveProduct(e) {
            e.preventDefault();
            showLoader();
            const form = e.target;
            const formData = new FormData(form);
            const id = document.getElementById('productId').value;
            const action = id ? 'edit' : 'add';
            formData.append('ajax', '1');
            formData.append('action', action);
            
            fetch('product.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) {
                    closeProductModal();
                    location.reload();
                }
            })
            .catch(() => hideLoader());
        }
        
        function editProduct(id) {
            // Simple: redirect with edit param
            window.location.href = 'product.php?edit=' + id;
        }
        
        function deleteProduct(id) {
            if(!confirm('Delete this product?')) return;
            showLoader();
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'delete');
            formData.append('id', id);
            
            fetch('product.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) location.reload();
            })
            .catch(() => hideLoader());
        }
        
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