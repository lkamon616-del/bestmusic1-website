<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XHEYmusic-Sign up</title>
    <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
    <link rel="stylesheet" href="style.css">
</head>
<style>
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
    input[type="text"],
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
    .h2 {
      color: rgb(242, 243, 245);
      animation: color 2.5s linear infinite;
    }
    @keyframes color{
      0%{color: azure;}
      25%{color: chocolate;}
      50%{color: chartreuse;}
      75%{color: cornsilk;}
      100%{color: aliceblue;}
    }

  </style>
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
        </ul>
      </nav>
    </div>
  </header>  
    <main class="body">
    <section class="auth-card card" aria-labelledby="signup-heading">
      <div class="auth-header">
        <h2 id="signup-heading" style="color:azure; animation: color 3s linear infinite">Do you want to get your best music?<br>Welcome
        to XHEYmusic</h2>
        <p>Sign up to enter  <strong>XHEYmusic</strong></p>
      </div>

      <div id="form-message" class="error" style="display:none; margin-bottom:.75rem" aria-live="polite"></div>

      <form id="signup-form" method="POST" action="register.php" novalidate>
        <input type="hidden" name="action" value="signup">

        <div class="form-row">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" required />
          <div id="email-error" class="error" aria-live="polite"></div>
        </div>

        <div class="form-row">
          <label for="username">Username</label>
          <input id="username" name="username" type="text" inputmode="text" autocomplete="username" placeholder="your name" required />
          <div id="username-error" class="error" aria-live="polite"></div>
        </div>

 <div class="form-row">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required minlength="6" />
          <div class="password-toggle" id="toggle-password" role="button" tabindex="0" aria-pressed="false">
            <span id="toggle-icon">👁️</span> <span>Show password</span>
          </div>
          <div id="password-error" class="error" aria-live="polite"></div>
        </div>

        <div class="actions">
          <div class="help-links">
            <a href="help.php" id="help-link">Need help?</a>
          </div>
          <div style="display:flex;gap:.5rem">
            <button type="submit" class="btn primary btn full">Sign up</button>
          </div>
        </div>

        <div class="or">— or —</div>

        <div class="alt-sign">
          <a class="btn outline small" href="home.php">Continue as guest</a>
          <a class="link" href="help.php">Need help?</a>
        </div>

        <div class="text-center" style="margin-top:.75rem">
          <span class="meta">Already have an account? <a class="link" href="sign in.php">Sign in</a></span>
        </div>
      </form>
    </section>
  </main>
  <script>
     // Simple client-side validation + password toggle
    (function () {
      const form = document.getElementById('signup-form');
      const email = document.getElementById('email');
      const username = document.getElementById('username');
      const password = document.getElementById('password');
      const emailError = document.getElementById('email-error');
      const usernameError = document.getElementById('username-error');
      const passwordError = document.getElementById('password-error');
      const toggle = document.getElementById('toggle-password');
      const formMessage = document.getElementById('form-message');

      // Check for URL error param
      const params = new URLSearchParams(window.location.search);
      if (params.has('error')) {
        formMessage.textContent = params.get('error');
        if (!ok) {
          return;
        }

        if (ok) {
          form.submit();
        }
            toggle.addEventListener('click', () => {
        const shown = password.type === 'text';
        password.type = shown ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!shown));
        toggle.querySelector('#toggle-icon').textContent = shown ? '👁️' : '🙈';
</html>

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

        if (!email.value.trim()) {
          emailError.textContent = 'Email is required.';
          ok = false;
        } else if (!isEmailValid(email.value.trim())) {
          emailError.textContent = 'Please enter a valid email address.';
          ok = false;
        }

        if (!password.value) {
          passwordError.textContent = 'Password is required.';
          ok = false;
        } else if (password.value.length < 6) {
          passwordError.textContent = 'Password must be at least 6 characters.';
          ok = false;
        }

        if (!ok) {
          return;
        }

        // For now, simulate a successful sign-up and redirect to the sign in form then go to home (or perform your auth flow)
        // Replace this with real authentication where appropriate.
        window.location.href = 'sign in.php';
      });
    })();

  </script>
</body>
</html>