<?php
$page_title = 'Inventory';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();

// Get inventory items
$query = "SELECT mi.*, c.name as category_name 
          FROM menu_items mi 
          LEFT JOIN categories c ON mi.category_id = c.id 
          ORDER BY mi.stock ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$query = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$total_items = count($inventory);
$total_stock = array_sum(array_column($inventory, 'stock'));
$low_stock = count(array_filter($inventory, fn($item) => $item['stock'] <= $item['min_stock'] && $item['stock'] > 0));
$out_of_stock = count(array_filter($inventory, fn($item) => $item['stock'] <= 0));
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">Inventory Management</h1>
    
    <!-- Search Bar -->
    <div class="relative w-80">
        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-[#b48c5c]"></i>
        <input type="text" id="searchInput" placeholder="Search inventory..." 
               class="w-full pl-12 pr-4 py-3 rounded-full border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c] focus:border-transparent">
    </div>
    
    <!-- User Profile -->
    <a href="user.php" class="w-12 h-12 rounded-full bg-[#3e2c1b] flex items-center justify-center text-white font-bold text-xl hover:bg-[#5f4a33] transition-all cursor-pointer">
        <?php echo strtoupper(substr(getCurrentUserName(), 0, 1)); ?>
    </a>
</header>

<!-- Inventory Stats -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fas fa-boxes text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Total Items</p>
                <p class="text-2xl font-bold text-[#3e2c1b]" id="totalItems"><?php echo $total_items; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fas fa-cube text-blue-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Total Stock</p>
                <p class="text-2xl font-bold text-[#3e2c1b]" id="totalStock"><?php echo $total_stock; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-yellow-100 flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-yellow-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Low Stock</p>
                <p class="text-2xl font-bold text-[#3e2c1b]" id="lowStockCount"><?php echo $low_stock; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                <i class="fas fa-times-circle text-red-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Out of Stock</p>
                <p class="text-2xl font-bold text-[#3e2c1b]" id="outOfStockCount"><?php echo $out_of_stock; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Controls -->
<div class="bg-white rounded-xl p-4 shadow-md mb-6">
    <div class="flex flex-wrap gap-4 items-center justify-between">
        <div class="flex gap-4">
            <select id="categoryFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="all">All Categories</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?php echo strtolower($category['name']); ?>"><?php echo $category['name']; ?></option>
                <?php endforeach; ?>
            </select>
            <select id="stockFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="all">All Stock</option>
                <option value="low">Low Stock</option>
                <option value="medium">Medium Stock</option>
                <option value="high">High Stock</option>
            </select>
        </div>
        <button class="bg-[#3e2c1b] text-white px-6 py-2 rounded-lg hover:bg-[#5f4a33] transition-all flex items-center gap-2" onclick="openAddItemModal()">
            <i class="fas fa-plus"></i> Add Item
        </button>
    </div>
</div>

<!-- Inventory Table -->
<div class="bg-white rounded-xl p-6 shadow-md">
    <div class="overflow-x-auto">
        <table class="inventory-table w-full">
            <thead>
                <tr class="text-left text-[#6b5a48] border-b border-[#f0e9e0]">
                    <th class="pb-3 font-semibold">Product</th>
                    <th class="pb-3 font-semibold">Category</th>
                    <th class="pb-3 font-semibold">Price</th>
                    <th class="pb-3 font-semibold">Stock</th>
                    <th class="pb-3 font-semibold">Status</th>
                    <th class="pb-3 font-semibold">Last Restock</th>
                    <th class="pb-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody id="inventoryTableBody">
                <?php foreach ($inventory as $item): 
                    $stock_status = $item['stock'] <= 0 ? 'out' : ($item['stock'] < $item['min_stock'] ? 'low' : ($item['stock'] <= $item['min_stock'] * 2 ? 'medium' : 'high'));
                    $status_class = $stock_status === 'high' ? 'stock-high' : ($stock_status === 'medium' ? 'stock-medium' : 'stock-low');
                ?>
                <tr data-id="<?php echo $item['id']; ?>">
                    <td class="py-3">
                        <div class="flex items-center gap-3">
                            <?php if ($item['image']): ?>
                            <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-10 h-10 rounded-lg object-cover">
                            <?php else: ?>
                            <div class="w-10 h-10 rounded-lg bg-[#f5efe8] flex items-center justify-center">
                                <i class="fas fa-image text-[#b48c5c]"></i>
                            </div>
                            <?php endif; ?>
                            <span class="font-medium text-[#3e2c1b]"><?php echo $item['name']; ?></span>
                        </div>
                    </td>
                    <td class="py-3 text-[#6b5a48]"><?php echo $item['category_name'] ?? 'Uncategorized'; ?></td>
                    <td class="py-3 font-semibold"><?php echo formatCurrency($item['price']); ?></td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <span class="stock-indicator <?php echo $status_class; ?>"></span>
                            <span class="font-medium"><?php echo $item['stock']; ?> units</span>
                        </div>
                    </td>
                    <td class="py-3">
                        <?php if ($item['stock'] <= 0): ?>
                        <span class="text-red-600 font-semibold">Out of Stock</span>
                        <?php elseif ($item['stock'] < $item['min_stock']): ?>
                        <span class="text-yellow-600 font-semibold">Low Stock</span>
                        <?php else: ?>
                        <span class="text-green-600 font-semibold">In Stock</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 text-[#6b5a48]"><?php echo date('Y-m-d', strtotime($item['updated_at'])); ?></td>
                    <td class="py-3">
                        <div class="flex gap-2">
                            <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="editItem(<?php echo $item['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="restockItem(<?php echo $item['id']; ?>)">
                                <i class="fas fa-plus-circle"></i>
                            </button>
                            <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Item Modal -->
<div id="itemModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold text-[#3e2c1b] mb-6" id="modalTitle">Add New Item</h3>
        <form id="itemForm" class="space-y-4" method="POST" action="api/inventory.php">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="item_id" id="itemId">
            
            <div>
                <label class="block text-[#6b5a48] mb-2">Item Name</label>
                <input type="text" name="name" id="itemName" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Category</label>
                <select name="category_id" id="itemCategory" class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Price</label>
                <input type="number" name="price" id="itemPrice" step="0.01" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Stock Quantity</label>
                <input type="number" name="stock" id="itemStock" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Minimum Stock</label>
                <input type="number" name="min_stock" id="itemMinStock" required
                       class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            </div>
            <div>
                <label class="block text-[#6b5a48] mb-2">Description</label>
                <textarea name="description" id="itemDescription" rows="3"
                          class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]"></textarea>
            </div>
            <div class="flex gap-3 mt-6">
                <button type="submit" class="flex-1 bg-[#3e2c1b] text-white py-3 rounded-xl font-semibold hover:bg-[#5f4a33] transition-all">
                    Save Item
                </button>
                <button type="button" class="flex-1 bg-[#f5efe8] text-[#3e2c1b] py-3 rounded-xl font-semibold hover:bg-[#e0d6cc] transition-all" onclick="closeModal()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Restock Modal -->
<div id="restockModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold text-[#3e2c1b] mb-4">Restock Inventory</h3>
        <div class="space-y-4" id="restockItems">
            <!-- Restock items will be populated here -->
        </div>
        <div class="flex gap-3 mt-6">
            <button class="flex-1 bg-[#3e2c1b] text-white py-3 rounded-xl font-semibold hover:bg-[#5f4a33] transition-all" onclick="confirmRestock()">
                Confirm Restock
            </button>
            <button class="flex-1 bg-[#f5efe8] text-[#3e2c1b] py-3 rounded-xl font-semibold hover:bg-[#e0d6cc] transition-all" onclick="closeModal()">
                Cancel
            </button>
        </div>
    </div>
</div>

<?php
$additional_scripts = '<script src="js/inventory.js"></script>';
require_once 'includes/footer.php';
?>