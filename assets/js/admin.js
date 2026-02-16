// Admin Panel JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Toast utility for admin
    function ensureToastContainer(){
        let c = document.getElementById('toastContainer');
        if (!c){
            c = document.createElement('div');
            c.id = 'toastContainer';
            c.className = 'toast-container';
            document.body.appendChild(c);
        }
        return c;
    }
    window.showToast = function(message, type='success'){
        const container = ensureToastContainer();
        const t = document.createElement('div');
        t.className = `toast toast-${type}`;
        t.textContent = message;
        container.appendChild(t);
        requestAnimationFrame(()=> t.classList.add('show'));
        setTimeout(()=>{ t.classList.remove('show'); setTimeout(()=> t.remove(), 300); }, 4500);
    };
    // Sidebar toggle functionality
    const sidebarToggle = document.getElementById('sidebarToggle');
    const adminSidebar = document.getElementById('adminSidebar');
    let mobileOverlay = document.getElementById('mobileOverlay');
    
    // Debug log
    console.log('Sidebar toggle found:', sidebarToggle);
    console.log('Admin sidebar found:', adminSidebar);
    
    // Ensure mobile overlay exists
    if (!mobileOverlay) {
        mobileOverlay = document.createElement('div');
        mobileOverlay.className = 'mobile-overlay';
        mobileOverlay.id = 'mobileOverlay';
        document.body.appendChild(mobileOverlay);
    }
    // Close sidebar when clicking overlay
    mobileOverlay.addEventListener('click', function() {
        closeSidebar();
    });
    
    let sidebarJustOpened = false;
    if (sidebarToggle && adminSidebar) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Hamburger clicked');
            if (adminSidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    } else {
        console.error('Sidebar toggle or admin sidebar not found');
    }
    
    function openSidebar() {
        console.log('Opening sidebar');
        adminSidebar.classList.add('show');
        sidebarToggle.classList.add('active');
        if (mobileOverlay) {
            mobileOverlay.classList.add('show');
            mobileOverlay.classList.add('opening');
            setTimeout(() => mobileOverlay.classList.remove('opening'), 200);
        }
        document.body.style.overflow = 'hidden'; // Prevent background scroll
        // Guard to prevent immediate close from the same click bubbling
        sidebarJustOpened = true;
        setTimeout(() => { sidebarJustOpened = false; }, 250);
    }
    
    function closeSidebar() {
        console.log('Closing sidebar');
        adminSidebar.classList.remove('show');
        sidebarToggle.classList.remove('active');
        if (mobileOverlay) {
            mobileOverlay.classList.remove('show');
        }
        document.body.style.overflow = ''; // Restore scroll
    }
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeSidebar();
            document.body.style.overflow = '';
            if (mobileOverlay) {
                mobileOverlay.classList.remove('show');
            }
        }
    });
    
    // Close sidebar when clicking on main content on mobile
    const adminContent = document.querySelector('.admin-content');
    if (adminContent) {
        adminContent.addEventListener('click', function(e) {
            // Ignore clicks on header or toggle button
            if (e.target.closest('.admin-header') || e.target.closest('#sidebarToggle')) return;
            if (sidebarJustOpened) return;
            if (window.innerWidth <= 768 && adminSidebar && adminSidebar.classList.contains('show')) {
                closeSidebar();
            }
        });
    }

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && adminSidebar && adminSidebar.classList.contains('show')) {
            closeSidebar();
        }
    });

    // Startup safety reset to avoid stuck states
    (function startupReset() {
        if (window.innerWidth <= 768) {
            if (adminSidebar) adminSidebar.classList.remove('show');
            if (mobileOverlay) mobileOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    })();
    
    // Dropdown menu functionality
    const dropdownToggle = document.querySelector('.dropdown-toggle');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    
    if (dropdownToggle && dropdownMenu) {
        dropdownToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function() {
            dropdownMenu.classList.remove('show');
        });
    }
    
    // Auto-hide alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Convert success alerts to toast, then remove immediately
        if (alert.classList.contains('alert-success')){
            const msg = alert.textContent.trim();
            if (msg) { window.showToast(msg, 'success'); }
            alert.remove();
        } else {
            // Keep existing fade for other alert types
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => { alert.remove(); }, 300);
            }, 5000);
        }
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#e74c3c';
                    isValid = false;
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'error');
            }
        });
    });
    
    // Status form auto-submit (opt-in only)
    const statusForms = document.querySelectorAll('.status-form.js-submit-on-change');
    statusForms.forEach(form => {
        const select = form.querySelector('select');
        if (select) {
            select.addEventListener('change', function() {
                if (confirm('Are you sure you want to update this status?')) {
                    form.submit();
                }
            });
        }
    });
});

// Utility functions
function showAlert(message, type = 'info') {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.textContent = message;
    
    const contentWrapper = document.querySelector('.content-wrapper');
    if (contentWrapper) {
        contentWrapper.insertBefore(alert, contentWrapper.firstChild);
        
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    }
}

function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
    }
}

function closeModal(modalId = null) {
    if (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
        }
    } else {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
        });
    }
}

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
});

// Export functionality
function exportOrders() {
    showAlert('Export functionality will be implemented soon.', 'info');
}

function exportProducts() {
    showAlert('Export functionality will be implemented soon.', 'info');
}

function exportCustomers() {
    showAlert('Export functionality will be implemented soon.', 'info');
}

// Search and filter functionality
function filterTable(tableId, searchValue, columnIndex = 0) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const cellText = row.cells[columnIndex].textContent.toLowerCase();
        const searchTerm = searchValue.toLowerCase();
        
        if (cellText.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Print functionality
function printOrder(orderId) {
    window.open(`print_order.php?id=${orderId}`, '_blank');
}

function printInvoice(orderId) {
    window.open(`print_invoice.php?id=${orderId}`, '_blank');
}

// Load order details into modal
function viewOrder(orderId) {
        const modal = document.getElementById('orderModal');
        const container = document.getElementById('orderDetails');
        if (!modal || !container) return;
        container.innerHTML = '<div style="display:flex;align-items:center;gap:10px;"><div class="spinner"></div><span>Loading order…</span></div>';
        fetch(`get_order.php?id=${encodeURIComponent(orderId)}`, { credentials: 'same-origin' })
            .then(r => r.text())
            .then(html => {
                container.innerHTML = html;
                modal.style.display = 'block';
            })
            .catch(() => {
                container.innerHTML = '<div class="alert alert-error">Failed to load order details. Please check your connection and try again. <button class="btn btn-sm" id="retryViewOrder">Retry</button></div>';
                const retry = document.getElementById('retryViewOrder');
                if (retry) retry.addEventListener('click', function(){ viewOrder(orderId); });
                modal.style.display = 'block';
            });
}