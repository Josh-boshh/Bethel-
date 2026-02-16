// Contact page scripts: smooth scroll, form submission, and chat banner
(function(){
  function banner(msg, cls){
    // Prefer placing the banner just above the contact form for visibility
    const form = document.getElementById('contactForm');
    const anchorContainer = form ? form.closest('.contact-form') || form.parentElement : null;
    const container = anchorContainer || document.querySelector('.container');
    if (!container) return;
    const div = document.createElement('div');
    div.className = cls;
    div.textContent = msg;
    // Insert above the form if possible
    if (anchorContainer) {
      anchorContainer.insertBefore(div, anchorContainer.firstChild);
    } else {
      container.insertBefore(div, container.firstChild);
    }
    // Scroll into view so the user sees the banner
    setTimeout(() => {
      const yOffset = -20; // slight offset above
      const rect = div.getBoundingClientRect();
      const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
      const targetY = rect.top + scrollTop + yOffset;
      window.scrollTo({ top: Math.max(targetY, 0), behavior: 'smooth' });
    }, 50);
    // Auto-dismiss after 5s
    setTimeout(() => { div.style.opacity = '0'; setTimeout(()=>div.remove(),300); }, 5000);
  }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    const form = document.getElementById('contactForm');
    if (form){
      form.addEventListener('submit', function(e){
        e.preventDefault();
        const fd = new FormData(form);
        const btn = form.querySelector('button[type="submit"], .send-btn');
        if (btn) { btn.disabled = true; btn.classList.add('disabled'); }
        fetch('../controllers/contact_submit.php', {
          method: 'POST',
          body: fd,
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(async r => {
          const text = await r.text();
          try { return JSON.parse(text); }
          catch(_) { return { success:false, message: text && text.trim() ? text.trim() : 'Unexpected server response.'}; }
        })
        .then(data => {
          if (data && data.success){
            banner("Thank you for your message! We'll get back to you soon.", 'success-message');
            form.reset();
          } else {
            banner((data && data.message) || 'Failed to send message. Please try again.', 'error-message');
          }
        })
        .catch(() => banner('Network error. Please try again later.', 'error-message'))
        .finally(() => { if (btn) { btn.disabled = false; btn.classList.remove('disabled'); } });
      });
    }

    const chatBtn = document.querySelector('.chat-btn');
    if (chatBtn){
      chatBtn.addEventListener('click', function(){
        banner('Chat feature coming soon! For immediate assistance, please contact us at +234 803 251 3668', 'error-message');
      });
    }

    // Field styling
    document.querySelectorAll('input, textarea').forEach(el => {
      el.addEventListener('blur', function(){
        this.style.borderColor = this.value.trim() !== '' ? '#28a745' : (this.hasAttribute('required') ? '#dc3545' : this.style.borderColor);
      });
      el.addEventListener('focus', function(){ this.style.borderColor = '#d4af37'; });
    });
  });
})();
