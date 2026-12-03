const msg = document.getElementById('msg');
const statusEl = document.getElementById('status');

function say(el, text, isError) {
  el.textContent = text;
  el.className = 'message ' + (isError ? 'error' : 'success');
}
async function call(action, body) {
  try {
    const res = await fetch('api/setup.php?action=' + action, body ? {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    } : undefined);
    return { ok: res.ok, data: await res.json() };
  } catch (e) {
    return { ok: false, data: { error: 'Server not reachable. Is Apache running in XAMPP?' } };
  }
}

async function loadStatus() {
  const { ok, data } = await call('status');
  if (!ok) return say(statusEl, data.error, true);
  document.getElementById('smtpUser').value = data.user;
  say(statusEl, data.configured ? 'Status: App Password is saved for ' + data.user : 'Status: not configured yet.', !data.configured);
}

document.getElementById('saveForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const { ok, data } = await call('save', {
    user: document.getElementById('smtpUser').value,
    pass: document.getElementById('smtpPass').value
  });
  say(msg, ok ? data.message : data.error, !ok);
  if (ok) { document.getElementById('smtpPass').value = ''; loadStatus(); }
});

document.getElementById('testForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  say(msg, 'Sending...', false);
  const { ok, data } = await call('test', { to: document.getElementById('testTo').value });
  say(msg, ok ? data.message : data.error, !ok);
});

loadStatus();
