// Customers page specific JS extracted from admin/customers.php

function viewCustomer(customerId) {
    // Show loading
    document.getElementById('customerDetails').innerHTML = '<div class="centered-loading">Loading...</div>';
    showModal('customerModal');

    // Make AJAX call to get customer details
    fetch(`get_customer.php?id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                document.getElementById('customerDetails').innerHTML = `<div class="alert alert-error">${data.error}</div>`;
                return;
            }

            const customer = data.customer;
            const orders = data.orders;

            // Helper to format amounts in Nigerian Naira
            const formatNaira = (n) => {
                try {
                    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(n) || 0);
                } catch (e) {
                    const num = (Number(n) || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    return `₦${num}`;
                }
            };

            let ordersHtml = '';
            if (orders.length > 0) {
                ordersHtml = `
                    <h3>Order History</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${orders.map(order => `
                                <tr>
                                    <td>#${order.order_id}</td>
                                    <td>${new Date(order.order_date).toLocaleDateString()}</td>
                                    <td><span class="status-badge status-${order.status}">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></td>
                                    <td>${formatNaira(order.total_amount)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            } else {
                ordersHtml = '<h3>Order History</h3><p>No orders yet.</p>';
            }

            document.getElementById('customerDetails').innerHTML = `
                <div class="customer-info-grid">
                    <div>
                        <h3>Customer Information</h3>
                        <p><strong>Name:</strong> ${customer.first_name} ${customer.last_name}</p>
                        <p><strong>Email:</strong> ${customer.email}</p>
                        <p><strong>Phone:</strong> ${customer.phone_number || 'Not provided'}</p>
                        <p><strong>Status:</strong> <span class="status-badge status-${customer.status}">${customer.status.charAt(0).toUpperCase() + customer.status.slice(1)}</span></p>
                        <p><strong>Joined:</strong> ${new Date(customer.created_at).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <h3>Address</h3>
                        <p>${customer.address || 'No address provided'}</p>
                        ${customer.city ? `<p>${customer.city}, ${customer.state || ''} ${customer.zip_code || ''}</p>` : ''}
                        ${customer.country ? `<p>${customer.country}</p>` : ''}
                    </div>
                </div>
                ${ordersHtml}
            `;
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('customerDetails').innerHTML = '<div class="alert alert-error">Error loading customer details</div>';
        });
}

function filterByStatus() {
    const statusFilter = document.getElementById('statusFilter').value;
    const table = document.getElementById('customersTable');
    const rows = table.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const statusSelect = row.querySelector('.status-select');
        const selectedStatus = statusSelect.value;

        if (!statusFilter || selectedStatus === statusFilter) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function filterByOrders() {
    const orderFilter = document.getElementById('orderFilter').value;
    const table = document.getElementById('customersTable');
    const rows = table.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const orderCount = parseInt(row.cells[2].querySelector('.order-count').textContent);

        if (!orderFilter || 
            (orderFilter === 'with_orders' && orderCount > 0) ||
            (orderFilter === 'no_orders' && orderCount === 0)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Attach confirm dialog for delete forms (no inline JS)
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('form.confirm-delete-form').forEach(form => {
        form.addEventListener('submit', function(e){
            if (!confirm('Are you sure you want to delete this customer?')) {
                e.preventDefault();
            }
        });
    });
});
