const NEXT_STATUS = { Pending: 'Preparing', Preparing: 'Ready', Ready: 'Completed' };
const ACTION_LABEL = { Preparing: 'Mark Preparing', Ready: 'Mark Ready', Completed: 'Mark Completed' };

const pinScreen = document.getElementById('pinScreen');
const dashboard = document.getElementById('dashboard');
const ordersBoard = document.getElementById('ordersBoard');
const menuList = document.getElementById('menuList');
const menuMessage = document.getElementById('menuMessage');
let refreshTimer = null;

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = String(text);
  return div.innerHTML;
}
function formatPrice(n) { return '৳' + Number(n).toFixed(0); }
async function api(url, options) {
  const res = await fetch(url, options);
  let data = {};
  try { data = await res.json(); } catch (e) { /* not JSON */ }
  return { ok: res.ok, status: res.status, data };
}
function jsonOptions(method, body) {
  return { method, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
}

// ---------- PIN LOCK (verified by the server, kept in the PHP session) ----------
function unlock() {
  pinScreen.classList.add('hidden');
  dashboard.classList.remove('hidden');
  loadOrders();
  loadMenu();
  if (!refreshTimer) refreshTimer = setInterval(loadOrders, 5000);
}

document.getElementById('pinForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const pin = document.getElementById('pinInput').value;
  const { ok, data } = await api('api/auth.php?action=staff_login', jsonOptions('POST', { pin }));
  if (ok) {
    unlock();
  } else {
    document.getElementById('pinError').textContent = data.error || 'Incorrect PIN. Try again.';
    document.getElementById('pinInput').value = '';
  }
});

// ---------- ORDERS ----------
async function loadOrders() {
  try {
    const { ok, data } = await api('api/orders.php');
    if (!ok) throw new Error(data.error);
    if (data.length === 0) {
      ordersBoard.innerHTML = '<p class="muted">No orders yet.</p>';
      return;
    }
    ordersBoard.innerHTML = data.map((o) => {
      const next = NEXT_STATUS[o.status];
      const action = next
        ? `<button class="btn btn-primary" data-order="${o.id}" data-next="${next}">${ACTION_LABEL[next]}</button>`
        : '<span class="muted">Done ✔</span>';
      return `
      <div class="order-card">
        <div class="order-top">
          <strong>Order #${o.id}</strong>
          <span class="status status-${escapeHtml(o.status.toLowerCase())}">${escapeHtml(o.status)}</span>
        </div>
        <p><strong>${escapeHtml(o.student_name)}</strong> (ID: ${escapeHtml(o.student_id)})</p>
        <p>${escapeHtml(o.items_summary)}</p>
        <p class="order-total">Total: ${formatPrice(o.total_amount)}</p>
        <div class="order-actions">${action}</div>
      </div>`;
    }).join('');
  } catch (err) {
    ordersBoard.innerHTML = '<p class="muted">Could not load orders.</p>';
  }
}

ordersBoard.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-order]');
  if (!btn) return;
  btn.disabled = true;
  const { ok, data } = await api('api/orders.php?id=' + btn.dataset.order,
    jsonOptions('PATCH', { status: btn.dataset.next }));
  if (!ok) alert(data.error || 'Could not update status.');
  loadOrders();
});

// ---------- MENU MANAGEMENT ----------
async function loadMenu() {
  try {
    const { ok, data } = await api('api/menu.php');
    if (!ok) throw new Error(data.error);
    if (data.length === 0) {
      menuList.innerHTML = '<p class="muted">Menu is empty.</p>';
      return;
    }
    menuList.innerHTML = data.map((m) => `
      <div class="cart-row">
        <div class="cart-name">${escapeHtml(m.image_emoji || '')} ${escapeHtml(m.name)}
          <small>${escapeHtml(m.category)} · ${formatPrice(m.price)}</small></div>
        <button class="remove" data-delete="${m.id}" title="Delete">🗑</button>
      </div>`).join('');
  } catch (err) {
    menuList.innerHTML = '<p class="muted">Could not load menu.</p>';
  }
}

document.getElementById('menuForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const body = {
    name: document.getElementById('itemName').value.trim(),
    category: document.getElementById('itemCategory').value,
    price: Number(document.getElementById('itemPrice').value),
    image_emoji: document.getElementById('itemEmoji').value.trim()
  };
  const { ok, data } = await api('api/menu.php', jsonOptions('POST', body));
  if (ok) {
    form.reset();
    menuMessage.textContent = 'Item added!';
    menuMessage.className = 'message success';
    loadMenu();
  } else {
    menuMessage.textContent = data.error || 'Could not add item.';
    menuMessage.className = 'message error';
  }
});

menuList.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-delete]');
  if (!btn) return;
  if (!confirm('Delete this menu item?')) return;
  const { ok, data } = await api('api/menu.php?id=' + btn.dataset.delete, { method: 'DELETE' });
  if (!ok) alert(data.error || 'Could not delete item.');
  loadMenu();
});

// ---------- INIT ----------
api('api/auth.php?action=staff_status').then(({ data }) => { if (data.staff) unlock(); });
