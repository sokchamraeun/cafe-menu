<?php
$page_title = 'Settings';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if ($key !== 'action') {
            $query = "INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value) 
                      ON DUPLICATE KEY UPDATE setting_value = :value";
            $stmt = $db->prepare($query);
            $stmt->execute(['key' => $key, 'value' => sanitize($value)]);
        }
    }
    $success = "Settings saved successfully!";
}

// Get all settings
$query = "SELECT * FROM settings";
$stmt = $db->prepare($query);
$stmt->execute();
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">Settings</h1>
    
    <!-- User Profile -->
    <a href="user.php" class="w-12 h-12 rounded-full bg-[#3e2c1b] flex items-center justify-center text-white font-bold text-xl hover:bg-[#5f4a33] transition-all cursor-pointer">
        <?php echo strtoupper(substr(getCurrentUserName(), 0, 1)); ?>
    </a>
</header>

<?php if (isset($success)): ?>
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
    <?php echo $success; ?>
</div>
<?php endif; ?>

<!-- Settings Tabs -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <div class="border-b border-[#f0e9e0]">
        <div class="flex">
            <button class="px-6 py-4 text-[#3e2c1b] font-semibold border-b-2 border-[#b48c5c]" onclick="switchSettingTab('general')">General</button>
            <button class="px-6 py-4 text-[#6b5a48] hover:text-[#3e2c1b] transition-all" onclick="switchSettingTab('store')">Store</button>
            <button class="px-6 py-4 text-[#6b5a48] hover:text-[#3e2c1b] transition-all" onclick="switchSettingTab('payment')">Payment</button>
            <button class="px-6 py-4 text-[#6b5a48] hover:text-[#3e2c1b] transition-all" onclick="switchSettingTab('notifications')">Notifications</button>
        </div>
    </div>

    <!-- General Settings -->
    <div id="generalSettings" class="p-6">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">General Settings</h2>
        <form method="POST" action="" class="space-y-6">
            <div>
                <label class="block text-[#6b5a48] mb-2">Restaurant Name</label>
                <input type="text" name="site_name" value="<?php echo $settings['site_name'] ?? 'CafeDash Restaurant'; ?>" 
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Email Address</label>
                <input type="email" name="site_email" value="<?php echo $settings['site_email'] ?? 'contact@cafedash.com'; ?>" 
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Phone Number</label>
                <input type="tel" name="site_phone" value="<?php echo $settings['site_phone'] ?? '+1 234 567 890'; ?>" 
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Address</label>
                <textarea name="site_address" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]" rows="3"><?php echo $settings['site_address'] ?? '123 Main Street, City, State 12345'; ?></textarea>
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Timezone</label>
                <select name="timezone" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    <option value="America/New_York" <?php echo ($settings['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time (ET)</option>
                    <option value="America/Chicago" <?php echo ($settings['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>Central Time (CT)</option>
                    <option value="America/Denver" <?php echo ($settings['timezone'] ?? '') === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time (MT)</option>
                    <option value="America/Los_Angeles" <?php echo ($settings['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time (PT)</option>
                </select>
            </div>
            <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-3 rounded-lg hover:bg-[#5f4a33] transition-all">Save Changes</button>
        </form>
    </div>

    <!-- Store Settings (Hidden by default) -->
    <div id="storeSettings" class="p-6 hidden">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Store Settings</h2>
        <form method="POST" action="" class="space-y-6">
            <div>
                <label class="block text-[#6b5a48] mb-2">Opening Hours</label>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="text-sm text-[#6b5a48] block mb-1">Open</span>
                        <input type="time" name="opening_time" value="<?php echo $settings['opening_time'] ?? '09:00'; ?>" 
                               class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    </div>
                    <div>
                        <span class="text-sm text-[#6b5a48] block mb-1">Close</span>
                        <input type="time" name="closing_time" value="<?php echo $settings['closing_time'] ?? '22:00'; ?>" 
                               class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Tax Rate (%)</label>
                <input type="number" name="tax_rate" value="<?php echo $settings['tax_rate'] ?? 10; ?>" step="0.1"
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Service Charge (%)</label>
                <input type="number" name="service_charge" value="<?php echo $settings['service_charge'] ?? 5; ?>" step="0.1"
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="enable_delivery" class="w-5 h-5 text-[#b48c5c] rounded">
                    <span class="text-[#6b5a48]">Enable Delivery</span>
                </label>
            </div>
            <div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="enable_takeaway" class="w-5 h-5 text-[#b48c5c] rounded" checked>
                    <span class="text-[#6b5a48]">Enable Takeaway</span>
                </label>
            </div>
            <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-3 rounded-lg hover:bg-[#5f4a33] transition-all">Save Changes</button>
        </form>
    </div>

    <!-- Payment Settings -->
    <div id="paymentSettings" class="p-6 hidden">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Payment Settings</h2>
        <form method="POST" action="" class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                <div class="flex 
                                    <div class="flex items-center gap-3">
                        <i class="fab fa-cc-visa text-2xl text-blue-600"></i>
                        <span class="font-medium text-[#3e2c1b]">Credit Card</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="payment_card" class="sr-only peer" <?php echo ($settings['payment_card'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div class="flex items-center gap-3">
                        <i class="fab fa-paypal text-2xl text-blue-800"></i>
                        <span class="font-medium text-[#3e2c1b]">PayPal</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="payment_paypal" class="sr-only peer" <?php echo ($settings['payment_paypal'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-money-bill-wave text-2xl text-green-600"></i>
                        <span class="font-medium text-[#3e2c1b]">Cash</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="payment_cash" class="sr-only peer" <?php echo ($settings['payment_cash'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
                <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                    <div class="flex items-center gap-3">
                        <i class="fab fa-google-pay text-2xl text-blue-500"></i>
                        <span class="font-medium text-[#3e2c1b]">Google Pay</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="payment_gpay" class="sr-only peer" <?php echo ($settings['payment_gpay'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                    </label>
                </div>
            </div>
            <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-3 rounded-lg hover:bg-[#5f4a33] transition-all">Save Changes</button>
        </form>
    </div>

    <!-- Notification Settings -->
    <div id="notificationSettings" class="p-6 hidden">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Notification Settings</h2>
        <form method="POST" action="" class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                <div>
                    <span class="font-medium text-[#3e2c1b]">Email Notifications</span>
                    <p class="text-sm text-[#6b5a48]">Receive email updates about orders</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="notify_email" class="sr-only peer" <?php echo ($settings['notify_email'] ?? '1') === '1' ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                </label>
            </div>
            <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                <div>
                    <span class="font-medium text-[#3e2c1b]">SMS Notifications</span>
                    <p class="text-sm text-[#6b5a48]">Receive text messages for new orders</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="notify_sms" class="sr-only peer" <?php echo ($settings['notify_sms'] ?? '0') === '1' ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                </label>
            </div>
            <div class="flex items-center justify-between p-4 bg-[#faf8f5] rounded-lg">
                <div>
                    <span class="font-medium text-[#3e2c1b]">Push Notifications</span>
                    <p class="text-sm text-[#6b5a48]">Browser notifications</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="notify_push" class="sr-only peer" <?php echo ($settings['notify_push'] ?? '1') === '1' ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#b48c5c]"></div>
                </label>
            </div>
            <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-3 rounded-lg hover:bg-[#5f4a33] transition-all">Save Changes</button>
        </form>
    </div>
</div>

<?php
$additional_scripts = '<script src="js/settings.js"></script>';
require_once 'includes/footer.php';
?>