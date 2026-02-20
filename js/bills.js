// Bills specific JavaScript

document.addEventListener('DOMContentLoaded', () => {
    loadBills();
    initBillFilters();
});

let bills = [
    {
        id: 'BILL-001',
        customer: 'John Doe',
        email: 'john@email.com',
        items: [{ name: 'Classic Burger', quantity: 2, price: 5.47 }],
        total: 15.47,
        status: 'paid',
        date: '2024-01-15',
        paymentMethod: 'Credit Card'
    },
    {
        id: 'BILL-002',
        customer: 'Jane Smith',
        email: 'jane@email.com',
        items: [{ name: 'Chicken Pizza', quantity: 1, price: 7.00 }],
        total: 7.00,
        status: 'preparing',
        date: '2024-01-15',
        paymentMethod: 'Cash'
    },
    {
        id: 'BILL-003',
        customer: 'Mike Johnson',
        email: 'mike@email.com',
        items: [{ name: 'Orange Juice', quantity: 3, price: 1.20 }],
        total: 3.60,
        status: 'pending',
        date: '2024-01-15',
        paymentMethod: 'Card'
    }
];

function loadBills() {
    const tbody = document.getElementById('billsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = bills.map(bill => `
        <tr class="border-b border-[#f0e9e0]">
            <td class="py-3 font-medium text-[#3e2c1b]">#${bill.id}</td>
            <td class="py-3">
                <div>
                    <p class="font-medium text-[#3e2c1b]">${bill.customer}</p>
                    <p class="text-xs text-[#6b5a48]">${bill.email}</p>
                </div>
            </td>
            <td class="py-3 text-[#6b5a48]">${bill.items.map(i => `${i.name} x${i.quantity}`).join(', ')}</td>
            <td class="py-3 font-semibold text-[#3e2c1b]">${formatCurrency(bill.total)}</td>
            <td class="py-3"><span class="status-badge status-${bill.status}">${bill.status}</span></td>
            <td class="py-3 text-[#6b5a48]">${bill.date}</td>
            <td class="py-3 text-[#6b5a48]">${bill.paymentMethod}</td>
            <td class="py-3">
                <div class="flex gap-2">
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="viewBill('${bill.id}')">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="printBill('${bill.id}')">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function initBillFilters() {
    const statusFilter = document.getElementById('statusFilter');
    const dateFilter = document.getElementById('dateFilter');
    
    if (statusFilter) {
        statusFilter.addEventListener('change', filterBills);
    }
    
    if (dateFilter) {
        dateFilter.addEventListener('change', filterBills);
    }
}

function filterBills() {
    const status = document.getElementById('statusFilter')?.value || 'all';
    const date = document.getElementById('dateFilter')?.value || 'all';
    
    let filtered = [...bills];
    
    if (status !== 'all') {
        filtered = filtered.filter(bill => bill.status === status);
    }
    
    if (date !== 'all') {
        const now = new Date();
        filtered = filtered.filter(bill => {
            const billDate = new Date(bill.date);
            switch(date) {
                case 'today':
                    return billDate.toDateString() === now.toDateString();
                case 'week':
                    const weekAgo = new Date(now.setDate(now.getDate() - 7));
                    return billDate >= weekAgo;
                case 'month':
                    const monthAgo = new Date(now.setMonth(now.getMonth() - 1));
                    return billDate >= monthAgo;
                default:
                    return true;
            }
        });
    }
    
    const tbody = document.getElementById('billsTableBody');
    if (tbody) {
        tbody.innerHTML = filtered.map(bill => `
            <tr class="border-b border-[#f0e9e0]">
                <td class="py-3 font-medium text-[#3e2c1b]">#${bill.id}</td>
                <td class="py-3">
                    <div>
                        <p class="font-medium text-[#3e2c1b]">${bill.customer}</p>
                        <p class="text-xs text-[#6b5a48]">${bill.email}</p>
                    </div>
                </td>
                <td class="py-3 text-[#6b5a48]">${bill.items.map(i => `${i.name} x${i.quantity}`).join(', ')}</td>
                <td class="py-3 font-semibold text-[#3e2c1b]">${formatCurrency(bill.total)}</td>
                <td class="py-3"><span class="status-badge status-${bill.status}">${bill.status}</span></td>
                <td class="py-3 text-[#6b5a48]">${bill.date}</td>
                <td class="py-3 text-[#6b5a48]">${bill.paymentMethod}</td>
                <td class="py-3">
                    <div class="flex gap-2">
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="viewBill('${bill.id}')">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="printBill('${bill.id}')">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
}

function viewBill(billId) {
    const bill = bills.find(b => b.id === billId);
    if (bill) {
        const modal = document.getElementById('billModal');
        const details = document.getElementById('billDetails');
        
        if (modal && details) {
            details.innerHTML = `
                <div class="space-y-3">
                    <p><span class="font-semibold">Bill ID:</span> ${bill.id}</p>
                    <p><span class="font-semibold">Customer:</span> ${bill.customer}</p>
                    <p><span class="font-semibold">Email:</span> ${bill.email}</p>
                    <p><span class="font-semibold">Items:</span></p>
                    <ul class="list-disc pl-5">
                        ${bill.items.map(i => `<li>${i.name} x${i.quantity} - ${formatCurrency(i.price * i.quantity)}</li>`).join('')}
                    </ul>
                    <p><span class="font-semibold">Total:</span> ${formatCurrency(bill.total)}</p>
                    <p><span class="font-semibold">Status:</span> ${bill.status}</p>
                    <p><span class="font-semibold">Date:</span> ${bill.date}</p>
                    <p><span class="font-semibold">Payment:</span> ${bill.paymentMethod}</p>
                </div>
            `;
            openModal('billModal');
        }
    }
}

function printBill(billId) {
    const bill = bills.find(b => b.id === billId);
    if (bill) {
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
                <head>
                    <title>Bill ${bill.id}</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 40px; }
                        h1 { color: #3e2c1b; }
                        .bill-header { margin-bottom: 30px; }
                        .items { width: 100%; border-collapse: collapse; }
                        .items th, .items td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                        .total { margin-top: 20px; font-size: 18px; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <h1>CafeDash - Invoice</h1>
                    <div class="bill-header">
                        <p><strong>Bill ID:</strong> ${bill.id}</p>
                        <p><strong>Customer:</strong> ${bill.customer}</p>
                        <p><strong>Date:</strong> ${bill.date}</p>
                    </div>
                    <table class="items">
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                        ${bill.items.map(i => `
                            <tr>
                                <td>${i.name}</td>
                                <td>${i.quantity}</td>
                                <td>${formatCurrency(i.price)}</td>
                                <td>${formatCurrency(i.price * i.quantity)}</td>
                            </tr>
                        `).join('')}
                    </table>
                    <div class="total">
                        <p>Total: ${formatCurrency(bill.total)}</p>
                        <p>Payment Method: ${bill.paymentMethod}</p>
                    </div>
                </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
    }
}

function exportBills() {
    const exportData = bills.map(bill => ({
        'Bill ID': bill.id,
        'Customer': bill.customer,
        'Email': bill.email,
        'Items': bill.items.map(i => `${i.name} x${i.quantity}`).join(', '),
        'Total': bill.total,
        'Status': bill.status,
        'Date': bill.date,
        'Payment Method': bill.paymentMethod
    }));
    
    exportToCSV(exportData, 'bills_export.csv');
    showNotification('Bills exported successfully!');
}