// Shop page interactions
(function(){
  document.addEventListener('DOMContentLoaded', function(){
    // Smooth scroll for internal anchors
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    function showSuccessMessage(msg){
      const container = document.querySelector('.container');
      if (!container) return;
      const div = document.createElement('div');
      div.className = 'success-message';
      div.textContent = msg.replace(/^\s*/, '');
      container.insertBefore(div, container.firstChild);
      setTimeout(() => { div.style.opacity = '0'; setTimeout(()=>div.remove(),300); }, 5000);
    }

    document.querySelectorAll('.add-to-cart').forEach(button => {
      button.addEventListener('click', function(){
        const productName = this.closest('.product-card').querySelector('h3').textContent;
        showSuccessMessage(`${productName} added to cart!`);
        const originalText = this.textContent;
        this.textContent = 'Added!';
        this.style.backgroundColor = '#28a745';
        setTimeout(() => { this.textContent = originalText; this.style.backgroundColor = '#d4af37'; }, 1500);
      });
    });

    // Optional: simple cart counter simulation on nav
    let cartCount = 0;
    document.querySelectorAll('.add-to-cart').forEach(button => {
      button.addEventListener('click', function(){ cartCount++; updateCartDisplay(); });
    });
    function updateCartDisplay(){
      const cartBtn = document.querySelector('.cart-btn');
      if (cartBtn && cartCount > 0){ cartBtn.innerHTML = `🛒 Cart (${cartCount})`; }
    }
  });
})();
