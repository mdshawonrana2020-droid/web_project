const forms = {
  login: document.getElementById('loginForm'),
  register: document.getElementById('registerForm'),
  verify: document.getElementById('verifyForm')
};
const tabLogin = document.getElementById('tabLogin');
const tabRegister = document.getElementById('tabRegister');
const messageEl = document.getElementById('authMessage');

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
    const data = await res.json();
    return { ok: res.ok, data };
  } catch (err) {
    return { ok: false, data: { error: 'Server not reachable. Is Apache running in XAMPP?' } };
  }
}

tabLogin.addEventListener('click', () => show('login'));
tabRegister.addEventListener('click', () => show('register'));

forms.register.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('regEmail').value.trim();
  const { ok, data } = await post('register', {
    name: document.getElementById('regName').value,
    student_id: document.getElementById('regStudentId').value,
    email,
    password: document.getElementById('regPassword').value
  });
  if (ok) {
    show('verify');
    document.getElementById('verifyEmail').value = email;
    message(data.message, !data.emailSent);
  } else {
    message(data.error, true);
  }
});

forms.verify.addEventListener('submit', async (e) => {
  e.preventDefault();
  const { ok, data } = await post('verify', {
    email: document.getElementById('verifyEmail').value,
    code: document.getElementById('verifyCode').value
  });
  if (ok) {
    const email = document.getElementById('verifyEmail').value;
    show('login');
    document.getElementById('loginEmail').value = email;
    message(data.message, false);
  } else {
    message(data.error, true);
  }
});

document.getElementById('resendBtn').addEventListener('click', async () => {
  const { ok, data } = await post('resend', { email: document.getElementById('verifyEmail').value });
  message(ok ? data.message : data.error, !ok || !data.emailSent);
});

forms.login.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.getElementById('loginEmail').value.trim();
  const { ok, data } = await post('login', {
    email,
    password: document.getElementById('loginPassword').value
  });
  if (ok) {
    window.location.href = 'index.html';
  } else if (data.needsVerification) {
    show('verify');
    document.getElementById('verifyEmail').value = email;
    message(data.error + ' Use "Resend code" if needed.', true);
  } else {
    message(data.error, true);
  }
});

// Already logged in? Skip the login page.
fetch('api/auth.php?action=me').then((r) => { if (r.ok) window.location.href = 'index.html'; }).catch(() => {});
