// Scroll Progress Indicator
const scrollProgress = document.getElementById('scrollProgress');

function updateScrollProgress() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const scrollPercentage = (scrollTop / scrollHeight) * 100;
    
    if (scrollProgress) {
        scrollProgress.style.width = scrollPercentage + '%';
    }
}

// Scroll animations for elements
function animateOnScroll() {
    const elements = document.querySelectorAll('.feature, .product-card, .section-title, .section-subtitle, .contact-form, .contact-info, .info-item, .value-card, .story-text, .cart-item, .form-group');
    
    elements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        const elementVisible = 150;
        
        if (elementTop < window.innerHeight - elementVisible) {
            element.classList.add('scroll-animate');
        }
    });
}

// Header background on scroll (for all pages)
function updateHeaderBackground() {
    const header = document.querySelector('.header');
    if (header) {
        if (window.scrollY > 100) {
            header.style.backgroundColor = 'rgba(0, 0, 0, 0.95)';
        } else {
            header.style.backgroundColor = 'rgba(0, 0, 0, 0.9)';
        }
    }
}

// Throttled scroll handler for performance
let scrollTimeout;
function handleScroll() {
    if (!scrollTimeout) {
        scrollTimeout = setTimeout(function() {
            updateScrollProgress();
            animateOnScroll();
            updateHeaderBackground();
            scrollTimeout = null;
        }, 10);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    animateOnScroll();
    updateScrollProgress();
    updateHeaderBackground();
});

// Add scroll event listener
window.addEventListener('scroll', handleScroll);