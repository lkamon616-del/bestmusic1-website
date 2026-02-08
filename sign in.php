<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XHEYmusic — Sign in</title>
  <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
  <link rel="stylesheet" href="style.css" />
  <style>
    /* Page-specific styles */
    .body {
      display:flex;
      justify-content:center;
      padding:2rem;
      min-height: calc(100vh - 90px);
      align-items:center;
    }

    .auth-card {
      width: 360px;
      max-width: 92%;
      background: linear-gradient(180deg, rgba(99,63,94,0.02), rgba(53,143,204,0.01));
      border-radius: var(--radius);
      padding: 1.2rem;
      box-shadow: 0 12px 40px rgba(32,168,192,0.08);
      color: var(--text);
    }

    .auth-header { text-align:center; margin-bottom: .6rem }
    .auth-header h2 { margin: 0; font-size: 1.25rem }
    .auth-header p { margin: .45rem 0 0; color: var(--muted); font-size: .95rem }

    .form-row { margin-top: 0.85rem; display:flex; flex-direction:column; gap:.45rem }
    label { font-size:.85rem; color:var(--muted) }
    input[type="email"],
    input[type="password"] {
      padding:.65rem .75rem;
      border-radius:8px;
      background:var(--panel);
      color:var(--text);
      border:1px solid rgba(255,255,255,0.04);
      width:100%;
    }

    .actions { margin-top: .9rem; display:flex; justify-content:space-between; align-items:center; gap:.6rem }
    .help-links { font-size:.88rem; color:var(--muted) }
    .help-links a { color:var(--muted); text-decoration:none }
    .help-links a:hover { color:var(--accent) }

    .btn-row { margin-top: .65rem; display:flex; gap:.5rem; }
    .btn.full { width:100% }

    .or { text-align:center; margin-top: .85rem; color:var(--muted); font-size:.92rem }
    .alt-sign { display:flex; gap:.5rem; justify-content:center; margin-top:.7rem }

    .error { color:#ff6b6b; font-size:.85rem; margin-top:.35rem }
    .success { color:#51cf66; font-size:.85rem; margin-top:.35rem }

    .password-toggle {
      display:flex;
      margin-top:.4rem;
      align-items:center;
      gap:.5rem;
      color:var(--muted);
      cursor:pointer;
      user-select:none;
      font-size:.9rem;
    }

    .sr-only{ position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0 }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <div class="brand">
        <span class="logo"><b>XHEY</b><span class="accent">music</span></span>
      </div>
      <button class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">☰</button>
      <nav id="main-nav" class="main-nav" aria-label="Main navigation">
  <ul>
    <li><a href="home.php">Home</a></li>
    <li><a href="songs.php">Songs</a></li>
    <li><a href="playlists.php">Playlists</a></li>
     <li><a href="upload.php">Upload</a></li>
  </ul>
</nav>
    </div>
  </header>

  <main class="body">
    <section class="auth-card card" aria-labelledby="signin-heading">
      <div class="auth-header">
        <h2 id="signin-heading">Welcome back</h2>
        <p>Sign in to continue to <strong>XHEYmusic</strong></p>
      </div>

      <div id="form-message" class="error" style="display:none; margin-bottom:.75rem" aria-live="polite"></div>

      <form id="signin-form" method="POST" action="register.php" novalidate>
        <input type="hidden" name="action" value="signin">
        <div class="form-row">
          <label for="identifier">Email or username</label>
          <input id="identifier" name="email" type="text" autocomplete="username" placeholder="you@example.com or username" required />
          <div id="identifier-error" class="error" aria-live="polite"></div>
        </div>

        <div class="form-row">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required minlength="6" />
          <div class="password-toggle" id="toggle-password" role="button" tabindex="0" aria-pressed="false">
            <span id="toggle-icon">👁️</span> <span>Show password</span>
          </div>
          <div id="password-error" class="error" aria-live="polite"></div>
        </div>

        <div class="form-row" style="margin-top: 1rem">
          <label style="display:flex; align-items:center; gap:.5rem; cursor:pointer">
            <input id="remember-me" name="remember_me" type="checkbox" style="cursor:pointer; width:auto; margin:0" />
            <span>Remember me on this device</span>
          </label>
        </div>

        <div class="actions">
          <div class="help-links">
            <a href="#" id="forgot-link">Forgot password?</a>
          </div>
          <div style="display:flex;gap:.5rem">
            <button type="submit" class="btn primary btn full">Sign in</button>
          </div>
        </div>

        <div class="or">— or —</div>

        <div class="alt-sign">
          <a class="btn outline small" href="home.php">Continue as guest</a>
          <a class="link" href="help.php">Need help?</a>
        </div>

        <div class="text-center" style="margin-top:.75rem">
          <span class="meta">Don't have an account? <a class="link" href="sign up.php">Sign up</a></span>
        </div>
      </form>
    </section>
  </main>

  <script>
    // Simple client-side validation + password toggle
    (function () {
      const form = document.getElementById('signin-form');
      const email = document.getElementById('identifier');
      const password = document.getElementById('password');
      const emailError = document.getElementById('identifier-error');
      const passwordError = document.getElementById('password-error');
      const toggle = document.getElementById('toggle-password');
      const formMessage = document.getElementById('form-message');

      // Check for URL error param
      const params = new URLSearchParams(window.location.search);
      if (params.has('error')) {
        formMessage.textContent = params.get('error');
        formMessage.style.display = 'block';
      }

      function isEmailValid(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      }

      toggle.addEventListener('click', () => {
        const shown = password.type === 'text';
        password.type = shown ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!shown));
        toggle.querySelector('#toggle-icon').textContent = shown ? '👁️' : '🙈';
        toggle.querySelector('span:last-child').textContent = shown ? 'Show password' : 'Hide password';
        password.focus();
      });

      toggle.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle.click(); }
      });

      form.addEventListener('submit', (e) => {
        e.preventDefault();
        let ok = true;

        emailError.textContent = '';
        passwordError.textContent = '';
        formMessage.style.display = 'none';

        const idVal = email.value.trim();
        if (!idVal) {
          emailError.textContent = 'Email or username is required.';
          ok = false;
        } else if (idVal.indexOf('@') !== -1 && !isEmailValid(idVal)) {
          emailError.textContent = 'Please enter a valid email address.';
          ok = false;
        } else if (idVal.indexOf('@') === -1 && idVal.length < 2) {
          emailError.textContent = 'Username must be at least 2 characters.';
          ok = false;
        }

        if (!password.value) {
          passwordError.textContent = 'Password is required.';
          ok = false;
        } else if (password.value.length < 6) {
          passwordError.textContent = 'Password must be at least 6 characters.';
          ok = false;
        }

        if (ok) {
          form.submit();
        }
      });
    })();
  </script>
</body>
</html>