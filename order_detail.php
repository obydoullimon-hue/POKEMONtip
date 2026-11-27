<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$order_id) redirect('order.php');

// Get order info
$stmt = $pdo->prepare("SELECT o.*, u.name, u.email, u.phone, u.address FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if(!$order) redirect('order.php');

// Get order items
$stmt = $pdo->prepare("SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Order #<?php echo $order_id; ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .status-badge { padding: 2px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-processing { background: #dbeafe; color: #2563eb; }
        .status-shipped { background: #ede9fe; color: #7c3aed; }
        .status-delivered { background: #d1fae5; color: #059669; }
        .status-cancelled { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body class="bg-gray-50 pb-8">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-4xl mx-auto px-4 py-4">
        <div class="flex items-center gap-3 mb-4">
            <a href="order.php" class="text-blue-600"><i class="fas fa-arrow-left"></i></a>
            <h2 class="text-xl font-bold text-gray-800">Order #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h2>
            <span class="status-badge <?php echo 'status-'.$order['status']; ?> ml-auto"><?php echo ucfirst($order['status']); ?></span>
        </div>
        
        <div class="grid gap-4 md:grid-cols-2">
            <!-- Customer Info -->
            <div class="bg-white rounded-xl p-4 shadow-sm">
                <h3 class="font-semibold text-gray-700 mb-3">👤 Customer Details</h3>
                <p><span class="text-gray-500">Name:</span> <?php echo htmlspecialchars($order['name']); ?></p>
                <p><span class="text-gray-500">Email:</span> <?php echo htmlspecialchars($order['email']); ?></p>
                <p><span class="text-gray-500">Phone:</span> <?php echo htmlspecialchars($order['phone']); ?></p>
                <p><span class="text-gray-500">Address:</span> <?php echo htmlspecialchars($order['address']); ?></p>
                <p class="text-sm text-gray-500 mt-2">Ordered: <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
            </div>
            
            <!-- Order Summary -->
            <div class="bg-white rounded-xl p-4 shadow-sm">
                <h3 class="font-semibold text-gray-700 mb-3">📦 Order Items</h3>
                <?php foreach($items as $item): ?>
                <div class="flex items-center gap-3 py-2 border-b last:border-0">
                    <img src="<?php echo !empty($item['image']) ? $item['image'] : 'https://placehold.co/60x60/3b82f6/white?text=Product'; ?>" class="w-12 h-12 object-cover rounded-lg">
                    <div class="flex-1">
                        <p class="font-medium text-sm"><?php echo htmlspecialchars($item['name']); ?></p>
                        <p class="text-xs text-gray-500">Qty: <?php echo $item['quantity']; ?></p>
                    </div>
                    <span class="font-bold"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                </div>
                <?php endforeach; ?>
                <div class="flex justify-between font-bold mt-3 pt-3 border-t">
                    <span>Total</span>
                    <span class="text-blue-600"><?php echo formatCurrency($order['total_amount']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Status Update -->
        <div class="bg-white rounded-xl p-4 shadow-sm mt-4">
            <h3 class="font-semibold text-gray-700 mb-3">🔄 Update Status</h3>
            <div class="flex gap-2 flex-wrap">
                <?php
                $statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
                foreach($statuses as $status):
                ?>
                <button onclick="updateStatus(<?php echo $order['id']; ?>, '<?php echo $status; ?>')" 
                        class="px-4 py-2 rounded-full text-sm font-medium <?php echo $order['status'] == $status ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                    <?php echo ucfirst($status); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
    
    <div id="loadingModal" class="fixed inset-0 z-50 hidden items-center justify-center" style="background: rgba(0,0,0,0.5); backdrop-filter: blur(2px);">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center shadow-2xl">
            <div class="flex">
                <span class="loader-dot"></span><span class="loader-dot"></span><span class="loader-dot"></span>
            </div>
            <span class="text-sm text-gray-500 mt-3">Updating...</span>
        </div>
    </div>
    
    <script>
        function showLoader() { document.getElementById('loadingModal').classList.remove('hidden'); }
        function hideLoader() { document.getElementById('loadingModal').classList.add('hidden'); }
        
        function updateStatus(orderId, status) {
            showLoader();
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('order_id', orderId);
            formData.append('status', status);
            
            fetch('order.php', {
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