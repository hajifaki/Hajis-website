const STORAGE_KEY_PRODUCTS = 'gigomba_products_v1';
const STORAGE_KEY_SUPPLIERS = 'gigomba_suppliers_v1';

const state = {
  products: [],
  suppliers: [],
  editProductId: null,
};

// DOM refs
const sections = [...document.querySelectorAll('.section')];
const navButtons = [...document.querySelectorAll('.nav-btn')];
const pageTitle = document.getElementById('page-title');
const productGrid = document.getElementById('product-grid');
const supplierGrid = document.getElementById('supplier-grid');
const lowStockAlerts = document.getElementById('low-stock-alerts');
const searchInput = document.getElementById('search-input');
const btnNewProduct = document.getElementById('btn-new-product');

const productModal = document.getElementById('product-modal');
const supplierModal = document.getElementById('supplier-modal');

const productForm = document.getElementById('product-form');
const supplierForm = document.getElementById('supplier-form');

const productInputs = {
  name: document.getElementById('product-name'),
  sku: document.getElementById('product-sku'),
  category: document.getElementById('product-category'),
  supplier: document.getElementById('product-supplier'),
  stock: document.getElementById('product-stock'),
  reorder: document.getElementById('product-reorder'),
  price: document.getElementById('product-price'),
};

const metrics = {
  total: document.getElementById('metric-total-products'),
  inStock: document.getElementById('metric-in-stock'),
  lowStock: document.getElementById('metric-low-stock'),
  suppliers: document.getElementById('metric-suppliers'),
};

let stockHistoryChart = null;
let categoryChart = null;

function loadState() {
  state.products = JSON.parse(localStorage.getItem(STORAGE_KEY_PRODUCTS) || '[]');
  state.suppliers = JSON.parse(localStorage.getItem(STORAGE_KEY_SUPPLIERS) || '[]');
}

function saveState() {
  localStorage.setItem(STORAGE_KEY_PRODUCTS, JSON.stringify(state.products));
  localStorage.setItem(STORAGE_KEY_SUPPLIERS, JSON.stringify(state.suppliers));
}

function generateId() {
  return `id_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
}

function toggleSection(target) {
  sections.forEach((section) => {
    section.classList.toggle('active', section.id === target);
  });
  navButtons.forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.section === target);
  });
  pageTitle.textContent = target.charAt(0).toUpperCase() + target.slice(1);
  if (target === 'dashboard') {
    btnNewProduct.disabled = false;
  } else if (target === 'products') {
    btnNewProduct.disabled = false;
  } else {
    btnNewProduct.disabled = true;
  }
}

function renderProductCards(filter = '') {
  const query = filter.trim().toLowerCase();
  const filtered = state.products.filter((p) => {
    const s = `${p.name} ${p.sku} ${p.category} ${p.supplier}`.toLowerCase();
    return s.includes(query);
  });
  productGrid.innerHTML = '';
  if (!filtered.length) {
    productGrid.innerHTML = '<div>No products found</div>';
    return;
  }

  filtered.forEach((product) => {
    const card = document.createElement('article');
    card.className = 'product-card';
    card.innerHTML = `
      <h3>${product.name}</h3>
      <div class="product-meta">SKU: ${product.sku}</div>
      <div class="product-meta">Category: ${product.category}</div>
      <div class="product-meta">Supplier: ${product.supplier}</div>
      <div class="product-meta">Stock: <strong>${product.stock}</strong> (Reorder: ${product.reorderLevel})</div>
      <div class="product-meta">Price: $${Number(product.unitPrice).toFixed(2)}</div>
      <div class="product-actions">
        <button class="btn btn-secondary" data-action="edit" data-id="${product.id}">Edit</button>
        <button class="btn" style="background:#f8d2da;color:#8a2031" data-action="delete" data-id="${product.id}">Delete</button>
      </div>
    `;
    productGrid.appendChild(card);
  });
}

function renderSupplierCards() {
  supplierGrid.innerHTML = '';
  if (!state.suppliers.length) {
    supplierGrid.innerHTML = '<div>No suppliers yet</div>';
    return;
  }

  state.suppliers.forEach((supplier) => {
    const card = document.createElement('article');
    card.className = 'supplier-card';
    const suppliedProducts = state.products.filter((p) => p.supplier === supplier.name).length;
    card.innerHTML = `
      <h3>${supplier.name}</h3>
      <div class="supplier-meta">Contact: ${supplier.contact}</div>
      <div class="supplier-meta">Email: ${supplier.email}</div>
      <div class="supplier-meta">Phone: ${supplier.phone}</div>
      <div class="supplier-meta">Products: ${suppliedProducts}</div>
      <div class="product-actions">
        <button class="btn btn-secondary" style="flex:1" data-action="delete" data-id="${supplier.id}">Delete</button>
      </div>
    `;
    supplierGrid.appendChild(card);
  });
}

function updateDashboard() {
  const total = state.products.length;
  const inStock = state.products.reduce((sum, p) => sum + Number(p.stock), 0);
  const lowStock = state.products.filter((p) => Number(p.stock) <= Number(p.reorderLevel)).length;

  metrics.total.textContent = total;
  metrics.inStock.textContent = inStock;
  metrics.lowStock.textContent = lowStock;
  metrics.suppliers.textContent = state.suppliers.length;

  if (!total) {
    lowStockAlerts.innerHTML = '<strong>No inventory data yet.</strong> Add products to begin tracking.';
  } else if (lowStock > 0) {
    lowStockAlerts.innerHTML = `Lowest-stock alert: ${lowStock} item(s) at or below reorder level.`;
  } else {
    lowStockAlerts.innerHTML = '<strong>All good:</strong> no low stock products right now.';
  }

  renderCharts();
}

function renderCharts() {
  // Stock history: last 7 entries by date
  const sorted = [...state.products].sort((a,b)=>a.createdDate - b.createdDate);
  const labels = sorted.map((p)=>p.name).slice(-12);
  const values = sorted.map((p)=>Number(p.stock)).slice(-12);
  const categoryCounts = state.products.reduce((acc, p)=> {
    acc[p.category] = (acc[p.category] || 0) + 1;
    return acc;
  }, {});

  if (stockHistoryChart) stockHistoryChart.destroy();
  const ctxA = document.getElementById('stockHistoryChart').getContext('2d');
  stockHistoryChart = new Chart(ctxA, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{ label:'Stock level', data: values, borderColor: '#1f9fa8', backgroundColor:'rgba(31,159,168,0.2)', fill:true, tension:0.3 }]
    },
    options: { responsive:true, scales:{y:{beginAtZero:true}} }
  });

  if (categoryChart) categoryChart.destroy();
  const ctxC = document.getElementById('categoryChart').getContext('2d');
  categoryChart = new Chart(ctxC, {
    type: 'doughnut',
    data: {
      labels: Object.keys(categoryCounts),
      datasets: [{ data: Object.values(categoryCounts), backgroundColor:['#0f3b6f', '#1f9fa8', '#41c3b9', '#93c9d0'] }]
    },
    options: { responsive:true }
  });
}

function openProductModal(editId = null) {
  state.editProductId = editId;
  const isEdit = Boolean(editId);
  document.getElementById('product-modal-title').textContent = isEdit ? 'Edit Product' : 'Add Product';

  if (isEdit) {
    const product = state.products.find((p) => p.id === editId);
    if (!product) return;
    productInputs.name.value = product.name;
    productInputs.sku.value = product.sku;
    productInputs.category.value = product.category;
    productInputs.supplier.value = product.supplier;
    productInputs.stock.value = product.stock;
    productInputs.reorder.value = product.reorderLevel;
    productInputs.price.value = product.unitPrice;
  } else {
    productForm.reset();
    productInputs.stock.value = 0;
    productInputs.reorder.value = 5;
    productInputs.price.value = 0;
  }

  productModal.classList.add('active');
}

function closeProductModal() {
  productModal.classList.remove('active');
  state.editProductId = null;
  productForm.reset();
}

function openSupplierModal() {
  supplierForm.reset();
  supplierModal.classList.add('active');
}

function closeSupplierModal() {
  supplierModal.classList.remove('active');
}

function addOrUpdateProduct(event) {
  event.preventDefault();
  const productPayload = {
    name: productInputs.name.value.trim(),
    sku: productInputs.sku.value.trim(),
    category: productInputs.category.value.trim(),
    supplier: productInputs.supplier.value.trim(),
    stock: Number(productInputs.stock.value),
    reorderLevel: Number(productInputs.reorder.value),
    unitPrice: Number(productInputs.price.value).toFixed(2),
  };

  if (!productPayload.name || !productPayload.sku) return;

  if (state.editProductId) {
    const index = state.products.findIndex((p) => p.id === state.editProductId);
    if (index !== -1) {
      state.products[index] = { ...state.products[index], ...productPayload };
    }
  } else {
    state.products.push({ ...productPayload, id: generateId(), createdDate: Date.now() });
  }

  saveState();
  renderProductCards(searchInput.value);
  updateDashboard();
  renderSupplierCards();
  closeProductModal();
}

function addSupplier(event) {
  event.preventDefault();
  const supplierPayload = {
    id: generateId(),
    name: document.getElementById('supplier-name').value.trim(),
    contact: document.getElementById('supplier-contact').value.trim(),
    email: document.getElementById('supplier-email').value.trim(),
    phone: document.getElementById('supplier-phone').value.trim(),
  };
  if (!supplierPayload.name) return;

  state.suppliers.push(supplierPayload);
  saveState();
  renderSupplierCards();
  updateDashboard();
  closeSupplierModal();
}

function deleteProduct(id) {
  if (!confirm('Delete this product?')) return;
  state.products = state.products.filter((p) => p.id !== id);
  saveState();
  renderProductCards(searchInput.value);
  updateDashboard();
}

function deleteSupplier(id) {
  if (!confirm('Delete this supplier? Products remain with supplier name.')) return;
  state.suppliers = state.suppliers.filter((s) => s.id !== id);
  saveState();
  renderSupplierCards();
  updateDashboard();
}

function handleProductGridClick(event) {
  const button = event.target.closest('button');
  if (!button) return;
  const action = button.dataset.action;
  const id = button.dataset.id;
  if (action === 'edit') openProductModal(id);
  if (action === 'delete') deleteProduct(id);
}

function handleSupplierGridClick(event) {
  const button = event.target.closest('button');
  if (!button) return;
  if (button.dataset.action === 'delete') deleteSupplier(button.dataset.id);
}

function initEvents() {
  navButtons.forEach((btn) => {
    btn.addEventListener('click', () => toggleSection(btn.dataset.section));
  });

  btnNewProduct.addEventListener('click', () => openProductModal());

  searchInput.addEventListener('input', () => renderProductCards(searchInput.value));

  document.getElementById('btn-cancel-product').addEventListener('click', closeProductModal);
  document.getElementById('btn-cancel-supplier').addEventListener('click', closeSupplierModal);

  document.getElementById('btn-add-supplier').addEventListener('click', openSupplierModal);

  productModal.addEventListener('click', (event) => {
    if (event.target === productModal) closeProductModal();
  });

  supplierModal.addEventListener('click', (event) => {
    if (event.target === supplierModal) closeSupplierModal();
  });

  productForm.addEventListener('submit', addOrUpdateProduct);
  supplierForm.addEventListener('submit', addSupplier);

  productGrid.addEventListener('click', handleProductGridClick);
  supplierGrid.addEventListener('click', handleSupplierGridClick);

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeProductModal();
      closeSupplierModal();
    }
  });
}

function init() {
  loadState();
  initEvents();
  renderProductCards();
  renderSupplierCards();
  updateDashboard();
  toggleSection('dashboard');
}

init();
