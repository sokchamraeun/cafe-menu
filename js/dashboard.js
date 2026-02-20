// Dashboard specific JavaScript

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    loadDashboardData();
});

function initCharts() {
    // Initialize revenue chart
    const revenueChart = document.getElementById('revenueChart');
    if (revenueChart) {
        // Chart initialization code here
        console.log('Revenue chart initialized');
    }
}

function loadDashboardData() {
    // Load dashboard data from API/localStorage
    updateStats();
    loadRecentOrders();
}

function updateStats() {
    const stats = {
        revenue: 1284.50,
        orders: 156,
        customers: 89,
        growth: 18.3
    };
    
    // Update stat cards
    document.querySelectorAll('.stat-card').forEach((card, index) => {
        const values = Object.values(stats);
        if (values[index]) {
            const valueEl = card.querySelector('p');
            if (valueEl) {
                if (index === 0) valueEl.textContent = formatCurrency(values[index]);
                else valueEl.textContent = values[index];
            }
        }
    });
}

function loadRecentOrders() {
    const orders = [
        { id: 'ORD-001', customer: 'John Doe', items: 'Classic Burger x2', total: 15.47, status: 'paid', date: '2024-01-15' },
        { id: 'ORD-002', customer: 'Jane Smith', items: 'Chicken Pizza x1', total: 7.00, status: 'preparing', date: '2024-01-15' },
        { id: 'ORD-003', customer: 'Mike Johnson', items: 'Orange Juice x3', total: 3.60, status: 'pending', date: '2024-01-15' }
    ];
    
    const tbody = document.querySelector('#recentOrders tbody');
    if (tbody) {
        tbody.innerHTML = orders.map(order => `
            <tr class="border-b border-[#f0e9e0]">
                <td class="py-3 font-medium text-[#3e2c1b]">#${order.id}</td>
                <td class="py-3 text-[#6b5a48]">${order.customer}</td>
                <td class="py-3 text-[#6b5a48]">${order.items}</td>
                <td class="py-3 font-semibold text-[#3e2c1b]">${formatCurrency(order.total)}</td>
                <td class="py-3"><span class="status-badge status-${order.status}">${order.status}</span></td>
                <td class="py-3 text-[#6b5a48]">${order.date}</td>
            </tr>
        `).join('');
    }
}