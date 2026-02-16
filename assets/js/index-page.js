// Index page specific functionality
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scrolling for navigation links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    function showSuccessMessage(msg) {
        const container = document.querySelector('.main-content .container') || document.querySelector('.container');
        if (!container) return;
        const div = document.createElement('div');
        div.className = 'success-message';
        div.textContent = msg.replace(/^✅\s*/, '');
        container.insertBefore(div, container.firstChild);
        setTimeout(() => { div.style.opacity = '0'; setTimeout(()=>div.remove(),300); }, 5000);
    }
    function showErrorMessage(msg) {
        const container = document.querySelector('.main-content .container') || document.querySelector('.container');
        if (!container) return;
        const div = document.createElement('div');
        div.className = 'error-message';
        div.textContent = msg.replace(/^❌\s*/, '');
        container.insertBefore(div, container.firstChild);
        setTimeout(() => { div.style.opacity = '0'; setTimeout(()=>div.remove(),300); }, 5000);
    }

    // Logged-in: add to cart via AJAX
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            const originalText = this.textContent;
            this.disabled = true;
            this.textContent = 'Adding...';
            fetch('../controllers/add_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `product_id=${productId}&quantity=1`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccessMessage('✅ ' + data.message);
                    location.reload();
                } else {
                    showErrorMessage('❌ ' + (data.message || 'Unable to add to cart'));
                }
            })
            .catch(() => showErrorMessage('❌ An error occurred while adding to cart'))
            .finally(() => { this.disabled = false; this.textContent = originalText; });
        });
    });

    // Not logged in: prompt and redirect
    document.querySelectorAll('.login-required-btn').forEach(button => {
        button.addEventListener('click', function() {
            showErrorMessage('🔒 Please login to add items to your cart. Redirecting to login...');
            setTimeout(() => { window.location.href = 'login.php'; }, 900);
        });
    });

    // Scroll indicator click functionality
    const scrollIndicator = document.querySelector('.scroll-indicator');
    if (scrollIndicator) {
        scrollIndicator.addEventListener('click', function() {
            const viewportHeight = window.innerHeight;
            const scrollAmount = viewportHeight * 0.8; // Scroll 80% of viewport height
            
            window.scrollTo({
                top: window.scrollY + scrollAmount,
                behavior: 'smooth'
            });
        });
        
        // Add cursor pointer style
        scrollIndicator.style.cursor = 'pointer';
    }

    // Auto-hide notification after 5 seconds
    if (document.getElementById('notification')) {
        setTimeout(closeNotification, 5000);
    }
    
    // Add CSS for slide out animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
});

// Notification functionality
function closeNotification() {
    const notification = document.getElementById('notification');
    if (notification) {
        notification.style.animation = 'slideOut 0.3s ease-out forwards';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}