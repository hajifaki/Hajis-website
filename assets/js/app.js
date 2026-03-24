document.addEventListener('DOMContentLoaded', () => {
    // ... existing code ...

    // Toast notifications
    window.showToast = (message, type = 'success') => {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => container.removeChild(toast), 300);
        }, 3000);
    };

    // Show low stock notification if any
    const lowStockAlert = document.querySelector('.alert-warning');
    if (lowStockAlert) {
        showToast('Low stock alert: Check dashboard for details', 'error');
    }
});
    const usdInput = document.getElementById('price_usd');
    const kesInput = document.getElementById('price_kes');
    const conversionFactor = 155;

    function convertToKes() {
        if (!usdInput || !kesInput) return;
        const usd = parseFloat(usdInput.value);
        if (Number.isFinite(usd)) {
            kesInput.value = 'KES ' + (usd * conversionFactor).toFixed(2);
        } else {
            kesInput.value = 'KES 0.00';
        }
    }

    if (usdInput) {
        convertToKes();
        usdInput.addEventListener('input', convertToKes);
    }

    const productForm = document.getElementById('product-form');
    if (productForm) {
        productForm.addEventListener('submit', (event) => {
            const name = document.getElementById('name').value.trim();
            const sku = document.getElementById('sku').value.trim();
            const category = document.getElementById('category').value.trim();
            const stock = Number(document.getElementById('stock').value);
            const price = Number(document.getElementById('price_usd').value);

            if (!name || !sku || !category || stock < 0 || price < 0) {
                event.preventDefault();
                alert('Please complete all fields and use valid numeric values.');
            }
        });
    }

    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', (event) => {
            const user = document.getElementById('username').value.trim();
            const pass = document.getElementById('password').value.trim();
            if (!user || !pass) {
                event.preventDefault();
                alert('Username and password are required.');
            }
        });
    }

    const productSearch = document.getElementById('product-search');
    if (productSearch) {
        productSearch.addEventListener('input', () => {
            const query = productSearch.value.toLowerCase();
            const tbody = document.getElementById('products-tbody');
            const rows = tbody.querySelectorAll('tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.product-checkbox');
    const bulkDelete = document.getElementById('bulk-delete');

    if (selectAll && checkboxes.length) {
        selectAll.addEventListener('change', () => {
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkDelete();
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBulkDelete);
        });

        function updateBulkDelete() {
            const checked = document.querySelectorAll('.product-checkbox:checked');
            bulkDelete.style.display = checked.length ? 'inline-block' : 'none';
        }

        bulkDelete.addEventListener('click', () => {
            const checked = document.querySelectorAll('.product-checkbox:checked');
            if (checked.length && confirm(`Delete ${checked.length} selected products?`)) {
                const ids = Array.from(checked).map(cb => cb.value);
                // Simple form post
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'bulk_delete.php';
                ids.forEach(id => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    form.appendChild(input);
                });
                document.body.appendChild(form);
                form.submit();
            }
        });
    }