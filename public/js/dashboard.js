// Dashboard functionality
let customersTable;

document.addEventListener('DOMContentLoaded', async () => {
    try {
        // Hide admin only elements if not admin
        const user = getUser();
        if (user.role !== 'admin') {
            document.querySelectorAll('.admin-only').forEach(el => {
                el.style.display = 'none';
            });
        }

        // Load dashboard stats
        await loadStats();
        
        // Initialize customers table
        await loadCustomersTable();
        
        // Auto-refresh stats every 30 seconds
        setInterval(loadStats, 30000);
    } catch (error) {
        console.error('Dashboard error:', error);
        alert('Error loading dashboard');
    }
});

async function loadStats() {
    try {
        const stats = await apiCall('dashboard/stats');
        
        document.getElementById('totalCustomers').textContent = stats.total_customers;
        document.getElementById('missingPayments').textContent = stats.total_missing_payments;
        document.getElementById('totalDue').textContent = formatCurrency(stats.total_amount_due || 0);
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

async function loadCustomersTable() {
    try {
        const response = await apiCall('customers');
        
        // Handle both old array format and new object format
        const customers = Array.isArray(response) ? response : response.customers || [];
        const totalDueFromApi = !Array.isArray(response) ? response.total_due : null;
        
        // Destroy existing table if it exists
        if (customersTable) {
            customersTable.destroy();
        }

        const tbody = document.querySelector('#customersTable tbody');
        tbody.innerHTML = '';

        let totalDue = totalDueFromApi || 0;

        customers.forEach(customer => {
            const row = document.createElement('tr');
            row.className = getRowClass(customer);
            
            if (!totalDueFromApi) {
                totalDue += customer.amount_due || 0;
            }
            
            // Add indicator dot
            let indicator = customer.amount_due > 0 ? 
                '<span style="display: inline-block; width: 10px; height: 10px; background: #667eea; border-radius: 50%; margin-right: 8px;"></span>' :
                '<span style="display: inline-block; width: 10px; height: 10px; background: #28a745; border-radius: 50%; margin-right: 8px;"></span>';
            
            row.innerHTML = `
                <td><strong>${indicator}${customer.name}</strong></td>
                <td>${customer.account_number || 'N/A'}</td>
                <td>${customer.phone || 'N/A'}</td>
                <td><span class="badge bg-info">${customer.device_count}</span></td>
                <td>${customer.customer_status_name ? '<span class="badge" style="background-color: #667eea">' + customer.customer_status_name + '</span>' : '<span class="text-muted">N/A</span>'}</td>
                <td><strong>${customer.payment_due_days || 'N/A'}</strong></td>
                <td>${customer.amount_due > 0 ? '<span class="badge bg-danger">' + formatCurrency(customer.amount_due) + '</span>' : '<span class="badge bg-success">Paid</span>'}</td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="viewCustomerDetails(${customer.id})">
                        <i class="fas fa-eye"></i> View
                    </button>
                </td>
            `;
            
            tbody.appendChild(row);
        });

        document.getElementById('totalDue').textContent = formatCurrency(totalDue);

        // Initialize DataTable
        customersTable = $('#customersTable').DataTable({
            paging: true,
            pageLength: 10,
            searching: true,
            ordering: true,
            info: true
        });
    } catch (error) {
        console.error('Error loading customers table:', error);
    }
}

async function viewCustomerDetails(customerId) {
    try {
        const customer = await apiCall(`customers/${customerId}`);
        
        const detailsHtml = `
            <div class="row mb-3">
                <div class="col-md-6">
                    <h6>Customer Information</h6>
                    <p><strong>Name:</strong> ${customer.name}</p>
                    <p><strong>Account #:</strong> ${customer.account_number || 'N/A'}</p>
                    <p><strong>Phone:</strong> ${customer.phone || 'N/A'}</p>
                    <p><strong>Email:</strong> ${customer.email || 'N/A'}</p>
                </div>
                <div class="col-md-6">
                    <h6>Address</h6>
                    <p><strong>City:</strong> ${customer.city || 'N/A'}</p>
                    <p><strong>Postal Code:</strong> ${customer.postal_code || 'N/A'}</p>
                    <p><strong>Address:</strong> ${customer.address || 'N/A'}</p>
                </div>
            </div>

            <h6 class="mt-4">Devices (${customer.devices.length})</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Device Name</th>
                            <th>Type</th>
                            <th>MAC Address</th>
                            <th>Contract Start</th>
                            <th>Payment Due Day</th>
                            <th>Monthly Amount</th>
                            <th>Expected</th>
                            <th>Paid</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${customer.devices.map(device => `
                            <tr>
                                <td>${device.device_name}</td>
                                <td>${device.device_type || 'N/A'}</td>
                                <td>${device.mac_address || 'N/A'}</td>
                                <td>${device.contract_start_date ? formatDate(device.contract_start_date) : 'N/A'}</td>
                                <td>${device.payment_due_day || 'N/A'}</td>
                                <td>${formatCurrency(device.monthly_amount)}</td>
                                <td>${formatCurrency(device.expected_amount || 0)}</td>
                                <td>${formatCurrency(device.total_paid || 0)}</td>
                                <td><strong class="${device.amount_due > 0 ? 'text-danger' : 'text-success'}">${formatCurrency(device.amount_due || 0)}</strong></td>
                                <td><span class="badge" style="background-color: ${device.color_code || '#667eea'}">${device.status_name}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewPaymentHistory(${device.id})" data-bs-toggle="tooltip" title="View Payment History">
                                        <i class="fas fa-receipt"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="showChangeStatusModal(${device.id}, '${device.device_name}')" data-bs-toggle="tooltip" title="Change Device Status">
                                        <i class="fas fa-tag"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <button class="btn btn-success btn-sm" onclick="addDeviceForm(${customer.id})">
                    <i class="fas fa-plus"></i> Add Device
                </button>
                <button class="btn btn-danger btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        `;
        
        document.getElementById('customerDetails').innerHTML = detailsHtml;
        
        // Store the HTML so we can restore it after viewing payment history
        window.currentCustomerDetailsHtml = detailsHtml;
        
        // Initialize Bootstrap tooltips for action buttons
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        new bootstrap.Modal(document.getElementById('customerModal')).show();
    } catch (error) {
        console.error('Error loading customer details:', error);
        alert('Error loading customer details');
    }
}

async function viewPaymentHistory(deviceId) {
    try {
        const payments = await apiCall(`devices/${deviceId}/payments`);
        
        const historyHtml = `
            <button class="btn btn-secondary btn-sm mb-3" onclick="restoreCustomerDetails()">
                <i class="fas fa-arrow-left"></i> Back to Customer Details
            </button>
            <h6>Payment History</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${payments.map(payment => `
                            <tr>
                                <td>${formatDate(payment.payment_date)}</td>
                                <td>${formatCurrency(payment.amount)}</td>
                                <td>${payment.payment_method}</td>
                                <td>${payment.reference_number || 'N/A'}</td>
                                <td>${payment.full_name || 'N/A'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ${payments.length === 0 ? '<p class="text-muted">No payments recorded</p>' : ''}
        `;
        
        document.getElementById('customerDetails').innerHTML = historyHtml;
    } catch (error) {
        console.error('Error loading payment history:', error);
        alert('Error loading payment history');
    }
}

function restoreCustomerDetails() {
    if (window.currentCustomerDetailsHtml) {
        document.getElementById('customerDetails').innerHTML = window.currentCustomerDetailsHtml;
    }
}

async function changeDeviceStatus(deviceId, deviceName) {
    // Redirect to the new modal-based approach
    await showChangeStatusModal(deviceId, deviceName);
}

async function showChangeStatusModal(deviceId, deviceName) {
    try {
        // Load statuses if not already loaded
        if (!window.deviceStatuses || window.deviceStatuses.length === 0) {
            try {
                const statuses = await apiCall('statuses');
                window.deviceStatuses = statuses;
                const statusOptions = statuses.map(s => `<option value="${s.id}">${s.status_name}</option>`).join('');
                document.getElementById('changeStatusSelect').innerHTML = statusOptions;
            } catch (error) {
                console.warn('Error loading statuses, using fallback');
                const fallbackStatuses = [
                    {id: 1, status_name: 'Active'},
                    {id: 2, status_name: 'Suspended'},
                    {id: 3, status_name: 'Terminated'}
                ];
                const statusOptions = fallbackStatuses.map(s => `<option value="${s.id}">${s.status_name}</option>`).join('');
                document.getElementById('changeStatusSelect').innerHTML = statusOptions;
            }
        } else {
            // Statuses already loaded, just populate the dropdown
            const statusOptions = window.deviceStatuses.map(s => `<option value="${s.id}">${s.status_name}</option>`).join('');
            document.getElementById('changeStatusSelect').innerHTML = statusOptions;
        }
        
        document.getElementById('changeStatusDeviceId').value = deviceId;
        document.getElementById('changeStatusDeviceName').textContent = deviceName;
        document.getElementById('changeStatusComment').value = '';  // Clear previous comment
        new bootstrap.Modal(document.getElementById('changeStatusModal')).show();
    } catch (error) {
        alert('Error loading status modal: ' + error.message);
    }
}

async function submitChangeStatus() {
    try {
        const deviceId = document.getElementById('changeStatusDeviceId').value;
        const newStatusId = document.getElementById('changeStatusSelect').value;
        const comment = document.getElementById('changeStatusComment').value;
        
        if (!newStatusId) {
            alert('Please select a new status');
            return;
        }
        
        const statusText = document.getElementById('changeStatusSelect').options[document.getElementById('changeStatusSelect').selectedIndex].text;
        if (!confirm(`Change device status to "${statusText}"${comment ? ' with comment: "' + comment + '"' : ''}?`)) return;

        await apiCall(`devices/${deviceId}/status`, {
            method: 'PUT',
            body: JSON.stringify({
                new_status_id: newStatusId,
                comment: comment
            })
        });
        
        alert('Device status updated successfully');
        
        // Hide change status modal
        const changeStatusModal = bootstrap.Modal.getInstance(document.getElementById('changeStatusModal'));
        if (changeStatusModal) {
            changeStatusModal.hide();
        }
        
        // Small delay to ensure modal transitions, then refresh customer details
        setTimeout(async () => {
            if (window.currentViewingCustomerId) {
                await viewCustomerDetails(window.currentViewingCustomerId);
            } else {
                loadCustomersTable();
            }
        }, 350);
    } catch (error) {
        alert('Error updating device status: ' + error.message);
    }
}

async function addDeviceForm(customerId) {
    try {
        // Store the current customer ID so we can refresh after adding
        window.currentViewingCustomerId = customerId;
        
        // Load statuses if not already loaded
        if (!window.deviceStatuses || window.deviceStatuses.length === 0) {
            try {
                const statuses = await apiCall('statuses');
                window.deviceStatuses = statuses;
                const statusSelect = document.getElementById('deviceStatus');
                statusSelect.innerHTML = '<option value="">Select Status...</option>';
                statuses.forEach(status => {
                    const option = document.createElement('option');
                    option.value = status.id;
                    option.textContent = status.status_name;
                    statusSelect.appendChild(option);
                });
            } catch (error) {
                console.warn('Error loading statuses:', error);
                // Fallback: populate with common statuses manually
                const statusSelect = document.getElementById('deviceStatus');
                statusSelect.innerHTML = '<option value="">Select Status...</option>';
                const fallbackStatuses = [
                    {id: 1, status_name: 'Active'},
                    {id: 2, status_name: 'Suspended'},
                    {id: 3, status_name: 'Terminated'}
                ];
                fallbackStatuses.forEach(status => {
                    const option = document.createElement('option');
                    option.value = status.id;
                    option.textContent = status.status_name;
                    statusSelect.appendChild(option);
                });
            }
        }
        
        document.getElementById('deviceCustomerId').value = customerId;
        document.getElementById('addDeviceForm').reset();
        document.getElementById('contractStartDate').valueAsDate = new Date();
        new bootstrap.Modal(document.getElementById('addDeviceModal')).show();
    } catch (error) {
        alert('Error loading form: ' + error.message);
    }
}

async function submitAddDevice() {
    try {
        const customerId = document.getElementById('deviceCustomerId').value;
        const deviceName = document.getElementById('deviceName').value;
        const deviceType = document.getElementById('deviceType').value || 'internet';
        const macAddress = document.getElementById('macAddress').value || null;
        const monthlyAmount = document.getElementById('monthlyAmount').value;
        const paymentDueDay = document.getElementById('paymentDueDay').value;
        const statusId = document.getElementById('deviceStatus').value;
        const contractStartDate = document.getElementById('contractStartDate').value;
        const contractEndDate = document.getElementById('contractEndDate').value || null;
        
        if (!deviceName || !monthlyAmount || !paymentDueDay || !statusId) {
            alert('Please fill in all required fields (marked with *)');
            return;
        }
        
        const formattedAmount = parseFloat(monthlyAmount).toLocaleString('en-ZA', {minimumFractionDigits: 2});
        if (!confirm(`Add device "${deviceName}"?\nMonthly Amount: R${formattedAmount}\nPayment Due Day: ${paymentDueDay}\nStatus: ${document.getElementById('deviceStatus').options[document.getElementById('deviceStatus').selectedIndex].text}`)) return;

        await apiCall('devices', {
            method: 'POST',
            body: JSON.stringify({
                customer_id: customerId,
                device_name: deviceName,
                device_type: deviceType,
                mac_address: macAddress,
                monthly_amount: parseFloat(monthlyAmount),
                payment_due_day: parseInt(paymentDueDay),
                status_id: parseInt(statusId),
                contract_start_date: contractStartDate,
                contract_end_date: contractEndDate
            })
        });
        
        alert('Device added successfully');
        bootstrap.Modal.getInstance(document.getElementById('addDeviceModal')).hide();
        
        // Refresh the currently viewed customer details if available
        if (window.currentViewingCustomerId) {
            viewCustomerDetails(window.currentViewingCustomerId);
        } else {
            loadCustomersTable();
        }
    } catch (error) {
        alert('Error adding device: ' + error.message);
    }
}
