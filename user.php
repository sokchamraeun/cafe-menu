<?php
$page_title = 'User Profile';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();
$user_id = getCurrentUserId();

// Get user data
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    $query = "UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, address = :address WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->execute([
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'id' => $user_id
    ]);
    
    $_SESSION['user_name'] = $first_name . ' ' . $last_name;
    $_SESSION['user_email'] = $email;
    
    $success = "Profile updated successfully!";
    
    // Refresh user data
    $stmt = $db->prepare($query);
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if (password_verify($current, $user['password'])) {
        if ($new === $confirm) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute(['password' => $hash, 'id' => $user_id]);
            $password_success = "Password changed successfully!";
        } else {
            $password_error = "New passwords do not match!";
        }
    } else {
        $password_error = "Current password is incorrect!";
    }
}
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">User Profile</h1>
    
    <!-- User Profile -->
    <div class="w-12 h-12 rounded-full bg-[#3e2c1b] flex items-center justify-center text-white font-bold text-xl">
        <?php echo strtoupper(substr($user['first_name'] ?? 'A', 0, 1) . substr($user['last_name'] ?? 'U', 0, 1)); ?>
    </div>
</header>

<?php if (isset($success)): ?>
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
    <?php echo $success; ?>
</div>
<?php endif; ?>

<!-- Profile Content -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Profile Card -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl p-6 shadow-md text-center">
            <div class="w-24 h-24 rounded-full bg-[#3e2c1b] mx-auto mb-4 flex items-center justify-center text-white font-bold text-3xl">
                <?php echo strtoupper(substr($user['first_name'] ?? 'A', 0, 1) . substr($user['last_name'] ?? 'U', 0, 1)); ?>
            </div>
            <h2 class="text-2xl font-bold text-[#3e2c1b]"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></h2>
            <p class="text-[#6b5a48] mb-4"><?php echo ucfirst($user['role']); ?></p>
            <div class="flex justify-center gap-2 mb-6">
                <span class="bg-[#f5efe8] px-3 py-1 rounded-full text-sm text-[#3e2c1b]"><?php echo $user['email']; ?></span>
            </div>
            <div class="border-t border-[#f0e9e0] pt-4">
                <div class="flex justify-between mb-2">
                    <span class="text-[#6b5a48]">Member since</span>
                    <span class="font-semibold text-[#3e2c1b]"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#6b5a48]">Last login</span>
                    <span class="font-semibold text-[#3e2c1b]"><?php echo $user['last_login'] ? date('M d, H:i', strtotime($user['last_login'])) : 'Never'; ?></span>
                </div>
            </div>
            <button class="w-full mt-6 bg-[#3e2c1b] text-white py-3 rounded-lg hover:bg-[#5f4a33] transition-all" onclick="openEditProfileModal()">
                Edit Profile
            </button>
        </div>
    </div>

    <!-- Profile Details -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl p-6 shadow-md mb-6">
            <h3 class="text-xl font-bold text-[#3e2c1b] mb-6">Personal Information</h3>
            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label class="block text-[#6b5a48] mb-2">First Name</label>
                    <input type="text" value="<?php echo $user['first_name']; ?>" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] bg-gray-50" readonly>
                </div>
                <div>
                    <label class="block text-[#6b5a48] mb-2">Last Name</label>
                    <input type="text" value="<?php echo $user['last_name']; ?>" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] bg-gray-50" readonly>
                </div>
                <div>
                    <label class="block text-[#6b5a48] mb-2">Email Address</label>
                    <input type="email" value="<?php echo $user['email']; ?>" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] bg-gray-50" readonly>
                </div>
                <div>
                    <label class="block text-[#6b5a48] mb-2">Phone Number</label>
                    <input type="tel" value="<?php echo $user['phone'] ?? 'Not provided'; ?>" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] bg-gray-50" readonly>
                </div>
                <div class="col-span-2">
                    <label class="block text-[#6b5a48] mb-2">Address</label>
                    <textarea class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] bg-gray-50" rows="3" readonly><?php echo $user['address'] ?? 'No address provided'; ?></textarea>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-md">
            <h3 class="text-xl font-bold text-[#3e2c1b] mb-6">Account Settings</h3>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div>
                        <span class="font-medium text-[#3e2c1b]">Change Password</span>
                        <p class="text-sm text-[#6b5a48]">Update your password regularly</p>
                    </div>
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="openPasswordModal()">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div>
                        <span class="font-medium text-[#3e2c1b]">Two-Factor Authentication</span>
                        <p class="text-sm text-[#6b5a48]">Add extra security to your account</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div>
                        <span class="font-medium text-[#3e2c1b]">Email Notifications</span>
                        <p class="text-sm text-[#6b5a48]">Receive updates about your account</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold text-[#3e2c1b] mb-6">Edit Profile</h3>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="update_profile" value="1">
            <div>
                <label class="block text-[#6b5a48] mb-2">First Name</label>
                <input type="text" name="first_name" value="<?php echo $user['first_name']; ?>" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Last Name</label>
                <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Email</label>
                <input type="email" name="email" value="<?php echo $user['email']; ?>" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Phone</label>
                <input type="tel" name="phone" value="<?php echo $user['phone']; ?>"
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Address</label>
                <textarea name="address" rows="3" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]"><?php echo $user['address']; ?></textarea>
            </div>
            <div class="flex gap-3 mt-6">
                <button type="submit" class="flex-1 bg-[#3e2c1b] text-white py-3 rounded-xl font-semibold hover:bg-[#5f4a33] transition-all">
                    Save Changes
                </button>
                <button type="button" class="flex-1 bg-[#f5efe8] text-[#3e2c1b] py-3 rounded-xl font-semibold hover:bg-[#e0d6cc] transition-all" onclick="closeModal()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div id="passwordModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold text-[#3e2c1b] mb-6">Change Password</h3>
        
        <?php if (isset($password_error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <?php echo $password_error; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($password_success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
            <?php echo $password_success; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="change_password" value="1">
            <div>
                <label class="block text-[#6b5a48] mb-2">Current Password</label>
                <input type="password" name="current_password" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">New Password</label>
                <input type="password" name="new_password" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Confirm New Password</label>
                <input type="password" name="confirm_password" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div class="flex gap-3 mt-6">
                <button type="submit" class="flex-1 bg-[#3e2c1b] text-white py-3 rounded-xl font-semibold hover:bg-[#5f4a33] transition-all">
                    Update Password
                </button>
                <button type="button" class="flex-1 bg-[#f5efe8] text-[#3e2c1b] py-3 rounded-xl font-semibold hover:bg-[#e0d6cc] transition-all" onclick="closeModal()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>