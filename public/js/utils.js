// Common utility functions
const API_URL = 'http://localhost/networkman/api';
const BASE_URL = 'http://localhost/networkman/public';

function getToken() {
    return localStorage.getItem('token');
}

function getUser() {
    const user = localStorage.getItem('user');
    return user ? JSON.parse(user) : null;
}

function isAuthenticated() {
    return !!getToken();
}

function logout() {
    fetch(`${API_URL}/auth.php?action=logout`, {
        method: 'POST',
        headers: {
            'Authorization': `Bearer ${getToken()}`
        }
    }).then(() => {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.href = `${BASE_URL}/login.html`;
    }).catch(() => {
        // Even if logout fails on server, clear local data
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.href = `${BASE_URL}/login.html`;
    });
}

// Check authentication on page load
document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname;
    
    if (!isAuthenticated() && !currentPath.includes('login.html')) {
        window.location.href = `${BASE_URL}/login.html`;
    }
    
    if (isAuthenticated() && currentPath.includes('login.html')) {
        window.location.href = `${BASE_URL}/dashboard.html`;
    }
    
    // Update user info in navbar if element exists
    const userNameEl = document.getElementById('userName');
    if (userNameEl) {
        const user = getUser();
        userNameEl.textContent = user.full_name || user.username;
    }
    
    // Show/hide admin-only menu items based on user role
    const user = getUser();
    const adminOnlyLinks = document.querySelectorAll('.admin-only');
    if (user && user.role === 'admin') {
        adminOnlyLinks.forEach(link => link.style.display = 'flex');
    } else {
        adminOnlyLinks.forEach(link => link.style.display = 'none');
    }
});

// API helper function
async function apiCall(endpoint, options = {}) {
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${getToken()}`
        }
    };
    
    const finalOptions = {
        ...defaultOptions,
        ...options,
        headers: {
            ...defaultOptions.headers,
            ...options.headers
        }
    };
    
    const response = await fetch(`${API_URL}/${endpoint}`, finalOptions);
    
    if (response.status === 401) {
        logout();
        throw new Error('Session expired. Please login again.');
    }
    
    const data = await response.json();
    
    if (!response.ok) {
        throw new Error(data.error || 'API call failed');
    }
    
    return data.data;
}

// Format currency (South African Rand)
function formatCurrency(amount) {
    return 'R' + new Intl.NumberFormat('en-ZA', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

// Format date
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

// Highlight row if payment is due
function getRowClass(row) {
    if (row.amount_due > 0) {
        return 'table-danger';
    }
    return '';
}
