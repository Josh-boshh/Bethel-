// Admin login page UX extracted from admin/login.php

document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('.auth-btn');
            if (submitBtn){
                submitBtn.style.opacity = '0.7';
                submitBtn.innerHTML = '⏳ Processing...';
            }
        });
    });

    // Auto-hide success messages
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.opacity = '0';
            setTimeout(() => {
                successAlert.remove();
            }, 300);
        }, 5000);
    }
});
