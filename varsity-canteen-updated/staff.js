const NEXT_STATUS = { Pending: 'Preparing', Preparing: 'Ready', Ready: 'Completed' };
const ACTION_LABEL = { Preparing: 'Mark Preparing', Ready: 'Mark Ready', Completed: 'Mark Completed' };

const $ = (id) => document.getElementById(id);
let currentTab = 'orders';
let period = 'daily';

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = String(text);
  return div.innerHTML;
}
function money(n) {
  return '৳' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 });
}
function todayStr() {
  const d = new Date();
  const pad = (x) => String(x).padStart(2, '0');
  return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
}
async function api(url, options) {
  const res = await fetch(url, options);
  let data = {};
  try { data = await res.json(); } catch (e) { /* not JSON */ }
  if (res.status === 401) { window.location.href = 'login.html'; }
  return { ok: res.ok, status: res.status, data };
}
function jsonOptions(method, body) {
  return { method, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
}
function setMsg(el, text, isError) {
  el.textContent = text;
  el.className = 'message ' + (isError ? 'error' : 'success');
}

// ---------- TABS ----------
function switchTab(name) {
  currentTab = name;
  document.querySelectorAll('.tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === name));
  document.querySelectorAll('.panel').forEach((p) => p.classList.toggle('hidden', p.id !== 'tab-' + name));
  if (name === 'orders') loadOrders();
  if (name === 'menu') loadMenu();
  if (name === 'purchases') loadPurchases();
  if (name === 'reports') loadReports();
}
$('tabs').addEventListener('click', (e) => {
  const btn = e.target.closest('.tab');
  if (btn) switchTab(btn.dataset.tab);
});

// ---------- ORDERS ----------
async function loadOrders() {
  const { ok, data } = await api('api/orders.php');
  if (!ok) { $('ordersBoard').innerHTML = '<p class="muted">Could not load orders.</p>'; return; }
  if (data.length === 0) { $('ordersBoard').innerHTML = '<p class="muted">No orders yet.</p>'; return; }
  $('ordersBoard').innerHTML = data.map((o) => {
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
      <p class="order-total">Total: ${money(o.total_amount)}</p>
      <p class="muted">${escapeHtml(o.created_at)}</p>
      <div class="order-actions">${action}</div>
    </div>`;
  }).join('');
}

$('ordersBoard').addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-order]');
  if (!btn) return;
  btn.disabled = true;
  const { ok, data } = await api('api/orders.php?id=' + btn.dataset.order,
    jsonOptions('PATCH', { status: btn.dataset.next }));
  if (!ok) alert(data.error || 'Could not update status.');
  loadOrders();
});

// ---------- MENU ----------
async function loadMenu() {
  const { ok, data } = await api('api/menu.php');
  if (!ok) { $('menuList').innerHTML = '<p class="muted">Could not load menu.</p>'; return; }
  if (data.length === 0) { $('menuList').innerHTML = '<p class="muted">Menu is empty.</p>'; return; }
  $('menuList').innerHTML = data.map((m) => `
    <div class="cart-row">
      <div class="cart-name">${escapeHtml(m.image_emoji || '')} ${escapeHtml(m.name)}
        <small>${escapeHtml(m.category)} · ${money(m.price)}</small></div>
      <button class="remove" data-delete="${m.id}" title="Delete">🗑</button>
    </div>`).join('');
}

$('menuForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const { ok, data } = await api('api/menu.php', jsonOptions('POST', {
    name: $('itemName').value.trim(),
    category: $('itemCategory').value,
    price: Number($('itemPrice').value),
    image_emoji: $('itemEmoji').value.trim()
  }));
  if (ok) { e.target.reset(); setMsg($('menuMessage'), 'Item added!', false); loadMenu(); }
  else setMsg($('menuMessage'), data.error || 'Could not add item.', true);
});

$('menuList').addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-delete]');
  if (!btn || !confirm('Delete this menu item?')) return;
  const { ok, data } = await api('api/menu.php?id=' + btn.dataset.delete, { method: 'DELETE' });
  if (!ok) alert(data.error || 'Could not delete item.');
  loadMenu();
});

// ---------- PURCHASES ----------
async function loadPurchases() {
  if (!$('pDate').value) $('pDate').value = todayStr();
  const { ok, data } = await api('api/purchases.php');
  if (!ok) { $('purchaseRows').innerHTML = '<tr><td colspan="6">Could not load purchases.</td></tr>'; return; }
  if (data.length === 0) {
    $('purchaseRows').innerHTML = '<tr><td colspan="6" class="muted">No purchases recorded yet.</td></tr>';
    $('purchaseTotal').textContent = '';
    return;
  }
  const total = data.reduce((s, p) => s + Number(p.total_cost), 0);
  $('purchaseTotal').textContent = '(latest ' + data.length + ' records, total ' + money(total) + ')';
  $('purchaseRows').innerHTML = data.map((p) => `
    <tr>
      <td>${escapeHtml(p.purchase_date)}</td>
      <td>${escapeHtml(p.item_name)}</td>
      <td>${escapeHtml(p.quantity)} ${escapeHtml(p.unit)}</td>
      <td>${escapeHtml(p.supplier || '-')}</td>
      <td class="num">${money(p.total_cost)}</td>
      <td class="no-print"><button class="remove" data-pdel="${p.id}" title="Delete">🗑</button></td>
    </tr>`).join('');
}

$('purchaseForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const { ok, data } = await api('api/purchases.php', jsonOptions('POST', {
    item_name: $('pItem').value.trim(),
    quantity: Number($('pQty').value),
    unit: $('pUnit').value,
    total_cost: Number($('pCost').value),
    supplier: $('pSupplier').value.trim(),
    purchase_date: $('pDate').value
  }));
  if (ok) {
    const keepDate = $('pDate').value;
    e.target.reset();
    $('pDate').value = keepDate;
    setMsg($('purchaseMessage'), 'Purchase saved!', false);
    loadPurchases();
  } else {
    setMsg($('purchaseMessage'), data.error || 'Could not save purchase.', true);
  }
});

$('purchaseRows').addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-pdel]');
  if (!btn || !confirm('Delete this purchase record?')) return;
  const { ok, data } = await api('api/purchases.php?id=' + btn.dataset.pdel, { method: 'DELETE' });
  if (!ok) alert(data.error || 'Could not delete.');
  loadPurchases();
});
$('printPurchases').addEventListener('click', () => window.print());

// ---------- REPORTS ----------
function periodLabel(bucket) {
  if (period === 'weekly') return 'Week of ' + bucket;
  return bucket;
}
function profitClass(n) { return n >= 0 ? 'profit-pos' : 'profit-neg'; }

async function loadReports() {
  const { ok, data } = await api('api/reports.php?period=' + period);
  if (!ok) { $('statCards').innerHTML = '<p class="muted">Could not load reports.</p>'; return; }

  const cards = [['today', 'Today'], ['week', 'This Week'], ['month', 'This Month']];
  $('statCards').innerHTML = cards.map(([key, title]) => {
    const s = data.summary[key];
    return `
    <div class="stat">
      <h3>${title}</h3>
      <p>Sales: <strong>${money(s.sales)}</strong> <small>(${s.orders} orders)</small></p>
      <p>Purchases: <strong>${money(s.purchases)}</strong></p>
      <p>Profit: <strong class="${profitClass(s.profit)}">${money(s.profit)}</strong></p>
    </div>`;
  }).join('');

  const names = { daily: 'Daily (last 30 days)', weekly: 'Weekly (last 12 weeks)', monthly: 'Monthly (last 12 months)' };
  $('historyTitle').textContent = 'Sales & Purchase History - ' + names[period];

  $('historyRows').innerHTML = data.rows.length === 0
    ? '<tr><td colspan="5" class="muted">No completed sales or purchases in this period yet.</td></tr>'
    : data.rows.map((r) => `
      <tr>
        <td>${escapeHtml(periodLabel(r.bucket))}</td>
        <td class="num">${r.orders}</td>
        <td class="num">${money(r.sales)}</td>
        <td class="num">${money(r.purchases)}</td>
        <td class="num ${profitClass(r.profit)}">${money(r.profit)}</td>
      </tr>`).join('');

  $('topRows').innerHTML = data.top.length === 0
    ? '<tr><td colspan="3" class="muted">No item sales yet.</td></tr>'
    : data.top.map((t) => `
      <tr><td>${escapeHtml(t.name)}</td><td class="num">${t.qty}</td><td class="num">${money(t.revenue)}</td></tr>`).join('');

  $('recentRows').innerHTML = data.recent.length === 0
    ? '<tr><td colspan="5" class="muted">No completed orders in this period.</td></tr>'
    : data.recent.map((o) => `
      <tr>
        <td>${escapeHtml(o.created_at)}</td>
        <td>#${o.id}</td>
        <td>${escapeHtml(o.student_name)} (${escapeHtml(o.student_id)})</td>
        <td>${escapeHtml(o.items_summary)}</td>
        <td class="num">${money(o.total_amount)}</td>
      </tr>`).join('');
}

document.querySelectorAll('.period-btn').forEach((b) => b.addEventListener('click', () => {
  period = b.dataset.period;
  document.querySelectorAll('.period-btn').forEach((x) => x.classList.toggle('active', x === b));
  loadReports();
}));
$('printReports').addEventListener('click', () => window.print());

// ---------- LOGOUT & INIT ----------
$('logoutBtn').addEventListener('click', async () => {
  await api('api/auth.php?action=logout', { method: 'POST' });
  window.location.href = 'login.html';
});

async function init() {
  const res = await fetch('api/auth.php?action=me');
  const me = res.ok ? await res.json() : null;
  if (!me) { window.location.href = 'login.html'; return; }
  if (me.role !== 'staff') { window.location.href = 'index.html'; return; }
  $('userInfo').textContent = 'Staff: ' + me.name;
  $('dashboard').classList.remove('hidden');
  $('pDate').value = todayStr();
  switchTab('orders');
  setInterval(() => { if (currentTab === 'orders') loadOrders(); }, 5000);
}
init();
