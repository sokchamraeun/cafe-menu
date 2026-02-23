// Dashboard specific JavaScript

// Audio context for generating beep sounds (fallback)
let audioContext = null;
let useWebAudio = false; // Start with false to try MP3 first, fallback to Web Audio if needed

document.addEventListener('DOMContentLoaded', () => {
    console.log('✅ Dashboard JS loaded');
    initCharts();
    
    // Force clear any existing PHP data in the table
    const tbody = document.getElementById('recentOrdersTable');
    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="py-8 text-center text-[#a7927c]">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Loading orders...
                </td>
            </tr>
        `;
    }
    
    loadCustomerOrders(); // Load orders immediately
    startOrderCheck(); // Start checking for new orders
    initStatusFilter(); // Initialize status filter
    
    // Initialize audio context on user interaction (fallback)
    document.addEventListener('click', initAudio, { once: true });
    
    // Check if MP3 file exists
    checkAudioFile();
    
    // Add sample orders for testing if no orders exist
    addSampleOrdersIfNeeded();
    
    // Initialize history filters
    initHistoryFilters();
});

// Helper function to check if a date is today
function isToday(dateString) {
    const date = new Date(dateString);
    const today = new Date();
    
    return date.getDate() === today.getDate() &&
           date.getMonth() === today.getMonth() &&
           date.getFullYear() === today.getFullYear();
}

// Helper function to format date for display
function formatDate(dateString, includeTime = true) {
    const date = new Date(dateString);
    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    
    if (includeTime) {
        const timeStr = date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        if (date.toDateString() === today.toDateString()) {
            return `Today at ${timeStr}`;
        } else if (date.toDateString() === yesterday.toDateString()) {
            return `Yesterday at ${timeStr}`;
        } else {
            return date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    } else {
        if (date.toDateString() === today.toDateString()) {
            return 'Today';
        } else if (date.toDateString() === yesterday.toDateString()) {
            return 'Yesterday';
        } else {
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
    }
}

// Initialize history filters
function initHistoryFilters() {
    const dateFilter = document.getElementById('historyDateFilter');
    const statusFilter = document.getElementById('historyStatusFilter');
    const searchInput = document.getElementById('historySearch');
    
    if (dateFilter) {
        dateFilter.addEventListener('change', loadOrderHistory);
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', loadOrderHistory);
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', debounce(loadOrderHistory, 500));
    }
}

// Debounce function for search
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Load order history with filters
function loadOrderHistory() {
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const dateFilter = document.getElementById('historyDateFilter')?.value || 'all';
    const statusFilter = document.getElementById('historyStatusFilter')?.value || 'all';
    const searchTerm = document.getElementById('historySearch')?.value.toLowerCase() || '';
    
    // Apply date filter
    let filteredOrders = orders;
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    const weekAgo = new Date(today);
    weekAgo.setDate(weekAgo.getDate() - 7);
    const monthAgo = new Date(today);
    monthAgo.setMonth(monthAgo.getMonth() - 1);
    
    switch(dateFilter) {
        case 'today':
            filteredOrders = orders.filter(order => new Date(order.orderDate) >= today);
            break;
        case 'yesterday':
            filteredOrders = orders.filter(order => {
                const orderDate = new Date(order.orderDate);
                return orderDate >= yesterday && orderDate < today;
            });
            break;
        case 'week':
            filteredOrders = orders.filter(order => new Date(order.orderDate) >= weekAgo);
            break;
        case 'month':
            filteredOrders = orders.filter(order => new Date(order.orderDate) >= monthAgo);
            break;
        default:
            // all orders
            break;
    }
    
    // Apply status filter
    if (statusFilter !== 'all') {
        filteredOrders = filteredOrders.filter(order => order.status === statusFilter);
    }
    
    // Apply search filter
    if (searchTerm) {
        filteredOrders = filteredOrders.filter(order => 
            order.id.toLowerCase().includes(searchTerm) ||
            order.customer?.name?.toLowerCase().includes(searchTerm) ||
            order.customer?.phone?.includes(searchTerm)
        );
    }
    
    // Sort by date (newest first)
    filteredOrders.sort((a, b) => new Date(b.orderDate) - new Date(a.orderDate));
    
    const historyGrid = document.getElementById('historyOrdersGrid');
    if (!historyGrid) return;
    
    if (filteredOrders.length === 0) {
        historyGrid.innerHTML = `
            <div class="col-span-full text-center py-12 text-[#a7927c]">
                <i class="fas fa-history text-5xl mb-4 opacity-30"></i>
                <p class="text-lg">No orders found</p>
                <p class="text-sm mt-2">Try changing your filters</p>
            </div>
        `;
        return;
    }
    
    historyGrid.innerHTML = filteredOrders.map(order => {
        const formattedDateTime = formatDate(order.orderDate, true);
        const itemCount = order.items ? order.items.reduce((sum, item) => sum + (item.quantity || 1), 0) : 1;
        
        // Status emoji
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };

        return `
            <div class="bg-[#faf8f5] rounded-lg p-4 border border-[#f0e9e0] hover:shadow-md transition-all cursor-pointer" onclick="viewOrderDetails('${order.id}')">
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <span class="text-xs font-semibold text-[#b48c5c]">${order.id}</span>
                        <h3 class="font-bold text-[#3e2c1b]">${order.customer?.name || 'Guest'}</h3>
                        <p class="text-xs text-[#6b5a48]">${order.customer?.phone || 'N/A'}</p>
                    </div>
                    <span class="status-badge status-${order.status} px-3 py-1 rounded-full text-xs font-semibold">
                        ${statusEmoji[order.status] || '⚪'} ${order.status}
                    </span>
                </div>
                
                <div class="text-sm text-[#6b5a48] mb-2">
                    ${itemCount} item${itemCount !== 1 ? 's' : ''} • $${order.total?.toFixed(2) || '0.00'}
                </div>
                
                <div class="text-xs text-[#a7927c]">
                    <i class="far fa-clock mr-1"></i>${formattedDateTime}
                </div>
            </div>
        `;
    }).join('');
}

// View order history modal
function viewOrderHistory() {
    openModal('historyModal');
    loadOrderHistory();
}

// Add sample orders for testing
function addSampleOrdersIfNeeded() {
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    if (orders.length === 0) {
        const today = new Date();
        const yesterday = new Date(today);
        yesterday.setDate(yesterday.getDate() - 1);
        const twoDaysAgo = new Date(today);
        twoDaysAgo.setDate(twoDaysAgo.getDate() - 2);
        
        const sampleOrders = [
            // Today's orders
            {
                id: 'ORD-806446',
                orderType: 'dinein',
                table: '1',
                customer: {
                    name: 'Visal11',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Cheese Burger', price: 9.99, quantity: 5 }
                ],
                subtotal: 49.95,
                tax: 5.00,
                total: 54.95,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(today.setHours(8, 55, 0)).toISOString()
            },
            {
                id: 'ORD-258296',
                orderType: 'dinein',
                table: '1',
                customer: {
                    name: 'Visal-order',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Margherita Pizza', price: 12.99, quantity: 2 },
                    { name: 'Margherita Pizza', price: 12.99, quantity: 4 }
                ],
                subtotal: 77.94,
                tax: 7.79,
                total: 85.73,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(today.setHours(8, 47, 0)).toISOString()
            },
            // Yesterday's orders
            {
                id: 'ORD-397307',
                orderType: 'dinein',
                table: '1',
                customer: {
                    name: 'Order-new1',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Pepperoni Pizza', price: 14.99, quantity: 2 }
                ],
                subtotal: 29.98,
                tax: 3.00,
                total: 32.98,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(yesterday.setHours(0, 6, 0)).toISOString()
            },
            {
                id: 'ORD-334216',
                orderType: 'dinein',
                table: '8',
                customer: {
                    name: 'Order-new1',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Pepperoni Pizza', price: 14.99, quantity: 3 }
                ],
                subtotal: 44.97,
                tax: 4.50,
                total: 49.47,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(yesterday.setHours(0, 5, 0)).toISOString()
            },
            // Older orders
            {
                id: 'ORD-701126',
                orderType: 'dinein',
                table: '8',
                customer: {
                    name: 'Order-new1',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Margherita Pizza', price: 12.99, quantity: 2 }
                ],
                subtotal: 25.98,
                tax: 2.60,
                total: 28.58,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(twoDaysAgo.setHours(23, 52, 0)).toISOString()
            },
            {
                id: 'ORD-260261',
                orderType: 'dinein',
                table: '1',
                customer: {
                    name: 'Order-new1',
                    phone: '0974749522'
                },
                items: [
                    { name: 'Classic Burger', price: 8.99, quantity: 4 }
                ],
                subtotal: 35.96,
                tax: 3.60,
                total: 39.56,
                paymentMethod: 'cash',
                status: 'completed',
                orderDate: new Date(twoDaysAgo.setHours(23, 51, 0)).toISOString()
            }
        ];
        
        localStorage.setItem('cafedash_orders', JSON.stringify(sampleOrders));
        console.log('✅ Sample orders added for testing');
    }
}

// Check if audio file exists
function checkAudioFile() {
    const audio = new Audio();
    audio.addEventListener('error', () => {
        console.log('MP3 file not found or cannot be loaded, using Web Audio fallback');
        useWebAudio = true; // Switch to Web Audio if MP3 fails
    });
    audio.addEventListener('canplaythrough', () => {
        console.log('MP3 file loaded successfully');
        useWebAudio = false; // Keep using MP3
    });
    audio.src = './assets/notification.mp3';
    audio.load(); // Force load to trigger events
}

// Initialize audio context (fallback)
function initAudio() {
    if (!audioContext && useWebAudio) {
        try {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
            console.log('Audio context initialized');
        } catch (e) {
            console.log('Could not initialize audio context:', e);
        }
    }
}

// Play notification sound using MP3 if available, fallback to Web Audio
function playNotificationSound() {
    // Try MP3 first (if useWebAudio is false)
    if (!useWebAudio) {
        try {
            const audio = new Audio('./assets/notification.mp3');
            audio.volume = 0.5;
            
            // Play and handle promise
            const playPromise = audio.play();
            
            if (playPromise !== undefined) {
                playPromise.catch(e => {
                    console.log('MP3 play failed, falling back to Web Audio:', e);
                    playWebAudioNotification();
                });
            }
        } catch (error) {
            console.log('MP3 not supported, using Web Audio:', error);
            playWebAudioNotification();
        }
    } else {
        playWebAudioNotification();
    }
}

// Play status change sound using MP3 if available, fallback to Web Audio
function playStatusChangeSound() {
    // Try MP3 first (if useWebAudio is false)
    if (!useWebAudio) {
        try {
            const audio = new Audio('./assets/notification.mp3');
            audio.volume = 0.3;
            audio.playbackRate = 1.5; // Play faster for status change
            
            const playPromise = audio.play();
            
            if (playPromise !== undefined) {
                playPromise.catch(e => {
                    console.log('MP3 play failed, falling back to Web Audio:', e);
                    playWebAudioStatusChange();
                });
            }
        } catch (error) {
            console.log('MP3 not supported, using Web Audio:', error);
            playWebAudioStatusChange();
        }
    } else {
        playWebAudioStatusChange();
    }
}

// Web Audio fallback for notification sound
function playWebAudioNotification() {
    try {
        if (!audioContext) {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        
        if (audioContext.state === 'suspended') {
            audioContext.resume();
        }
        
        // Create oscillator for beep sound
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.type = 'sine';
        oscillator.frequency.value = 800; // Frequency in Hz
        
        gainNode.gain.value = 0.3; // Volume
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        // Play for 0.2 seconds
        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.2);
        
        // Create second beep for a nicer notification
        setTimeout(() => {
            const oscillator2 = audioContext.createOscillator();
            const gainNode2 = audioContext.createGain();
            
            oscillator2.type = 'sine';
            oscillator2.frequency.value = 600;
            gainNode2.gain.value = 0.3;
            
            oscillator2.connect(gainNode2);
            gainNode2.connect(audioContext.destination);
            
            oscillator2.start();
            oscillator2.stop(audioContext.currentTime + 0.15);
        }, 300);
        
        console.log('Web Audio notification played');
        
    } catch (error) {
        console.log('Web Audio not supported:', error);
        // Fallback to visual notification only
    }
}

// Web Audio fallback for status change sound
function playWebAudioStatusChange() {
    try {
        if (!audioContext) {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        
        if (audioContext.state === 'suspended') {
            audioContext.resume();
        }
        
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.type = 'sine';
        oscillator.frequency.value = 500;
        gainNode.gain.value = 0.2;
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.1);
        
        console.log('Web Audio status change played');
        
    } catch (error) {
        console.log('Web Audio not supported:', error);
    }
}

// Initialize charts
function initCharts() {
    const revenueChart = document.getElementById('revenueChart');
    if (revenueChart) {
        console.log('Revenue chart initialized');
    }
}

// Initialize status filter
function initStatusFilter() {
    const filter = document.getElementById('orderStatusFilter');
    if (filter) {
        filter.addEventListener('change', loadCustomerOrders);
    }
}

// Start checking for new orders every 3 seconds
function startOrderCheck() {
    // Initialize last order count for today only
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const todayOrders = orders.filter(order => isToday(order.orderDate));
    
    sessionStorage.setItem('lastOrderCount', todayOrders.length);
    sessionStorage.setItem('lastOrderIds', JSON.stringify(todayOrders.map(o => o.id)));
    sessionStorage.setItem('lastOrderStatus', JSON.stringify(todayOrders.map(o => ({ id: o.id, status: o.status }))));
    
    setInterval(() => {
        checkForNewOrders();
    }, 3000);
}

// Check for new orders and status changes
function checkForNewOrders() {
    const currentOrders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const todayOrders = currentOrders.filter(order => isToday(order.orderDate));
    
    const lastOrderCount = parseInt(sessionStorage.getItem('lastOrderCount') || '0');
    const lastOrderIds = JSON.parse(sessionStorage.getItem('lastOrderIds') || '[]');
    const lastOrderStatus = JSON.parse(sessionStorage.getItem('lastOrderStatus') || '[]');
    
    // Check for completely new orders
    if (todayOrders.length > lastOrderCount) {
        // Find which orders are new
        const newOrders = todayOrders.filter(order => !lastOrderIds.includes(order.id));
        
        if (newOrders.length > 0) {
            // New order detected
            showNotification(`🆕 ${newOrders.length} new order(s) received!`, 'success');
            
            // Show new orders badge
            const badge = document.getElementById('newOrdersBadge');
            if (badge) {
                badge.style.display = 'inline-block';
                badge.textContent = `+${newOrders.length} NEW`;
                setTimeout(() => {
                    badge.style.display = 'none';
                }, 5000);
            }
            
            // Play notification sound for each new order
            playNotificationSound();
            
            // Refresh orders
            loadCustomerOrders();
        }
    }
    
    // Check for status changes in existing orders
    let statusChanged = false;
    todayOrders.forEach(order => {
        if (lastOrderIds.includes(order.id)) {
            const lastStatus = lastOrderStatus.find(s => s.id === order.id);
            if (lastStatus && lastStatus.status !== order.status) {
                statusChanged = true;
                // Play different sound for status change (shorter beep)
                playStatusChangeSound();
                showNotification(`Order ${order.id} status changed to ${order.status}`, 'info');
            }
        }
    });
    
    if (statusChanged) {
        loadCustomerOrders();
    }
    
    // Update session storage
    sessionStorage.setItem('lastOrderCount', todayOrders.length);
    sessionStorage.setItem('lastOrderIds', JSON.stringify(todayOrders.map(o => o.id)));
    sessionStorage.setItem('lastOrderStatus', JSON.stringify(todayOrders.map(o => ({ id: o.id, status: o.status }))));
}

// Load recent orders for the table
function loadRecentOrdersTable() {
    console.log('📋 Loading recent orders table...');
    
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    console.log(`📦 Found ${orders.length} orders for table`);
    
    const tbody = document.getElementById('recentOrdersTable');
    
    if (!tbody) {
        console.error('❌ recentOrdersTable element not found!');
        return;
    }
    
    if (orders.length === 0) {
        console.log('ℹ️ No orders found');
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="py-8 text-center text-[#a7927c]">
                    <i class="fas fa-shopping-bag text-4xl mb-3 opacity-50"></i>
                    <p>No orders yet</p>
                </td>
            </tr>
        `;
        return;
    }
    
    // Sort orders by date (newest first) and take only the 5 most recent
    const recentOrders = orders
        .sort((a, b) => new Date(b.orderDate) - new Date(a.orderDate))
        .slice(0, 5);
    
    console.log(`📋 Displaying ${recentOrders.length} recent orders`);
    
    tbody.innerHTML = recentOrders.map(order => {
        const formattedDateTime = formatDate(order.orderDate, false);
        
        // Count total items
        const itemCount = order.items ? order.items.reduce((sum, item) => sum + (item.quantity || 1), 0) : 1;
        
        // Get customer name
        const customerName = order.customer?.name || 'Guest';
        
        // Status class for styling
        const statusClass = order.status || 'pending';
        
        // Status emoji
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };

        return `
            <tr class="border-b border-[#f0e9e0] hover:bg-[#faf8f5] transition-all">
                <td class="py-3 font-medium text-[#3e2c1b]">${order.id}</td>
                <td class="py-3 text-[#6b5a48]">${customerName}</td>
                <td class="py-3 text-[#6b5a48]">${itemCount} item${itemCount !== 1 ? 's' : ''}</td>
                <td class="py-3 font-semibold text-[#3e2c1b]">$${order.total?.toFixed(2) || '0.00'}</td>
                <td class="py-3">
                    <span class="status-badge status-${statusClass} px-3 py-1 rounded-full text-xs font-semibold">
                        ${statusEmoji[statusClass] || '⚪'} ${statusClass}
                    </span>
                </td>
                <td class="py-3 text-[#6b5a48]">${formattedDateTime}</td>
                <td class="py-3">
                    <button onclick="viewOrderDetails('${order.id}')" 
                            class="text-[#b48c5c] hover:text-[#3e2c1b] transition-all"
                            title="View Order Details">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    
    console.log('✅ Recent orders table updated');
}

// Load customer orders from localStorage - SHOW ONLY TODAY'S ORDERS
function loadCustomerOrders() {
    console.log('📦 Loading customer orders...');
    
    // Force reload from localStorage
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    console.log(`📊 Found ${orders.length} orders in localStorage`);
    
    // Filter to show ONLY TODAY'S orders for Live Customer Orders section
    const todayOrders = orders.filter(order => isToday(order.orderDate));
    console.log(`📆 Found ${todayOrders.length} orders for today`);
    
    const filter = document.getElementById('orderStatusFilter')?.value || 'all';
    
    // Sort today's orders by date (newest first)
    const sortedOrders = todayOrders.sort((a, b) => new Date(b.orderDate) - new Date(a.orderDate));
    
    let filteredOrders = sortedOrders;
    if (filter !== 'all') {
        filteredOrders = sortedOrders.filter(order => order.status === filter);
    }
    
    // Update stats using ALL orders (for complete stats)
    updateStatsFromOrders(orders);
    
    // Load recent orders table (shows all orders for history)
    console.log('📋 Calling loadRecentOrdersTable()');
    loadRecentOrdersTable();
    
    const ordersGrid = document.getElementById('customerOrders');
    if (!ordersGrid) return;
    
    if (filteredOrders.length === 0) {
        ordersGrid.innerHTML = `
            <div class="col-span-full text-center py-12 text-[#a7927c]">
                <i class="fas fa-calendar-day text-5xl mb-4 opacity-30"></i>
                <p class="text-lg">No orders for today</p>
                <p class="text-sm mt-2">${filter !== 'all' ? 'Try changing the status filter' : 'New orders will appear here'}</p>
            </div>
        `;
        return;
    }
    
    ordersGrid.innerHTML = filteredOrders.map(order => {
        const formattedTime = formatDate(order.orderDate, true);
        
        // Status emoji mapping
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };

        // Get customer name
        const customerName = order.customer?.name || 'Guest';
        const customerPhone = order.customer?.phone || 'N/A';

        // Count items
        const itemCount = order.items ? order.items.reduce((sum, item) => sum + (item.quantity || 1), 0) : 1;

        return `
            <div class="bg-[#faf8f5] rounded-lg p-4 border border-[#f0e9e0] hover:shadow-md transition-all order-card" data-order-id="${order.id}">
                <div class="flex justify-between items-start mb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-[#b48c5c]">${order.id}</span>
                            ${order.orderType === 'dinein' ? 
                                `<span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded-full">Table T${order.table}</span>` : 
                                `<span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded-full">Take Away</span>`
                            }
                        </div>
                        <h3 class="font-bold text-[#3e2c1b] mt-1">${customerName}</h3>
                        <p class="text-xs text-[#6b5a48]">${customerPhone}</p>
                    </div>
                    <span class="status-badge status-${order.status} px-3 py-1 rounded-full text-xs font-semibold" id="status-${order.id}">
                        ${statusEmoji[order.status] || '⚪'} ${order.status}
                    </span>
                </div>
                
                <div class="space-y-2 mb-3 max-h-32 overflow-y-auto">
                    ${order.items.map(item => `
                        <div class="flex justify-between text-sm">
                            <div>
                                <span class="text-[#6b5a48]">${item.name}</span>
                                ${item.instructions ? `<span class="text-xs text-[#b48c5c] block">Note: ${item.instructions}</span>` : ''}
                            </div>
                            <div class="text-right">
                                <span class="font-semibold text-[#3e2c1b]">$${(item.price * (item.quantity || 1)).toFixed(2)}</span>
                                <span class="text-xs text-[#6b5a48] block">x${item.quantity || 1}</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
                
                <div class="border-t border-[#f0e9e0] pt-3">
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <span class="text-xs text-[#6b5a48]">Total</span>
                            <p class="font-bold text-[#3e2c1b]">$${order.total.toFixed(2)}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-[#6b5a48]">Payment</span>
                            <p class="text-sm font-semibold text-[#3e2c1b] capitalize">${order.paymentMethod}</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between text-xs text-[#a7927c] mb-3">
                        <span><i class="far fa-clock mr-1"></i>${formattedTime}</span>
                    </div>
                    
                    <div class="flex gap-2">
                        <select class="flex-1 text-sm px-3 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]" 
                                onchange="updateOrderStatus('${order.id}', this.value)">
                            <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>🟡 Pending</option>
                            <option value="preparing" ${order.status === 'preparing' ? 'selected' : ''}>🔵 Preparing</option>
                            <option value="ready" ${order.status === 'ready' ? 'selected' : ''}>🟢 Ready</option>
                            <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>✅ Completed</option>
                            <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>❌ Cancelled</option>
                        </select>
                        <button onclick="viewOrderDetails('${order.id}')" 
                                class="bg-[#3e2c1b] text-white px-4 py-2 rounded-lg text-sm hover:bg-[#5f4a33] transition-all flex items-center gap-1">
                            <i class="fas fa-eye"></i>
                            View
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    console.log('✅ Orders grid updated with today\'s orders only');
}

// Update order status
function updateOrderStatus(orderId, newStatus) {
    let orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const orderIndex = orders.findIndex(o => o.id === orderId);
    
    if (orderIndex !== -1) {
        const oldStatus = orders[orderIndex].status;
        orders[orderIndex].status = newStatus;
        localStorage.setItem('cafedash_orders', JSON.stringify(orders));
        
        // Show notification
        showNotification(`Order ${orderId} status updated from ${oldStatus} to ${newStatus}`, 'success');
        
        // Play sound for status update
        playStatusChangeSound();
        
        // Refresh orders
        loadCustomerOrders();
        
        // Trigger storage event for other tabs/windows
        window.dispatchEvent(new Event('storage'));
        
        // Also dispatch custom event for same tab
        window.dispatchEvent(new CustomEvent('ordersUpdated'));
    }
}

// View order details
function viewOrderDetails(orderId) {
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const order = orders.find(o => o.id === orderId);
    
    if (order) {
        const details = document.getElementById('orderDetails');
        const formattedDateTime = formatDate(order.orderDate, true);

        // Status emoji mapping
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };

        details.innerHTML = `
            <div class="space-y-4">
                <div class="bg-[#f5efe8] p-4 rounded-lg">
                    <h4 class="font-semibold text-[#3e2c1b] mb-3 flex items-center gap-2">
                        <i class="fas fa-user"></i>
                        Customer Information
                    </h4>
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-[#6b5a48]">Name</p>
                            <p class="font-medium text-[#3e2c1b]">${order.customer?.name || 'Guest'}</p>
                        </div>
                        <div>
                            <p class="text-[#6b5a48]">Phone</p>
                            <p class="font-medium text-[#3e2c1b]">${order.customer?.phone || 'N/A'}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-[#f5efe8] p-4 rounded-lg">
                    <h4 class="font-semibold text-[#3e2c1b] mb-3 flex items-center gap-2">
                        <i class="fas fa-shopping-bag"></i>
                        Order Items
                    </h4>
                    <div class="space-y-2">
                        ${order.items.map(item => `
                            <div class="flex justify-between items-center py-2 border-b border-[#e0d6cc] last:border-0">
                                <div>
                                    <p class="font-medium text-[#3e2c1b]">${item.name}</p>
                                    ${item.instructions ? `<p class="text-xs text-[#b48c5c]">Note: ${item.instructions}</p>` : ''}
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-[#3e2c1b]">$${(item.price * (item.quantity || 1)).toFixed(2)}</p>
                                    <p class="text-xs text-[#6b5a48]">Qty: ${item.quantity || 1}</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    
                    <div class="mt-4 pt-3 border-t border-[#e0d6cc]">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-[#6b5a48]">Subtotal</span>
                            <span class="font-medium">$${order.subtotal?.toFixed(2) || '0.00'}</span>
                        </div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-[#6b5a48]">Tax (10%)</span>
                            <span class="font-medium">$${order.tax?.toFixed(2) || '0.00'}</span>
                        </div>
                        <div class="flex justify-between font-bold text-lg mt-2 pt-2 border-t border-[#e0d6cc]">
                            <span class="text-[#3e2c1b]">Total</span>
                            <span class="text-[#3e2c1b]">$${order.total?.toFixed(2) || '0.00'}</span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-[#f5efe8] p-4 rounded-lg">
                    <h4 class="font-semibold text-[#3e2c1b] mb-3 flex items-center gap-2">
                        <i class="fas fa-info-circle"></i>
                        Order Details
                    </h4>
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-[#6b5a48]">Order ID</p>
                            <p class="font-medium text-[#3e2c1b]">${order.id}</p>
                        </div>
                        <div>
                            <p class="text-[#6b5a48]">Status</p>
                            <p class="font-medium"><span class="status-badge status-${order.status}">${statusEmoji[order.status] || '⚪'} ${order.status}</span></p>
                        </div>
                        <div>
                            <p class="text-[#6b5a48]">Order Type</p>
                            <p class="font-medium text-[#3e2c1b] capitalize">${order.orderType || 'takeaway'} ${order.table ? '· Table T' + order.table : ''}</p>
                        </div>
                        <div>
                            <p class="text-[#6b5a48]">Payment</p>
                            <p class="font-medium text-[#3e2c1b] capitalize">${order.paymentMethod || 'cash'}</p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-[#6b5a48]">Date & Time</p>
                            <p class="font-medium text-[#3e2c1b]">${formattedDateTime}</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        openModal('orderModal');
    }
}

// Update stats from orders
function updateStatsFromOrders(orders) {
    const today = new Date().toDateString();
    
    // Calculate today's revenue
    const todayRevenue = orders
        .filter(order => order.orderDate && new Date(order.orderDate).toDateString() === today)
        .reduce((sum, order) => sum + (order.total || 0), 0);
    
    // Count by status
    const pendingCount = orders.filter(o => o.status === 'pending').length;
    const preparingCount = orders.filter(o => o.status === 'preparing').length;
    const readyCount = orders.filter(o => o.status === 'ready').length;
    const completedCount = orders.filter(o => o.status === 'completed').length;
    const cancelledCount = orders.filter(o => o.status === 'cancelled').length;
    const totalOrders = orders.length;
    
    // Unique customers (by phone) - filter out null/undefined
    const uniqueCustomers = new Set(
        orders
            .map(o => o.customer?.phone)
            .filter(phone => phone && phone !== 'N/A' && phone !== '')
    ).size;
    
    // Update display
    document.getElementById('todayRevenue').textContent = `$${todayRevenue.toFixed(2)}`;
    document.getElementById('totalOrders').textContent = totalOrders;
    document.getElementById('totalCustomers').textContent = uniqueCustomers || totalOrders;
    document.getElementById('pendingOrders').textContent = pendingCount;
}

// Refresh orders
function refreshOrders() {
    loadCustomerOrders();
    showNotification('Orders refreshed', 'info');
}

// Show notification
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    if (!notification) return;
    
    notification.textContent = message;
    notification.className = `fixed top-5 right-5 px-6 py-3 rounded-lg shadow-lg z-50 transition-all transform ${
        type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'
    } text-white font-semibold`;
    
    notification.classList.add('show');
    notification.style.transform = 'translateX(0)';
    
    setTimeout(() => {
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            notification.classList.remove('show');
        }, 300);
    }, 3000);
}

// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.classList.remove('active');
    });
}

// Force refresh on page focus
window.addEventListener('focus', () => {
    loadCustomerOrders();
});

// Listen for storage events (when new order is placed from menu)
window.addEventListener('storage', (e) => {
    if (e.key === 'cafedash_orders') {
        console.log('Orders updated from storage event');
        loadCustomerOrders();
        showNotification('Orders updated!', 'info');
        playNotificationSound();
    }
});

// Also listen for custom events (for same-tab updates)
window.addEventListener('ordersUpdated', () => {
    loadCustomerOrders();
});

// Export functions to global scope
window.loadCustomerOrders = loadCustomerOrders;
window.updateOrderStatus = updateOrderStatus;
window.viewOrderDetails = viewOrderDetails;
window.refreshOrders = refreshOrders;
window.openModal = openModal;
window.closeModal = closeModal;
window.viewOrderHistory = viewOrderHistory;
window.loadOrderHistory = loadOrderHistory;