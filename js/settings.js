// Settings specific JavaScript

document.addEventListener('DOMContentLoaded', () => {
    loadSettings();
});

function loadSettings() {
    // Load saved settings from localStorage or API
    const settings = JSON.parse(localStorage.getItem('cafedash_settings')) || {
        restaurantName: 'CafeDash Restaurant',
        email: 'contact@cafedash.com',
        phone: '+1 234 567 890',
        address: '123 Main Street, City, State 12345',
        timezone: 'Eastern Time (ET)',
        openingTime: '09:00',
        closingTime: '22:00',
        taxRate: 10,
        serviceCharge: 5
    };
    
    // Populate form fields
    const form = document.querySelector('#generalSettings form');
    if (form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            const name = input.previousElementSibling?.textContent?.toLowerCase().replace(' ', '_');
            if (settings[name]) {
                input.value = settings[name];
            }
        });
    }
}

function switchSettingTab(tabName) {
    // Hide all settings tabs
    document.querySelectorAll('[id$="Settings"]').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    // Show selected tab
    const selectedTab = document.getElementById(tabName + 'Settings');
    if (selectedTab) {
        selectedTab.classList.remove('hidden');
    }
    
    // Update tab buttons
    document.querySelectorAll('.border-b button').forEach(btn => {
        btn.classList.remove('text-[#3e2c1b]', 'font-semibold', 'border-b-2', 'border-[#b48c5c]');
        btn.classList.add('text-[#6b5a48]');
    });
    
    event.target.classList.add('text-[#3e2c1b]', 'font-semibold', 'border-b-2', 'border-[#b48c5c]');
    event.target.classList.remove('text-[#6b5a48]');
}

// Save settings
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const settings = {};
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            const label = input.previousElementSibling?.textContent;
            if (label) {
                const key = label.toLowerCase().replace(' ', '_');
                settings[key] = input.value;
            }
        });
        
        localStorage.setItem('cafedash_settings', JSON.stringify(settings));
        showNotification('Settings saved successfully!');
    });
});