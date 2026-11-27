<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

$message = '';
$admin_id = $_SESSION['admin_id'];

// Get admin info
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if(password_verify($current, $admin['password'])) {
            if($new === $confirm && strlen($new) >= 6) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
                if($stmt->execute([$hashed, $admin_id])) {
                    $message = '<div class="bg-green-100 text-green-700 p-3 rounded-xl text-sm">Password changed successfully!</div>';
                }
            } else {
                $message = '<div class="bg-red-100 text-red-700 p-3 rounded-xl text-sm">Passwords do not match or too short.</div>';
            }
        } else {
            $message = '<div class="bg-red-100 text-red-700 p-3 rounded-xl text-sm">Current password is incorrect.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Settings - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
    </style>
</head>
<body class="bg-gray-50 pb-8">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-4xl mx-auto px-4 py-4">
        <h2 class="text-xl font-bold text-gray-800 mb-4">⚙️ Settings</h2>
        
        <?php echo $message; ?>
        
        <div class="bg-white rounded-xl p-6 shadow-sm">
            <h3 class="font-semibold text-lg mb-4">Change Admin Password</h3>
            <form method="POST" class="space-y-4 max-w-md">
                <input type="hidden" name="change_password" value="1">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                    <input type="password" name="current_password" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                    <input type="password" name="new_password" required minlength="6" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-xl hover:bg-blue-700 transition">
                    Update Password
                </button>
            </form>
        </div>
        
        <div class="bg-white rounded-xl p-6 shadow-sm mt-4">
            <h3 class="font-semibold text-lg mb-4">Store Information</h3>
            <p><span class="text-gray-500">Store Name:</span> CrazyBD Shop</p>
            <p><span class="text-gray-500">Admin Username:</span> <?php echo htmlspecialchars($admin['username']); ?></p>
            <p><span class="text-gray-500">Version:</span> 1.0.0</p>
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