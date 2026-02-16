(function(){
  document.addEventListener('DOMContentLoaded', function(){
    const modal = document.getElementById('receiptModal');
    const img = document.getElementById('receiptImage');
    const unsupported = document.getElementById('receiptUnsupported');
    const spinner = document.getElementById('receiptSpinner');

    function openModal(url){
      const isImage = /(\.jpe?g|\.png|\.webp|\.heic|\.heif)(\?.*)?$/i.test(url);
      // reset visuals
      if (spinner) spinner.style.display = 'block';
      if (unsupported) unsupported.style.display = 'none';
      if (img) { img.style.display = 'none'; img.removeAttribute('src'); }

      if (isImage && img){
        img.onload = function(){ if (spinner) spinner.style.display = 'none'; img.style.display = 'block'; };
        img.onerror = function(){ if (spinner) spinner.style.display = 'none'; if (unsupported) unsupported.style.display = 'block'; };
        img.src = url;
      } else {
        if (spinner) spinner.style.display = 'none';
        if (unsupported) unsupported.style.display = 'block';
      }
      if (modal){ modal.style.display = 'block'; }
      document.body.style.overflow = 'hidden';
    }

    function closeModal(){
      if (modal){ modal.style.display = 'none'; }
      document.body.style.overflow = '';
      if (img){ img.removeAttribute('src'); img.onload = null; img.onerror = null; }
      if (spinner) spinner.style.display = 'none';
      if (unsupported) unsupported.style.display = 'none';
    }

    document.querySelectorAll('.receipt-preview').forEach(a => {
      a.addEventListener('click', function(e){
        e.preventDefault();
        const url = this.getAttribute('data-receipt');
        if (url) openModal(url);
      });
    });

    if (modal){ modal.addEventListener('click', function(e){ if (e.target === modal) closeModal(); }); }
    const closeBtn = modal ? modal.querySelector('[data-receipt-close]') : null;
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
  });
})();
