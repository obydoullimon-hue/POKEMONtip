<?php
require_once '../common/config.php';
if(!isAdmin()) redirect('login.php');

// Handle delete user
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    redirect('user.php');
}

$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Users - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { user-select: none; -webkit-user-select: none; }
    </style>
</head>
<body class="bg-gray-50 pb-8">
    <?php include 'common/header.php'; ?>
    <?php include 'common/sidebar.php'; ?>
    
    <main class="max-w-6xl mx-auto px-4 py-4">
        <h2 class="text-xl font-bold text-gray-800 mb-4">👥 Users</h2>
        
        <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">ID</th>
                        <th class="p-3 text-left">Name</th>
                        <th class="p-3 text-left">Email</th>
                        <th class="p-3 text-left">Phone</th>
                        <th class="p-3 text-left">Joined</th>
                        <th class="p-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr class="border-t">
                        <td class="p-3"><?php echo $user['id']; ?></td>
                        <td class="p-3 font-medium"><?php echo htmlspecialchars($user['name']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($user['phone']); ?></td>
                        <td class="p-3 text-gray-500"><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                        <td class="p-3">
                            <a href="user.php?delete=<?php echo $user['id']; ?>" onclick="return confirm('Delete this user?')" class="text-red-500"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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