<?php
require_once 'common/config.php';
if(!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$message = '';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_profile'])) {
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $address = sanitize($_POST['address']);
        
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
        if($stmt->execute([$name, $phone, $email, $address, $user_id])) {
            $_SESSION['user_name'] = $name;
            $message = '<div class="bg-green-100 text-green-700 p-3 rounded-xl text-sm">Profile updated successfully!</div>';
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        }
    }
    
    if(isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if(password_verify($current, $user['password'])) {
            if($new === $confirm && strlen($new) >= 6) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if($stmt->execute([$hashed, $user_id])) {
                    $message = '<div class="bg-green-100 text-green-700 p-3 rounded-xl text-sm">Password changed successfully!</div>';
                }
            } else {
                $message = '<div class="bg-red-100 text-red-700 p-3 rounded-xl text-sm">Passwords do not match or too short.</div>';
            }
        } else {
            $message = '<div class="bg-red-100 text-red-700 p-3 rounded-xl text-sm">Current password is incorrect.</div>';
        }
    }
    
    if(isset($_POST['logout'])) {
        session_destroy();
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profile - CrazyBD Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        .profile-card { background: white; border-radius: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    </style>
</head>
<body class="bg-gray-50 pb-24">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-lg mx-auto px-4 py-4 space-y-4">
        <h2 class="text-xl font-bold text-gray-800">👤 My Profile</h2>
        
        <?php echo $message; ?>
        
        <!-- Profile Info -->
        <div class="profile-card p-4">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-2xl font-bold">
                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                </div>
                <div>
                    <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($user['name']); ?></h3>
                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
            
            <form method="POST" class="space-y-3">
                <input type="hidden" name="update_profile" value="1">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                    <textarea name="address" rows="2" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"><?php echo htmlspecialchars($user['address']); ?></textarea>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-xl font-medium hover:bg-blue-700 transition">
                    Update Profile
                </button>
            </form>
        </div>
        
        <!-- Change Password -->
        <div class="profile-card p-4">
            <h4 class="font-semibold mb-3">🔐 Change Password</h4>
            <form method="POST" class="space-y-3">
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
                <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-xl font-medium hover:bg-green-700 transition">
                    Change Password
                </button>
            </form>
        </div>
        
        <!-- Logout -->
        <form method="POST">
            <input type="hidden" name="logout" value="1">
            <button type="submit" class="w-full bg-red-500 text-white py-3 rounded-xl font-semibold hover:bg-red-600 transition">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </button>
        </form>
    </main>
    
    <?php include 'common/bottom.php'; ?>
    
    <script>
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