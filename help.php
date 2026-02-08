<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Help — Sign Up & Sign In</title>
    <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
    <style>
        :root{font-family:system-ui,-apple-system,Segoe UI,Roboto,"Helvetica Neue",Arial;line-height:1.4;color:#111}
        body{margin:0;
        background:#314558;
        padding:24px
    }
        .container{
            max-width:900px;
            margin:0 auto;
            background:#fff;
            border-radius:8px;
            padding:24px;
            box-shadow:0 6px 20px rgba(20,30,40,0.08)
        }
        header{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:16px;
            margin-bottom:18px
        }
        h1{
            font-size:1.25rem;
        margin:0}
        nav a{
            color:#0366d6;
            text-decoration:none;
            margin-left:12px
        }
        .intro{
            color:#445;
         margin-bottom:18px
        }
        section{
            margin-bottom:18px
        }
        h2{
            font-size:1rem;
        margin:0 0 8px
    }
        ul{
            margin:8px 0 0;
           padding-left:20px
        }
        .card{background:#c280b9;border:1px solid #e6eef8;padding:14px;border-radius:6px}
        .note{font-size:.95rem;color:#444}
        .muted{color:#da1515;
            font-size:.9rem}
        .btn-link{background:none;border:0;color:#0366d6;padding:0;cursor:pointer;text-decoration:underline;font:inherit}
        .example{background:#f1f7ff;
            border:1px dashed #cfe1ff;
            padding:10px;
            border-radius:6px;
            margin-top:8px;
            font-family:monospace}
        .grid{display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px}
        .todo{color:#8b8b8b;
            font-size:.92rem;
            margin-top:8px}
        footer{font-size:.85rem;
            color:#666;
            margin-top:18px;
            border-top:1px solid #eef2f6;
            padding-top:12px}
        @media (max-width:640px){.grid{grid-template-columns:1fr}}
    </style>
</head>

<body>
    <div class="container" role="main">
        <header>
            <h1>Help: Sign Up & Sign In</h1>
            <nav aria-label="quick links">
                <a href="sign up.php">Sign up</a>
                <a href="sign in.php">Sign in</a>
                <a href="#contact">Contact</a>
            </nav>
        </header>

        <p class="intro">Clear, step-by-step instructions to create an account, sign in, recover access, and keep your account secure.</p>

        <section aria-labelledby="create-account">
            <h2 id="create-account">1. Creating an account</h2>
            <div class="card">
                <ol>
                    <li>Open the Sign Up page (link in the top-right or <a href="sign up.php">go to sign up</a>).</li>
                    <li>Enter a valid email address you control.</li>
                    <li>Choose a username (3–30 chars, letters, numbers, - and _ allowed).</li>
                    <li>Create a strong password that meets the rules below.</li>
                    <li>Click "Create account" or "Sign up".</li>
                    <li>Check your inbox for a verification email and follow the link to confirm your address.</li>
                </ol>

                <div class="muted todo" style="color:aqua">Example fields</div>
                <div class="example">
username: jane_doe123
<br/>email: jane@domain.com
<br/>password: (your secure password)
                </div>
            </div>
        </section>

        <section aria-labelledby="password-rules">
            <h2 id="password-rules">Password requirements & tips</h2>
            <div class="card note">
                <ul>
                    <li>Minimum length: 8 characters (longer is better).</li>
                    <li>Include at least 1 uppercase, 1 lowercase, and 1 number or symbol.</li>
                    <li>Avoid common words, sequential characters, and reused passwords.</li>
                    <li>Use a password manager to create and store unique passwords.</li>
                </ul>
            </div>
        </section>

        <section aria-labelledby="sign-in">
            <h2 id="sign-in">2. Signing in</h2>
            <div class="card">
                <ol>
                    <li>Go to the Sign In page (<a href="sign in.html">open sign in</a>).</li>
                    <li>Enter the email or username you registered with.</li>
                    <li>Enter your password and click "Sign in".</li>
                    <li>If you enabled two-factor authentication (2FA), enter the code from your authenticator or SMS.</li>
                </ol>
                <p class="muted">Tip: Use "Remember me" only on private devices.</p>
            </div>
        </section>

        <section aria-labelledby="forgot-password">
            <h2 id="forgot-password">Forgot password / Account recovery</h2>
            <div class="card">
                <ul>
                    <li>On the Sign In page, click "Forgot password".</li>
                    <li>Enter the email on file; you'll receive a reset link.</li>
                    <li>Follow the link and choose a new password that is unique and strong.</li>
                </ul>
                <p class="todo" style="color:aqua">If you don't receive an email, check spam, verify the address you used, or contact support below.</p>
            </div>
        </section>

        <section aria-labelledby="troubleshooting">
            <h2 id="troubleshooting">Common issues & troubleshooting</h2>
            <div class="card">
                <div class="grid">
                    <div>
                        <strong>Can't receive verification/reset emails</strong>
                        <ul>
                            <li>Check spam/junk and any email filters.</li>
                            <li>Ensure you typed the correct email when signing up.</li>
                            <li>Wait a few minutes and try resending the email.</li>
                        </ul>
                    </div>
                    <div>
                        <strong>Locked out or 2FA lost</strong>
                        <ul>
                            <li>Use backup codes if you saved them during setup.</li>
                            <li>Contact support for account verification (see Contact below).</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="security">
            <h2 id="security">Security best practices</h2>
            <div class="card note">
                <ul>
                    <li>Enable two-factor authentication (2FA) when available.</li>
                    <li>Use unique passwords for different services.</li>
                    <li>Keep your recovery email and phone number up to date.</li>
                </ul>
            </div>
        </section>

        <section id="contact" aria-labelledby="contact-heading">
            <h2 id="contact-heading">Contact & support</h2>
            <div class="card">
                <p class="muted">If you still need help, contact support:</p>
                <ul>
                    <li>Email: <a href="mailto:support@example.com">support@xheymusic.com</a></li>
                    <li>Include: your username, email used to register, and a short description of the problem.</li>
                </ul>
            </div>
        </section>

        <footer>
            <div class="muted">This page provides general help for signing up and signing in. If your site has customized flows, follow the instructions shown on the sign up / sign in screens.</div>
        </footer>
    </div>
</body>
</html>