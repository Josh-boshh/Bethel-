// Cart page scripts: delayed quantity submit and header background handled by scroll-effects.js
(function(){
  document.addEventListener('DOMContentLoaded', function(){
    let quantityTimeout;
    document.querySelectorAll('.qty-input').forEach(input => {
      input.addEventListener('input', function(){
        clearTimeout(quantityTimeout);
        quantityTimeout = setTimeout(() => { this.form.submit(); }, 1000);
      });
    });
  });
})();
