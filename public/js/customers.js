// Customers page functionality
let customersTable;

console.log('customers.js loaded');

document.addEventListener('DOMContentLoaded', async () => {
    try {
        console.log('DOMContentLoaded event fired');
        await loadCustomersTable();
    } catch (error) {
        console.error('Customers page error:', error);
        alert('Error loading customers');
    }
});

async function loadCustomersTable() {
    try {
        console.log('Loading customers...');
        const response = await apiCall('customers');
        
        console.log('API Response:', response);
        console.log('Response type:', typeof response);
        console.log('Response is array?', Array.isArray(response));
        
        // Handle both old array format and new object format
        let customers = [];
        if (Array.isArray(response)) {
            customers = response;
            console.log('Response is array - using directly');
        } else if (response && response.customers) {
            customers = response.customers;
            console.log('Response has customers property - using that');
        } else {
            customers = [];
            console.log('Response is neither array nor has customers property');
        }
        
        console.log('Customers array length:', customers.length);
        console.log('First customer:', customers[0]);
        
        if (customersTable) {
            customersTable.destroy();
        }

        const tbody = document.querySelector('#customersTable tbody');
        if (!tbody) {
            console.error('Could not find table body element');
            return;
        }
        
        tbody.innerHTML = '';

        if (!customers || customers.length === 0) {
            console.log('No customers found - showing empty message');
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">No customers found</td></tr>';
        } else {
            console.log('Rendering ' + customers.length + ' customers');
            customers.forEach((customer, index) => {
                if (index < 3) {
                    console.log('Customer ' + index + ':', customer.name, 'Amount due:', customer.amount_due);
                }
                const row = document.createElement('tr');
                row.className = getRowClass(customer);
                
                // Add indicator dot
                let indicator = customer.amount_due > 0 ? 
                    '<span style="display: inline-block; width: 10px; height: 10px; background: #667eea; border-radius: 50%; margin-right: 8px;"></span>' :
                    '<span style="display: inline-block; width: 10px; height: 10px; background: #28a745; border-radius: 50%; margin-right: 8px;"></span>';
                
                row.innerHTML = `
                    <td><strong>${indicator}${customer.name}</strong></td>
                    <td>${customer.account_number || 'N/A'}</td>
                    <td>${customer.phone || 'N/A'}</td>
                    <td>${customer.email || 'N/A'}</td>
                    <td><span class="badge bg-info">${customer.device_count}</span></td>
                    <td>${customer.customer_status_name ? '<span class="badge" style="background-color: #667eea">' + customer.customer_status_name + '</span>' : '<span class="text-muted">N/A</span>'}</td>
                    <td><strong>${customer.payment_due_days}</strong></td>
                    <td>${customer.amount_due > 0 ? '<span class="badge bg-danger">' + formatCurrency(customer.amount_due) + '</span>' : '<span class="badge bg-success">Paid</span>'}</td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="viewCustomerDetails(${customer.id})" title="View Details">
                            <i class="fas fa-eye"></i> View
                        </button>
                        <button class="btn btn-sm btn-warning" onclick="showEditCustomerForm(${customer.id})" title="Edit Customer">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                    </td>
                `;
                
                tbody.appendChild(row);
            });
            
            console.log('Rows added to table: ' + tbody.querySelectorAll('tr').length);

            customersTable = $('#customersTable').DataTable({
                paging: true,
                pageLength: 15,
                searching: true,
                ordering: true,
                info: true
            });
        }
        
        // Hide loading indicator
        const loadingIndicator = document.getElementById('loadingIndicator');
        if (loadingIndicator) {
            loadingIndicator.style.display = 'none';
        }
        
        console.log('Customers table loaded successfully');
    } catch (error) {
        console.error('Error loading customers table:', error);
        const loadingIndicator = document.getElementById('loadingIndicator');
        if (loadingIndicator) {
            loadingIndicator.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error loading customers: ' + error.message;
            loadingIndicator.className = 'alert alert-danger';
        }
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
                                    <button class="btn btn-sm btn-info" 
                                            data-bs-toggle="tooltip" 
                                            title="View Payment History" 
                                            onclick="viewPaymentHistory(${device.id})"
                                            style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">
                                        <i class="fas fa-receipt"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" 
                                            data-bs-toggle="tooltip" 
                                            title="Change Device Status" 
                                            onclick="showChangeStatusModal(${device.id}, '${device.device_name}')"
                                            style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">
                                        <i class="fas fa-tag"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" 
                                            data-bs-toggle="tooltip" 
                                            title="Delete Device" 
                                            onclick="removeDevice(${device.id}, '${device.device_name}')"
                                            style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">
                                        <i class="fas fa-trash"></i>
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
        
        // Initialize Bootstrap tooltips for the action buttons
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
        // Re-initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

async function removeDevice(deviceId, deviceName) {
    if (!confirm(`Delete device "${deviceName}"? This action cannot be undone.`)) return;

    try {
        await apiCall(`devices/${deviceId}`, {
            method: 'DELETE'
        });
        
        alert('Device removed successfully');
        
        // Refresh the currently viewed customer details if available
        if (window.currentViewingCustomerId) {
            viewCustomerDetails(window.currentViewingCustomerId);
        } else {
            loadCustomersTable();
        }
    } catch (error) {
        alert('Error removing device: ' + error.message);
    }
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

function showAddCustomerForm() {
    document.getElementById('addCustomerForm').reset();
    new bootstrap.Modal(document.getElementById('addCustomerModal')).show();
}

async function submitAddCustomer() {
    try {
        const name = document.getElementById('customerName').value;
        const account_number = document.getElementById('accountNumber').value;
        const phone = document.getElementById('customerPhone').value;
        const email = document.getElementById('customerEmail').value;
        const address = document.getElementById('customerAddress').value;
        const city = document.getElementById('customerCity').value;
        const postal_code = document.getElementById('customerPostalCode').value;
        
        if (!name) {
            alert('Customer name is required');
            return;
        }
        
        if (!confirm(`Add customer "${name}"?`)) return;
        
        await apiCall('customers', {
            method: 'POST',
            body: JSON.stringify({
                name,
                account_number,
                phone,
                email,
                address,
                city,
                postal_code
            })
        });
        
        alert('Customer added successfully');
        bootstrap.Modal.getInstance(document.getElementById('addCustomerModal')).hide();
        
        // Reload customers table
        loadCustomersTable();
    } catch (error) {
        alert('Error adding customer: ' + error.message);
    }
}

async function showEditCustomerForm(customerId) {
    try {
        const customer = await apiCall(`customers/${customerId}`);
        
        document.getElementById('editCustomerId').value = customer.id;
        document.getElementById('editCustomerName').value = customer.name || '';
        document.getElementById('editAccountNumber').value = customer.account_number || '';
        document.getElementById('editCustomerPhone').value = customer.phone || '';
        document.getElementById('editCustomerEmail').value = customer.email || '';
        document.getElementById('editCustomerAddress').value = customer.address || '';
        document.getElementById('editCustomerCity').value = customer.city || '';
        document.getElementById('editCustomerPostalCode').value = customer.postal_code || '';
        document.getElementById('editCustomerStatus').value = customer.status_id || '';
        
        // Load statuses if not already loaded
        if (!window.customerStatuses || window.customerStatuses.length === 0) {
            try {
                const statuses = await apiCall('statuses');
                window.customerStatuses = statuses;
                const statusSelect = document.getElementById('editCustomerStatus');
                statusSelect.innerHTML = '<option value="">Select Status...</option>';
                statuses.forEach(status => {
                    const option = document.createElement('option');
                    option.value = status.id;
                    option.textContent = status.status_name;
                    statusSelect.appendChild(option);
                });
                statusSelect.value = customer.status_id || '';
            } catch (error) {
                console.warn('Error loading statuses:', error);
                const statusSelect = document.getElementById('editCustomerStatus');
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
                statusSelect.value = customer.status_id || '';
            }
        } else {
            document.getElementById('editCustomerStatus').value = customer.status_id || '';
        }
        
        new bootstrap.Modal(document.getElementById('editCustomerModal')).show();
    } catch (error) {
        alert('Error loading customer: ' + error.message);
    }
}

async function submitEditCustomer() {
    try {
        const customerId = document.getElementById('editCustomerId').value;
        const name = document.getElementById('editCustomerName').value;
        const account_number = document.getElementById('editAccountNumber').value;
        const phone = document.getElementById('editCustomerPhone').value;
        const email = document.getElementById('editCustomerEmail').value;
        const address = document.getElementById('editCustomerAddress').value;
        const city = document.getElementById('editCustomerCity').value;
        const postal_code = document.getElementById('editCustomerPostalCode').value;
        const status_id = document.getElementById('editCustomerStatus').value ? parseInt(document.getElementById('editCustomerStatus').value) : null;
        
        if (!name) {
            alert('Customer name is required');
            return;
        }
        
        if (!confirm(`Save changes to "${name}"?`)) return;
        
        await apiCall(`customers/${customerId}`, {
            method: 'PUT',
            body: JSON.stringify({
                name,
                account_number,
                phone,
                email,
                address,
                city,
                postal_code,
                status_id
            })
        });
        
        alert('Customer updated successfully');
        bootstrap.Modal.getInstance(document.getElementById('editCustomerModal')).hide();
        
        // Reload customers table
        loadCustomersTable();
    } catch (error) {
        alert('Error updating customer: ' + error.message);
    }
}
