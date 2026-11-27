<?php
require_once '../common/config.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        redirect('index.php');
    } else {
        $error = "Invalid credentials";
    }
}

if(isAdmin()) redirect('index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Login - CrazyBD Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
        body { background: #f0f2f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
    </style>
</head>
<body>
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl p-6">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-blue-600">Crazy<span class="text-orange-500">BD</span></h1>
            <p class="text-gray-500 text-sm">Admin Panel</p>
        </div>
        
        <?php if(isset($error)): ?>
        <div class="bg-red-100 text-red-700 p-2 rounded-lg text-sm mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                <input type="text" name="username" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-xl font-semibold hover:bg-blue-700 transition">
                Login
            </button>
        </form>
        <p class="text-center text-sm text-gray-500 mt-4">Default: admin / admin123</p>
    </div>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
    </script>
</body>
</html>