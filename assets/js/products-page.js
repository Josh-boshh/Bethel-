// Products page specific JS extracted from admin/products.php

function editProduct(productId) {
    // Make AJAX call to get product data
    const form = document.getElementById('editProductForm');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    if (submitBtn) { submitBtn.disabled = true; submitBtn.dataset._label = submitBtn.textContent; submitBtn.textContent = 'Loading…'; }
    fetch(`get_product.php?id=${productId}`, { headers: { 'Accept': 'application/json' } })
        .then(async (response) => {
            const text = await response.text();
            if (!response.ok) {
                // Try parse JSON error, else throw raw text
                try { const j = JSON.parse(text); throw new Error(j.error || 'Failed to load product'); }
                catch { throw new Error(text || 'Failed to load product'); }
            }
            // Some servers may mislabel content-type: attempt to parse JSON from text
            try { return JSON.parse(text); }
            catch (e) { throw new Error('Invalid JSON from server: ' + text.slice(0, 200)); }
        })
        .then(product => {
            // Map DB fields to form inputs
            const $ = (id) => document.getElementById(id);
            $('editProductId').value = product.product_id;
            $('editName').value = product.product_name || '';
            $('editCategory').value = product.product_category || '';
            $('editDescription').value = product.description || '';
            $('editPrice').value = product.price;
            if ($('editStock')) $('editStock').value = product.stock_level;
            if ($('editStatus') && product.status) $('editStatus').value = product.status;

            // Show current image
            const currentImageDiv = document.getElementById('currentImage');
            if (currentImageDiv) {
                if (product.image_path) {
                    currentImageDiv.innerHTML = `<p>Current image:</p><img src="../${product.image_path}" class="image-preview">`;
                } else {
                    currentImageDiv.innerHTML = '<p>No current image</p>';
                }
            }

            showModal('editProductModal');
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = submitBtn.dataset._label || 'Update Product'; }
        })
        .catch(error => {
            console.error('Error:', error);
            if (typeof showAlert === 'function') {
                showAlert(String(error), 'error');
            } else {
                alert(String(error));
            }
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Unavailable'; }
        });
}

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function filterByCategory() {
    const categoryFilter = document.getElementById('categoryFilter').value;
    const table = document.getElementById('productsTable');
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const categoryCell = row.cells[2].textContent;
        if (!categoryFilter || categoryCell.includes(categoryFilter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Attach confirm dialog for delete forms (no inline JS)
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('form.confirm-delete-form').forEach(form => {
        form.addEventListener('submit', function(e){
            if (!confirm('Are you sure you want to delete this product?')) {
                e.preventDefault();
            }
        });
    });
});
