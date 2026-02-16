(function(){
  // Simple toast utility (public site)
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
  function showToast(message, type='success'){
    const container = ensureToastContainer();
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    // Animate in
    requestAnimationFrame(()=> toast.classList.add('show'));
    // Auto dismiss
    setTimeout(()=>{
      toast.classList.remove('show');
      setTimeout(()=> toast.remove(), 300);
    }, 4500);
  }
  window.showToast = showToast;

  // Mobile navigation toggle (used by navbar.php)
  document.addEventListener('DOMContentLoaded', function(){
    const toggle = document.getElementById('mobileNavToggle');
    const panel = document.getElementById('mobileNav');
    const overlay = document.getElementById('mobileNavOverlay');
    const closeBtn = document.getElementById('mobileNavClose');

    function openNav(){
      if (!panel || !overlay || !toggle) return;
      panel.classList.add('show');
      overlay.classList.add('show');
      toggle.setAttribute('aria-expanded','true');
      panel.setAttribute('aria-hidden','false');
      document.body.style.overflow = 'hidden';
    }
    function closeNav(){
      if (!panel || !overlay || !toggle) return;
      panel.classList.remove('show');
      overlay.classList.remove('show');
      toggle.setAttribute('aria-expanded','false');
      panel.setAttribute('aria-hidden','true');
      document.body.style.overflow = '';
    }

    if (toggle && panel && overlay){
      toggle.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation(); openNav(); });
      overlay.addEventListener('click', closeNav);
      if (closeBtn) closeBtn.addEventListener('click', closeNav);
      document.addEventListener('keydown', function(e){ if(e.key==='Escape' && panel.classList.contains('show')) closeNav(); });
    }

    // Upgrade any server-rendered success messages to toasts
    document.querySelectorAll('.alert.alert-success, .success-message').forEach(el => {
      const txt = el.textContent.trim();
      if (txt) { showToast(txt, 'success'); }
      el.parentElement && el.parentElement.removeChild(el);
    });
  });
})();
