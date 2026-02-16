// Orders page scripts: filter and cancel behavior
(function(){
  function showBanner(msg, type){
    const container = document.querySelector('.orders-container');
    if (!container) return;
    const div = document.createElement('div');
    div.className = type === 'error' ? 'error-message' : 'success-message';
    div.textContent = msg;
    container.insertBefore(div, container.firstChild);
    setTimeout(() => { div.style.opacity = '0'; setTimeout(()=>div.remove(),300); }, 3000);
  }

  // Global filter function used by inline onchange attribute
  window.filterByStatus = function(){
    const filter = document.getElementById('statusFilter');
    if (!filter) return;
    const selected = filter.value;

    // 1) Table layout (current admin/orders.php)
    const table = document.querySelector('.table-container table.data-table');
    if (table){
      table.querySelectorAll('tbody tr').forEach(row => {
        const sel = row.querySelector('.status-form select');
        const current = sel ? sel.value : '';
        row.style.display = (!selected || current === selected) ? '' : 'none';
      });
    }

    // 2) Card layout fallback (older template)
    document.querySelectorAll('.order-card').forEach(card => {
      const orderStatus = card.getAttribute('data-status');
      card.style.display = (!selected || orderStatus === selected) ? 'block' : 'none';
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    // Make per-row status select submit via AJAX for a snappier UX
    document.querySelectorAll('.status-form select').forEach(sel => {
      sel.dataset.prev = sel.value;
      sel.addEventListener('change', function(e){
        const form = this.closest('form');
        if (!form) return;
        const prev = this.dataset.prev;
        const fd = new FormData(form);
        this.disabled = true;
        fetch(window.location.href, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        })
        .then(r => r.json())
        .then(data => {
          if (data && data.success){
            this.dataset.prev = this.value; // commit new value
            updateStatusClass(this, this.value);
          } else {
            // revert and show error
            this.value = prev;
            updateStatusClass(this, prev);
            alert((data && data.message) || 'Failed to update status');
          }
        })
        .catch(() => {
          this.value = prev;
          updateStatusClass(this, prev);
          alert('Network error updating status');
        })
        .finally(() => { this.disabled = false; });
      });
    });

    function updateStatusClass(selectEl, status){
      const base = 'status-select';
      // remove any existing status-* class
      selectEl.className = base;
      if (status){
        const cls = 'status-' + String(status).toLowerCase().replace(/\s+/g,'_');
        selectEl.classList.add(cls);
      }
    }

    const filter = document.getElementById('statusFilter');
    if (filter){
      filter.addEventListener('change', window.filterByStatus);
    }

    window.cancelOrder = function(orderId){
      if (!confirm('Are you sure you want to cancel this order?')) return;
      fetch('cancel-order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `order_id=${orderId}`
      })
      .then(r => r.json())
      .then(data => {
        if (data.success){
          showBanner('Order cancelled successfully', 'success');
          setTimeout(() => location.reload(), 1500);
        } else {
          showBanner('Failed to cancel order: ' + (data.message || 'Unknown error'), 'error');
        }
      })
      .catch(() => showBanner('Error cancelling order', 'error'));
    }

    // Receipt preview lightbox
    const receiptModal = document.getElementById('receiptModal');
    const receiptImg = document.getElementById('receiptImage');
    const receiptUnsupported = document.getElementById('receiptUnsupported');
  const receiptSpinner = document.getElementById('receiptSpinner');
    function openReceiptModal(url, orderId){
      if (!receiptModal) return;
      // naive type check for images
      const isImage = /\.(jpe?g|png|webp|heic|heif)(\?.*)?$/i.test(url);
      // reset visuals
      if (receiptSpinner) receiptSpinner.style.display = 'block';
      if (receiptImg) { receiptImg.style.display = 'none'; receiptImg.removeAttribute('src'); }
      receiptUnsupported && (receiptUnsupported.style.display = 'none');

      if (isImage && receiptImg){
        // load with events
        receiptImg.onload = function(){ if (receiptSpinner) receiptSpinner.style.display = 'none'; receiptImg.style.display = 'block'; };
        receiptImg.onerror = function(){ if (receiptSpinner) receiptSpinner.style.display = 'none'; receiptUnsupported && (receiptUnsupported.style.display = 'block'); };
        receiptImg.src = url;
      } else {
        if (receiptImg) { receiptImg.style.display = 'none'; receiptImg.removeAttribute('src'); }
        if (receiptSpinner) receiptSpinner.style.display = 'none';
        receiptUnsupported && (receiptUnsupported.style.display = 'block');
      }
      // set order id on the verify form if present
      const orderIdInput = document.getElementById('receiptOrderId');
      if (orderIdInput && orderId){ orderIdInput.value = orderId; }
      receiptModal.style.display = 'block';
      document.body.style.overflow = 'hidden';
    }
    function closeReceiptModal(){
      if (!receiptModal) return;
      receiptModal.style.display = 'none';
      document.body.style.overflow = '';
      if (receiptImg){ receiptImg.removeAttribute('src'); receiptImg.onload = null; receiptImg.onerror = null; }
      if (receiptSpinner) receiptSpinner.style.display = 'none';
      receiptUnsupported && (receiptUnsupported.style.display = 'none');
    }
    document.querySelectorAll('.receipt-preview').forEach(a => {
      a.addEventListener('click', function(e){
        e.preventDefault();
        const url = this.getAttribute('data-receipt');
        const oid = this.getAttribute('data-order-id');
        if (url) openReceiptModal(url, oid);
      });
    });
    if (receiptModal){
      receiptModal.addEventListener('click', function(e){
        if (e.target === receiptModal) closeReceiptModal();
      });
      const closeBtn = receiptModal.querySelector('[data-receipt-close]');
      if (closeBtn){ closeBtn.addEventListener('click', closeReceiptModal); }
      document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeReceiptModal(); });
    }
  });
})();
