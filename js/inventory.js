// Inventory specific JavaScript

document.addEventListener('DOMContentLoaded', () => {
    loadInventory();
    initInventoryFilters();
});

let inventory = [
    {
        id: 1,
        name: "Classic Chicken Burger",
        category: "Burger",
        price: 5.47,
        stock: 45,
        minStock: 10,
        status: "In Stock",
        lastRestock: "2024-01-15",
        image: "https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=100&auto=format&fit=crop"
    },
    {
        id: 2,
        name: "Chicken Pizza",
        category: "Pizza",
        price: 7.00,
        stock: 15,
        minStock: 8,
        status: "Low Stock",
        lastRestock: "2024-01-14",
        image: "https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=100&auto=format&fit=crop"
    },
    {
        id: 7,
        name: "Chicken Mushroom Burger",
        category: "Burger",
        price: 7.50,
        stock: 0,
        minStock: 8,
        status: "Out of Stock",
        lastRestock: "2024-01-10",
        image: "https://images.unsplash.com/photo-1550317138-10000687a72b?w=100&auto=format&fit=crop"
    }
];

function loadInventory() {
    const tbody = document.getElementById('inventoryTableBody');
    if (!tbody) return;
    
    updateInventoryStats();
    
    tbody.innerHTML = inventory.map(item => {
        const stockStatus = getStockStatus(item.stock, item.minStock);
        const statusClass = stockStatus === 'high' ? 'stock-high' : (stockStatus === 'medium' ? 'stock-medium' : 'stock-low');
        const statusText = getStatusText(item.stock, item.minStock);
        
        return `
        <tr>
            <td class="py-3">
                <div class="flex items-center gap-3">
                    <img src="${item.image}" alt="${item.name}" class="w-10 h-10 rounded-lg object-cover">
                    <span class="font-medium text-[#3e2c1b]">${item.name}</span>
                </div>
            </td>
            <td class="py-3 text-[#6b5a48]">${item.category}</td>
            <td class="py-3 font-semibold">${formatCurrency(item.price)}</td>
            <td class="py-3">
                <div class="flex items-center gap-2">
                    <span class="stock-indicator ${statusClass}"></span>
                    <span class="font-medium">${item.stock} units</span>
                </div>
            </td>
            <td class="py-3">
                <span class="${statusText.class} font-semibold">${statusText.text}</span>
            </td>
            <td class="py-3 text-[#6b5a48]">${item.lastRestock}</td>
            <td class="py-3">
                <div class="flex gap-2">
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="editItem(${item.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="restockItem(${item.id})">
                        <i class="fas fa-plus-circle"></i>
                    </button>
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="deleteItem(${item.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `}).join('');
}

function getStockStatus(stock, minStock) {
    if (stock <= 0) return 'out';
    if (stock < minStock) return 'low';
    if (stock <= minStock * 2) return 'medium';
    return 'high';
}

function getStatusText(stock, minStock) {
    if (stock <= 0) return { text: 'Out of Stock', class: 'text-red-600' };
    if (stock < minStock) return { text: 'Low Stock', class: 'text-yellow-600' };
    return { text: 'In Stock', class: 'text-green-600' };
}

function updateInventoryStats() {
    const totalItems = inventory.length;
    const totalStock = inventory.reduce((sum, item) => sum + item.stock, 0);
    const lowStock = inventory.filter(item => item.stock > 0 && item.stock < item.minStock).length;
    const outOfStock = inventory.filter(item => item.stock <= 0).length;
    
    document.getElementById('totalItems').textContent = totalItems;
    document.getElementById('totalStock').textContent = totalStock;
    document.getElementById('lowStockCount').textContent = lowStock;
    document.getElementById('outOfStockCount').textContent = outOfStock;
}

function initInventoryFilters() {
    const categoryFilter = document.getElementById('categoryFilter');
    const stockFilter = document.getElementById('stockFilter');
    
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterInventory);
    }
    
    if (stockFilter) {
        stockFilter.addEventListener('change', filterInventory);
    }
}

function filterInventory() {
    const category = document.getElementById('categoryFilter')?.value || 'all';
    const stock = document.getElementById('stockFilter')?.value || 'all';
    
    let filtered = [...inventory];
    
    if (category !== 'all') {
        filtered = filtered.filter(item => item.category.toLowerCase() === category);
    }
    
    if (stock !== 'all') {
        filtered = filtered.filter(item => {
            const status = getStockStatus(item.stock, item.minStock);
            return status === stock;
        });
    }
    
    const tbody = document.getElementById('inventoryTableBody');
    if (tbody) {
        tbody.innerHTML = filtered.map(item => {
            const stockStatus = getStockStatus(item.stock, item.minStock);
            const statusClass = stockStatus === 'high' ? 'stock-high' : (stockStatus === 'medium' ? 'stock-medium' : 'stock-low');
            const statusText = getStatusText(item.stock, item.minStock);
            
            return `
            <tr>
                <td class="py-3">
                    <div class="flex items-center gap-3">
                        <img src="${item.image}" alt="${item.name}" class="w-10 h-10 rounded-lg object-cover">
                        <span class="font-medium text-[#3e2c1b]">${item.name}</span>
                    </div>
                </td>
                <td class="py-3 text-[#6b5a48]">${item.category}</td>
                <td class="py-3 font-semibold">${formatCurrency(item.price)}</td>
                <td class="py-3">
                    <div class="flex items-center gap-2">
                        <span class="stock-indicator ${statusClass}"></span>
                        <span class="font-medium">${item.stock} units</span>
                    </div>
                </td>
                <td class="py-3">
                    <span class="${statusText.class} font-semibold">${statusText.text}</span>
                </td>
                <td class="py-3 text-[#6b5a48]">${item.lastRestock}</td>
                <td class="py-3">
                    <div class="flex gap-2">
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="editItem(${item.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="restockItem(${item.id})">
                            <i class="fas fa-plus-circle"></i>
                        </button>
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="deleteItem(${item.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `}).join('');
    }
}

function openAddItemModal() {
    document.getElementById('modalTitle').textContent = 'Add New Item';
    document.getElementById('itemForm').reset();
    openModal('itemModal');
}

function editItem(itemId) {
    const item = inventory.find(i => i.id === itemId);
    if (item) {
        document.getElementById('modalTitle').textContent = 'Edit Item';
        // Populate form with item data
        openModal('itemModal');
    }
}

function restockItem(itemId) {
    const item = inventory.find(i => i.id === itemId);
    if (item) {
        const amount = prompt(`Enter restock amount for ${item.name}:`, item.minStock);
        if (amount && !isNaN(amount) && amount > 0) {
            item.stock += parseInt(amount);
            item.lastRestock = new Date().toISOString().split('T')[0];
            loadInventory();
            showNotification(`${item.name} restocked with ${amount} units`);
        }
    }
}

function deleteItem(itemId) {
    if (confirm('Are you sure you want to delete this item?')) {
        inventory = inventory.filter(i => i.id !== itemId);
        loadInventory();
        showNotification('Item deleted successfully');
    }
}

function openRestockModal() {
    const lowStockItems = inventory.filter(item => item.stock < item.minStock || item.stock <= 0);
    
    if (lowStockItems.length === 0) {
        showNotification('All items have sufficient stock!');
        return;
    }
    
    const restockItems = document.getElementById('restockItems');
    restockItems.innerHTML = lowStockItems.map(item => `
        <div class="flex items-center justify-between p-3 bg-[#f5efe8] rounded-lg">
            <div>
                <span class="font-medium text-[#3e2c1b]">${item.name}</span>
                <p class="text-xs text-[#6b5a48]">Current: ${item.stock} | Min: ${item.minStock}</p>
            </div>
            <input type="number" id="restock-${item.id}" class="w-20 px-2 py-1 border border-[#e0d6cc] rounded-lg" value="${item.minStock - item.stock}" min="1">
        </div>
    `).join('');
    
    openModal('restockModal');
}

function confirmRestock() {
    const lowStockItems = inventory.filter(item => item.stock < item.minStock || item.stock <= 0);
    
    lowStockItems.forEach(item => {
        const input = document.getElementById(`restock-${item.id}`);
        if (input) {
            const amount = parseInt(input.value);
            if (amount > 0) {
                item.stock += amount;
                item.lastRestock = new Date().toISOString().split('T')[0];
            }
        }
    });
    
    loadInventory();
    closeModal();
    showNotification('Inventory restocked successfully!');
}