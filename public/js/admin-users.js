// Admin users management
let usersTable;
let allUsers = [];

document.addEventListener('DOMContentLoaded', async () => {
    try {
        // Check if user is admin
        const user = getUser();
        if (user.role !== 'admin') {
            alert('Access denied. Admin only.');
            window.location.href = '../dashboard.html';
        }
        
        await loadUsers();
        await loadSessions();
    } catch (error) {
        console.error('Error loading admin page:', error);
        alert('Error loading page');
    }
});

async function loadUsers() {
    try {
        const users = await apiCall('admin/users');
        allUsers = users;
        
        if (usersTable) {
            usersTable.destroy();
        }

        const tbody = document.querySelector('#usersTable tbody');
        tbody.innerHTML = '';

        users.forEach(user => {
            const row = document.createElement('tr');
            
            const isBlocked = parseInt(user.is_blocked) === 1;
            const isActive = parseInt(user.is_active) === 1;
            
            const statusBadge = isBlocked ? 
                '<span class="badge bg-danger">Blocked</span>' : 
                (isActive ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>');
            
            row.innerHTML = `
                <td><strong>${user.username}</strong></td>
                <td>${user.full_name}</td>
                <td>${user.email}</td>
                <td><span class="badge bg-info">${user.role}</span></td>
                <td>${statusBadge}</td>
                <td>${user.last_login ? new Date(user.last_login).toLocaleString() : 'Never'}</td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick="editUser(${user.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-${isBlocked ? 'success' : 'danger'}" onclick="toggleBlockUser(${user.id}, ${isBlocked ? 0 : 1})">
                        <i class="fas fa-${isBlocked ? 'unlock' : 'lock'}"></i>
                    </button>
                    ${getUser().id !== user.id ? `<button class="btn btn-sm btn-danger" onclick="deleteUser(${user.id}, '${user.username}')"><i class="fas fa-trash"></i></button>` : ''}
                </td>
            `;
            
            tbody.appendChild(row);
        });

        usersTable = $('#usersTable').DataTable({
            paging: true,
            searching: true,
            ordering: true
        });
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

async function loadSessions() {
    try {
        const sessions = await apiCall('admin/sessions');
        
        const tbody = document.getElementById('sessionsTable');
        tbody.innerHTML = '';

        sessions.forEach(session => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${session.full_name}</td>
                <td>${session.email}</td>
                <td>${session.ip_address}</td>
                <td>${new Date(session.login_time).toLocaleString()}</td>
                <td>${new Date(session.last_activity).toLocaleString()}</td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading sessions:', error);
    }
}

function showAddUserForm() {
    document.getElementById('addUserForm').reset();
    new bootstrap.Modal(document.getElementById('addUserModal')).show();
}

async function addUser() {
    try {
        const username = document.getElementById('username').value;
        const fullName = document.getElementById('fullName').value;
        
        if (!confirm(`Add new user "${username}" (${fullName})?`)) return;
        
        const data = {
            username: username,
            password: document.getElementById('password').value,
            full_name: fullName,
            email: document.getElementById('email').value,
            role: document.getElementById('role').value
        };

        await apiCall('admin/users', {
            method: 'POST',
            body: JSON.stringify(data)
        });

        alert('User added successfully');
        bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
        loadUsers();
    } catch (error) {
        alert('Error adding user: ' + error.message);
    }
}

async function editUser(userId) {
    try {
        const user = allUsers.find(u => parseInt(u.id) === parseInt(userId));
        if (!user) {
            alert('User not found');
            return;
        }

        // Populate the edit form
        document.getElementById('editUserId').value = user.id;
        document.getElementById('editUsername').value = user.username;
        document.getElementById('editFullName').value = user.full_name;
        document.getElementById('editEmail').value = user.email;
        document.getElementById('editRole').value = user.role;
        document.getElementById('editStatus').value = parseInt(user.is_active) ? 1 : 0;

        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    } catch (error) {
        alert('Error loading user: ' + error.message);
    }
}

async function saveEditUser() {
    try {
        const userId = document.getElementById('editUserId').value;
        const fullName = document.getElementById('editFullName').value;
        
        if (!confirm(`Save changes for user "${fullName}"?`)) return;
        
        const data = {
            full_name: fullName,
            email: document.getElementById('editEmail').value,
            role: document.getElementById('editRole').value,
            is_active: parseInt(document.getElementById('editStatus').value)
        };

        await apiCall(`admin/users/${userId}`, {
            method: 'PUT',
            body: JSON.stringify(data)
        });

        alert('User updated successfully');
        bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
        loadUsers();
    } catch (error) {
        alert('Error updating user: ' + error.message);
    }
}

async function deleteUser(userId, username) {
    if (!confirm(`Are you sure you want to delete user "${username}"?`)) return;

    try {
        await apiCall(`admin/users/${userId}`, {
            method: 'DELETE'
        });

        alert('User deleted successfully');
        loadUsers();
    } catch (error) {
        alert('Error deleting user: ' + error.message);
    }
}

async function toggleBlockUser(userId, shouldBlock) {
    const action = shouldBlock ? 'block' : 'unblock';
    if (!confirm(`Are you sure you want to ${action} this user?`)) return;
    
    try {
        await apiCall(`admin/users/${userId}/block`, {
            method: 'POST',
            body: JSON.stringify({ is_blocked: shouldBlock })
        });

        alert('User ' + (shouldBlock ? 'blocked' : 'unblocked') + ' successfully');
        loadUsers();
    } catch (error) {
        alert('Error updating user: ' + error.message);
    }
}
