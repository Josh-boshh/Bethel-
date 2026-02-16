// Auth pages (login/register): simple field focus/blur styling and password confirm check for register
(function(){
  document.addEventListener('DOMContentLoaded', function(){
    // If redirected from registration, focus email field on login page
    try {
      const url = new URL(window.location.href);
      if (url.searchParams.get('registered') === '1') {
        const emailEl = document.getElementById('email');
        if (emailEl) emailEl.focus();
      }
    } catch (e) { /* ignore */ }

    // Field focus/blur styling
    document.querySelectorAll('input, textarea').forEach(el => {
      el.addEventListener('blur', function(){
        if (this.value.trim() !== '') {
          this.style.borderColor = '#28a745';
        } else if (this.hasAttribute('required')) {
          this.style.borderColor = '#dc3545';
        }
      });
      el.addEventListener('focus', function(){ this.style.borderColor = '#d4af37'; });
    });

    // Register-specific confirm password validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    if (password && confirmPassword){
      function syncConfirm(){
        if (confirmPassword.value === password.value && confirmPassword.value.length >= 6){
          confirmPassword.style.borderColor = '#28a745';
        } else if (confirmPassword.value) {
          confirmPassword.style.borderColor = '#dc3545';
        } else {
          confirmPassword.style.borderColor = '#555';
        }
      }
      password.addEventListener('input', syncConfirm);
      confirmPassword.addEventListener('input', syncConfirm);
      const form = document.querySelector('form');
      if (form){
        form.addEventListener('submit', function(e){
          if (password.value !== confirmPassword.value){
            e.preventDefault();
            alert('Passwords do not match!');
            confirmPassword.focus();
          }
        });
      }
    }
  });
})();
