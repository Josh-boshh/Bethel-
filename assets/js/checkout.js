(function(){
  document.addEventListener('DOMContentLoaded', function(){
    var form = document.getElementById('checkout-form');
    if (!form) return;
    var fileInput = document.getElementById('payment_receipt');
    var submitBtn = form.querySelector('button[type="submit"][name="place_order"]');
  var max = 5 * 1024 * 1024; // 5MB
  var allowedMimes = ['image/jpeg','image/png','image/webp','image/heic','image/heif'];

    function ensureErrorBox(){
      var header = document.querySelector('.checkout-header');
      var box = document.getElementById('checkout-error-box');
      if (!box && header){
        box = document.createElement('div');
        box.id = 'checkout-error-box';
        box.className = 'error-messages';
        header.appendChild(box);
      }
      return box;
    }

    function showError(msg){
      var box = ensureErrorBox();
      if (!box) return;
      var p = document.createElement('p');
      p.textContent = msg;
      box.appendChild(p);
      // Try to bring the error area into view for the user
      try { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch(e){}
    }

    if (fileInput){
      fileInput.addEventListener('change', function(){
        var box = document.getElementById('checkout-error-box');
        if (box) box.innerHTML = '';
        var f = fileInput.files && fileInput.files[0];
        if (!f) return;
        if (f.size > max){
          showError('Receipt image is too large. Max size is 5MB.');
          fileInput.value = '';
          try { fileInput.scrollIntoView({ behavior: 'smooth', block: 'center' }); fileInput.focus(); } catch(e){}
        }
        if (allowedMimes.indexOf(f.type) === -1){
          showError('Invalid receipt file type. Please upload JPG, PNG, WEBP, or HEIC/HEIF.');
          fileInput.value = '';
          try { fileInput.scrollIntoView({ behavior: 'smooth', block: 'center' }); fileInput.focus(); } catch(e){}
        }
      });
    }

    // Help users when native HTML5 validation blocks submission without obvious feedback
    if (submitBtn){
      submitBtn.addEventListener('click', function(){
        if (!form.checkValidity()){
          // Show a friendly hint specifically for the required receipt
          var hasFile = fileInput && fileInput.files && fileInput.files[0];
          if (!hasFile){
            showError('Please upload your payment receipt (JPG, PNG, WEBP, or HEIC/HEIF, max 5MB).');
            try { fileInput.scrollIntoView({ behavior: 'smooth', block: 'center' }); fileInput.focus(); } catch(e){}
          }
          // Let the browser surface field-level messages
          try { form.reportValidity && form.reportValidity(); } catch(e){}
        }
      });
    }

    form.addEventListener('submit', function(e){
      var box = document.getElementById('checkout-error-box');
      if (box) box.innerHTML = '';
      var f = fileInput && fileInput.files && fileInput.files[0];
      if (f){
        if (f.size > max){
          e.preventDefault();
          showError('Receipt image is too large. Max size is 5MB.');
          try { fileInput.scrollIntoView({ behavior: 'smooth', block: 'center' }); fileInput.focus(); } catch(e){}
          return;
        }
        // If the browser reports an unknown type (common for some HEIC files), let the server validate
        // Only block if the type is explicitly disallowed and known (rare in browsers)
      }

      // Give visual feedback that submission is in progress
      if (submitBtn){
        submitBtn.disabled = true;
        if (!submitBtn.dataset.originalText){ submitBtn.dataset.originalText = submitBtn.textContent; }
        submitBtn.textContent = 'Placing order...';
      }
    });
  });
})();
