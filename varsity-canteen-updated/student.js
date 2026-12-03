let menu = [];
let cart = {}; // { itemId: { item, qty } }
let activeCategory = 'All';
let currentUser = null;

const menuGrid = document.getElementById('menuGrid');
const cartItemsEl = document.getElementById('cartItems');
const cartTotalEl = document.getElementById('cartTotal');
const checkoutForm = document.getElementById('checkoutForm');
const messageEl = document.getElementById('message');
const myOrdersEl = document.getElementById('myOrders');

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = String(text);
  return div.innerHTML;
}
function formatPrice(n) { return '৳' + Number(n).toFixed(0); }
function showMessage(text, isError) {
  messageEl.textContent = text;
  messageEl.className = 'message ' + (isError ? 'error' : 'success');
}
async function api(url, options) {
  const res = await fetch(url, options);
  let data = {};
  try { data = await res.json(); } catch (e) { /* not JSON */ }
  return { ok: res.ok, status: res.status, data };
}

// ---------- MENU ----------
async function loadMenu() {
  try {
    const { ok, data } = await api('api/menu.php');
    if (!ok) throw new Error(data.error);
    menu = data;
    renderMenu();
  } catch (err) {
    menuGrid.innerHTML = '<p class="muted">Could not load the menu. Are Apache and MySQL running in XAMPP?</p>';
  }
}

function renderMenu() {
  const items = menu.filter((m) => activeCategory === 'All' || m.category === activeCategory);
  if (items.length === 0) {
    menuGrid.innerHTML = '<p class="muted">No items in this category.</p>';
    return;
  }
  menuGrid.innerHTML = items.map((m) => `
    <div class="card">
      <div class="emoji">${escapeHtml(m.image_emoji || '🍴')}</div>
      <h3>${escapeHtml(m.name)}</h3>
      <span class="badge badge-${escapeHtml(m.category.toLowerCase())}">${escapeHtml(m.category)}</span>
      <p class="price">${formatPrice(m.price)}</p>
      <button class="btn btn-primary" data-add="${m.id}">Add to Cart</button>
    </div>`).join('');
}

document.getElementById('filters').addEventListener('click', (e) => {
  const btn = e.target.closest('.filter-btn');
  if (!btn || !btn.dataset.category) return;
  activeCategory = btn.dataset.category;
  document.querySelectorAll('.filter-btn[data-category]').forEach((b) => b.classList.remove('active'));
  btn.classList.add('active');
  renderMenu();
});

menuGrid.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-add]');
  if (!btn) return;
  const id = Number(btn.dataset.add);
  const item = menu.find((m) => Number(m.id) === id);
  if (!item) return;
  if (cart[id]) cart[id].qty += 1;
  else cart[id] = { item, qty: 1 };
  renderCart();
});

// ---------- CART ----------
function cartTotal() {
  return Object.values(cart).reduce((sum, c) => sum + c.item.price * c.qty, 0);
}

function renderCart() {
  const entries = Object.values(cart);
  if (entries.length === 0) {
    cartItemsEl.innerHTML = '<p class="muted">Your cart is empty.</p>';
  } else {
    cartItemsEl.innerHTML = entries.map((c) => `
      <div class="cart-row">
        <div class="cart-name">${escapeHtml(c.item.image_emoji || '')} ${escapeHtml(c.item.name)}
          <small>${formatPrice(c.item.price)} each</small></div>
        <div class="qty">
          <button data-dec="${c.item.id}">−</button>
          <span>${c.qty}</span>
          <button data-inc="${c.item.id}">+</button>
        </div>
        <button class="remove" data-remove="${c.item.id}" title="Remove">✕</button>
      </div>`).join('');
  }
  cartTotalEl.textContent = formatPrice(cartTotal());
}

cartItemsEl.addEventListener('click', (e) => {
  const inc = e.target.closest('[data-inc]');
  const dec = e.target.closest('[data-dec]');
  const rem = e.target.closest('[data-remove]');
  if (inc) {
    cart[inc.dataset.inc].qty += 1;
  } else if (dec) {
    const id = dec.dataset.dec;
    cart[id].qty -= 1;
    if (cart[id].qty <= 0) delete cart[id];
  } else if (rem) {
    delete cart[rem.dataset.remove];
  } else {
    return;
  }
  renderCart();
});

// ---------- CHECKOUT ----------
checkoutForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const entries = Object.values(cart);
  if (entries.length === 0) {
    showMessage('Your cart is empty. Add some items first.', true);
    return;
  }
  try {
    const { ok, data } = await api('api/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: entries.map((c) => ({ id: Number(c.item.id), qty: c.qty })) })
    });
    if (!ok) throw new Error(data.error || 'Order failed.');
    localStorage.setItem('canteenStudentId', currentUser.student_id);
    cart = {};
    renderCart();
    showMessage('Order #' + data.id + ' placed successfully!', false);
    loadMyOrders();
  } catch (err) {
    showMessage(err.message, true);
  }
});

// ---------- ORDER TRACKER ----------
async function loadMyOrders() {
  try {
    const { ok, data } = await api('api/orders.php');
    if (!ok) throw new Error(data.error);
    if (data.length === 0) {
      myOrdersEl.innerHTML = '<p class="muted">No orders yet. Place your first order!</p>';
      return;
    }
    myOrdersEl.innerHTML = data.map((o) => `
      <div class="order-card">
        <div class="order-top">
          <strong>Order #${o.id}</strong>
          <span class="status status-${escapeHtml(o.status.toLowerCase())}">${escapeHtml(o.status)}</span>
        </div>
        <p>${escapeHtml(o.items_summary)}</p>
        <p class="order-total">Total: ${formatPrice(o.total_amount)}</p>
      </div>`).join('');
  } catch (err) {
    myOrdersEl.innerHTML = '<p class="muted">Could not refresh orders.</p>';
  }
}

document.getElementById('logoutBtn').addEventListener('click', async () => {
  await api('api/auth.php?action=logout', { method: 'POST' });
  window.location.href = 'login.html';
});

// ---------- INIT ----------
async function init() {
  try {
    const { ok, data } = await api('api/auth.php?action=me');
    if (!ok) throw new Error('not logged in');
    if (data.role !== 'student') { window.location.href = 'staff.html'; return; }
    currentUser = data;
  } catch (err) {
    window.location.href = 'login.html';
    return;
  }
  document.getElementById('userInfo').textContent = 'Hi, ' + currentUser.name;
  document.getElementById('orderingAs').textContent =
    'Ordering as ' + currentUser.name + ' (ID: ' + currentUser.student_id + ')';
  localStorage.setItem('canteenStudentId', currentUser.student_id);
  loadMenu();
  renderCart();
  loadMyOrders();
  setInterval(loadMyOrders, 5000);
}
init();
