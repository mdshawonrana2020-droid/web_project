const forms = {
  login: document.getElementById('loginForm'),
  register: document.getElementById('registerForm'),
  verify: document.getElementById('verifyForm')
};
const tabLogin = document.getElementById('tabLogin');
const tabRegister = document.getElementById('tabRegister');
const messageEl = document.getElementById('authMessage');
const regRole = document.getElementById('regRole');

function show(name) {
  Object.keys(forms).forEach((k) => forms[k].classList.toggle('hidden', k !== name));
  tabLogin.classList.toggle('active', name === 'login');
  tabRegister.classList.toggle('active', name === 'register');
  message('', false);
}
function message(text, isError) {
  messageEl.textContent = text;
  messageEl.className = 'message ' + (isError ? 'error' : 'success');
}
async function post(action, body) {
  try {
    const res = await fetch('api/auth.php?action=' + action, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    });
    return { ok: res.ok, data: await res.json() };
  } catch (err) {
    return { ok: false, data: { error: 'Server not reachable. Is Apache running in XAMPP?' } };
  }
}
function goHome(role) {
  window.location.href = role === 'staff' ? 'staff.html' : 'index.html';
}

tabLogin.addEventListener('click', () => show('login'));
tabRegister.addEventListener('click', () => show('register'));

// Staff registration needs a Staff ID and the Staff Access Key
regRole.addEventListener('change', () => {
  const isStaff = regRole.value === 'staff';
  document.getElementById('regIdLabel').textContent = isStaff ? 'Staff ID' : 'Student ID';
  document.getElementById('staffKeyBox').classList.toggle('hidden', !isStaff);
  document.getElementById('regStaffKey').required = isStaff;
});

forms.register.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('regEmail').value.trim();
  const { ok, data } = await post('register', {
    role: regRole.value,
    name: document.getElementById('regName').value,
    student_id: document.getElementById('regStudentId').value,
    staff_key: document.getElementById('regStaffKey').value,
    email,
    password: document.getElementById('regPassword').value
  });
  if (ok || data.accountCreated) {
    show('verify');
    document.getElementById('verifyEmail').value = email;
    message(ok ? data.message : data.error, !ok);
  } else {
    message(data.error, true);
  }
});

forms.verify.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('verifyEmail').value;
  const { ok, data } = await post('verify', { email, code: document.getElementById('verifyCode').value });
  if (ok) {
    show('login');
    document.getElementById('loginEmail').value = email;
    message(data.message, false);
  } else {
    message(data.error, true);
  }
});

document.getElementById('resendBtn').addEventListener('click', async () => {
  const { ok, data } = await post('resend', { email: document.getElementById('verifyEmail').value });
  message(ok ? data.message : data.error, !ok);
});

forms.login.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('loginEmail').value.trim();
  const { ok, data } = await post('login', {
    role: document.getElementById('loginRole').value,
    email,
    password: document.getElementById('loginPassword').value
  });
  if (ok) {
    goHome(data.user.role);
  } else if (data.needsVerification) {
    show('verify');
    document.getElementById('verifyEmail').value = email;
    message(data.error + ' Use "Resend code" to get a new code.', true);
  } else {
    message(data.error, true);
  }
});

// Already logged in? Go straight to the right portal.
fetch('api/auth.php?action=me')
  .then((r) => (r.ok ? r.json() : null))
  .then((u) => { if (u) goHome(u.role); })
  .catch(() => {});
