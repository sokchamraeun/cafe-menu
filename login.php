<?php
require_once 'config/database.php';

$db = (new Database())->getConnection();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password';
    } else {
        $query = "SELECT * FROM users WHERE (username = :username OR email = :username) AND is_active = 1";
        $stmt = $db->prepare($query);
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            
            // Update last login
            $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
            $stmt2 = $db->prepare($update);
            $stmt2->execute(['id' => $user['id']]);
            
            logActivity('login', "User $username logged in");
            
            redirect('dashboard.php');
        } else {
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · CafeDash</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #f8f7f4; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="text-center mb-8">
                <i class="fas fa-utensils text-5xl text-[#b48c5c] mb-4"></i>
                <h1 class="text-3xl font-bold text-[#3e2c1b]">Welcome Back</h1>
                <p class="text-[#6b5a48]">Sign in to your account</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-[#6b5a48] mb-2">Username or Email</label>
                    <input type="text" name="username" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <div class="mb-6">
                    <label class="block text-[#6b5a48] mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <button type="submit" 
                        class="w-full bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all">
                    Sign In
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-sm text-[#6b5a48]">
                    Default: admin / admin123
                </p>
            </div>
        </div>
    </div>
</body>
</html>