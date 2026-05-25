/* global FB, FB_APP_ID */

const output = document.getElementById('output');
const statusEl = document.getElementById('status');
const loginBtn = document.getElementById('fbLogin');
const refreshBtn = document.getElementById('refreshProfile');
const logoutBtn = document.getElementById('logout');

function setOutput(value) {
  output.textContent = JSON.stringify(value, null, 2);
}

function setStatus(message, kind) {
  statusEl.className = `notice ${kind}`;
  statusEl.innerHTML = message;
}

async function postJson(url, payload) {
  const response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  return response.json();
}

async function loadSession() {
  const response = await fetch('../api/me.php', { credentials: 'same-origin' });
  const data = await response.json();
  if (data.success && data.user) {
    setStatus(`Logged in as <strong>${escapeHtml(data.user.name)}</strong>`, 'success');
    setOutput(data.user);
  } else {
    setStatus('Not logged in yet', 'muted');
    setOutput(null);
  }
}

function escapeHtml(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

window.fbAsyncInit = function fbAsyncInit() {
  if (!FB_APP_ID || FB_APP_ID === 'replace_me') {
    return;
  }

  FB.init({
    appId: FB_APP_ID,
    cookie: true,
    xfbml: false,
    version: 'v19.0',
  });
};

loginBtn.addEventListener('click', () => {
  if (typeof FB === 'undefined') {
    setStatus('Facebook SDK has not loaded yet.', 'notice error');
    return;
  }

  FB.login(async (response) => {
    if (!response.authResponse || !response.authResponse.accessToken) {
      setStatus('Facebook login was cancelled.', 'notice error');
      return;
    }

    try {
      const data = await postJson('../api/login.php', {
        access_token: response.authResponse.accessToken,
      });

      if (data.success) {
        setStatus(`Logged in as <strong>${escapeHtml(data.user.name)}</strong>`, 'success');
        setOutput(data.user);
      } else {
        setStatus(escapeHtml(data.error || 'Login failed.'), 'error');
      }
    } catch (error) {
      setStatus('Login request failed.', 'error');
      setOutput({ error: String(error) });
    }
  }, { scope: 'email,public_profile' });
});

refreshBtn.addEventListener('click', loadSession);

logoutBtn.addEventListener('click', async () => {
  try {
    const response = await fetch('../api/logout.php', {
      method: 'POST',
      credentials: 'same-origin',
    });
    const data = await response.json();
    if (data.success) {
      await loadSession();
    }
  } catch (error) {
    setStatus('Logout failed.', 'error');
  }
});

loadSession();
