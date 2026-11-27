<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

// Handle AJAX requests
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if($action == 'add') {
        $name = sanitize($_POST['name']);
        $image = sanitize($_POST['image']);
        $stmt = $pdo->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
        $stmt->execute([$name, $image]);
        echo json_encode(['success' => true, 'message' => 'Category added']);
        exit();
    }
    
    if($action == 'edit') {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $image = sanitize($_POST['image']);
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, image = ? WHERE id = ?");
        $stmt->execute([$name, $image, $id]);
        echo json_encode(['success' => true, 'message' => 'Category updated']);
        exit();
    }
    
    if($action == 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Category deleted']);
        exit();
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Categories - Admin</title>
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
    
    <main class="max-w-4xl mx-auto px-4 py-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">🏷️ Categories</h2>
            <button onclick="openCategoryModal()" class="bg-blue-600 text-white px-4 py-2 rounded-xl text-sm hover:bg-blue-700">
                <i class="fas fa-plus mr-1"></i> Add
            </button>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left p-3 text-sm font-medium text-gray-500">ID</th>
                        <th class="text-left p-3 text-sm font-medium text-gray-500">Name</th>
                        <th class="text-left p-3 text-sm font-medium text-gray-500">Image</th>
                        <th class="text-left p-3 text-sm font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody id="categoryTable">
                    <?php foreach($categories as $cat): ?>
                    <tr class="border-t">
                        <td class="p-3 text-sm"><?php echo $cat['id']; ?></td>
                        <td class="p-3 text-sm"><?php echo htmlspecialchars($cat['name']); ?></td>
                        <td class="p-3 text-sm">
                            <?php if($cat['image']): ?>
                            <img src="<?php echo $cat['image']; ?>" class="w-10 h-10 object-cover rounded">
                            <?php else: ?>
                            <span class="text-gray-400">No image</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-sm">
                            <button onclick="editCategory(<?php echo $cat['id']; ?>)" class="text-blue-600 mr-2"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteCategory(<?php echo $cat['id']; ?>)" class="text-red-500"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <!-- Category Modal -->
    <div id="categoryModal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 id="modalTitle" class="text-lg font-bold">Add Category</h3>
                <button onclick="closeCategoryModal()" class="text-gray-500"><i class="fas fa-times"></i></button>
            </div>
            <form id="categoryForm" onsubmit="saveCategory(event)">
                <input type="hidden" id="categoryId" name="id">
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category Name</label>
                        <input type="text" id="catName" name="name" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Image URL</label>
                        <input type="text" id="catImage" name="image" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none" placeholder="https://example.com/image.jpg">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-xl font-medium hover:bg-blue-700">
                        Save
                    </button>
                </div>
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
        
        function openCategoryModal(data = null) {
            document.getElementById('categoryModal').classList.remove('hidden');
            if(data) {
                document.getElementById('modalTitle').textContent = 'Edit Category';
                document.getElementById('categoryId').value = data.id;
                document.getElementById('catName').value = data.name;
                document.getElementById('catImage').value = data.image || '';
            } else {
                document.getElementById('modalTitle').textContent = 'Add Category';
                document.getElementById('categoryForm').reset();
                document.getElementById('categoryId').value = '';
            }
        }
        
        function closeCategoryModal() {
            document.getElementById('categoryModal').classList.add('hidden');
        }
        
        function saveCategory(e) {
            e.preventDefault();
            showLoader();
            const form = e.target;
            const formData = new FormData(form);
            const id = document.getElementById('categoryId').value;
            const action = id ? 'edit' : 'add';
            formData.append('ajax', '1');
            formData.append('action', action);
            
            fetch('category.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                hideLoader();
                if(data.success) {
                    closeCategoryModal();
                    location.reload();
                }
            })
            .catch(() => hideLoader());
        }
        
        function editCategory(id) {
            // Fetch category data
            const row = document.querySelector(`tr td:first-child:contains(${id})`).closest('tr');
            // Simple approach: reload with edit
            window.location.href = 'category.php?edit=' + id;
        }
        
        function deleteCategory(id) {
            if(!confirm('Delete this category?')) return;
            showLoader();
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'delete');
            formData.append('id', id);
            
            fetch('category.php', {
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