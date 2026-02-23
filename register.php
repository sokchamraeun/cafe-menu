<?php
require_once 'config/database.php';

$db = (new Database())->getConnection();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } else {
        // Check if username exists
        $query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $db->prepare($query);
        $stmt->execute(['username' => $username, 'email' => $email]);
        
        if ($stmt->fetch()) {
            $error = 'Username or email already exists';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, email, password, first_name, last_name, role) 
                      VALUES (:username, :email, :password, :first_name, :last_name, 'staff')";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $hash,
                'first_name' => $first_name,
                'last_name' => $last_name
            ])) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register · CafeDash</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #f8f7f4; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="text-center mb-8">
                <i class="fas fa-utensils text-5xl text-[#b48c5c] mb-4"></i>
                <h1 class="text-3xl font-bold text-[#3e2c1b]">Create Account</h1>
                <p class="text-[#6b5a48]">Join CafeDash today</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-[#6b5a48] mb-2">First Name</label>
                        <input type="text" name="first_name" required
                               class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    </div>
                    <div>
                        <label class="block text-[#6b5a48] mb-2">Last Name</label>
                        <input type="text" name="last_name" required
                               class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-[#6b5a48] mb-2">Username</label>
                    <input type="text" name="username" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <div class="mb-4">
                    <label class="block text-[#6b5a48] mb-2">Email</label>
                    <input type="email" name="email" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <div class="mb-4">
                    <label class="block text-[#6b5a48] mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <div class="mb-6">
                    <label class="block text-[#6b5a48] mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required
                           class="w-full px-4 py-3 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                </div>
                
                <button type="submit" 
                        class="w-full bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all">
                    Register
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-sm text-[#6b5a48]">
                    Already have an account? 
                    <a href="login.php" class="text-[#b48c5c] hover:underline">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>