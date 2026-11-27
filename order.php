<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

// Handle status update via AJAX
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    echo json_encode(['success' => true]);
    exit();
}

$orders = $pdo->query("SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Orders - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .status-badge { padding: 2px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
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
    
    <main class="max-w-6xl mx-auto px-4 py-4">
        <h2 class="text-xl font-bold text-gray-800 mb-4">📋 Orders</h2>
        
        <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">Order ID</th>
                        <th class="p-3 text-left">Customer</th>
                        <th class="p-3 text-left">Amount</th>
                        <th class="p-3 text-left">Status</th>
                        <th class="p-3 text-left">Date</th>
                        <th class="p-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $order): ?>
                    <tr class="border-t">
                        <td class="p-3 font-medium">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td class="p-3">
                            <div class="font-medium"><?php echo htmlspecialchars($order['name']); ?></div>
                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($order['email']); ?></div>
                        </td>
                        <td class="p-3 font-bold"><?php echo formatCurrency($order['total_amount']); ?></td>
                        <td class="p-3">
                            <select onchange="updateStatus(<?php echo $order['id']; ?>, this.value)" class="status-badge <?php echo 'status-'.$order['status']; ?> border-0 px-3 py-1 rounded-full text-xs font-semibold cursor-pointer">
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </td>
                        <td class="p-3 text-gray-500"><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                        <td class="p-3">
                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:underline text-sm">View Details</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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
                if(data.success) {
                    location.reload();
                }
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