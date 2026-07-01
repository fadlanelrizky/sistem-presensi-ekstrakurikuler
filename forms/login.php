<?php
session_start();
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Presensi Ekstra SMK N 2 Magelang</title>
    <meta name="description" content="Sistem Presensi Ekstrakurikuler SMK Negeri 2 Magelang">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary:       #1e40af;
            --primary-dark:  #1e3a8a;
            --primary-light: #3b82f6;
            --accent:        #60a5fa;
            --glass-bg:      rgba(255,255,255,0.12);
            --glass-border:  rgba(255,255,255,0.25);
            --error:         #ef4444;
            --success:       #10b981;
            --radius:        16px;
            --transition:    all 0.35s cubic-bezier(0.4,0,0.2,1);
            --shadow-lg:     0 25px 50px -12px rgba(0,0,0,0.4);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 40%, #1d4ed8 70%, #0369a1 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
            position: relative;
        }

        /* Animated blobs */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            animation: blobFloat 8s ease-in-out infinite;
        }
        .blob-1 { width: 500px; height: 500px; background: #3b82f6; top: -100px; left: -100px; animation-delay: 0s; }
        .blob-2 { width: 400px; height: 400px; background: #818cf8; bottom: -80px; right: -80px; animation-delay: 3s; }
        .blob-3 { width: 300px; height: 300px; background: #06b6d4; top: 50%; left: 50%; transform: translate(-50%,-50%); animation-delay: 1.5s; }

        @keyframes blobFloat {
            0%, 100% { transform: scale(1) translate(0,0); }
            33%       { transform: scale(1.05) translate(20px, -20px); }
            66%       { transform: scale(0.95) translate(-20px, 20px); }
        }

        /* Stars / particles */
        .particles {
            position: absolute; inset: 0; overflow: hidden; pointer-events: none;
        }
        .particle {
            position: absolute;
            width: 3px; height: 3px;
            background: rgba(255,255,255,0.6);
            border-radius: 50%;
            animation: twinkle 4s ease-in-out infinite;
        }
        @keyframes twinkle {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50%       { opacity: 1;   transform: scale(1.5); }
        }

        /* Wrapper */
        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
            animation: slideUp 0.7s cubic-bezier(0.4,0,0.2,1) both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Logo */
        .logo-area {
            text-align: center;
        }
        .logo-ring {
            width: 110px; height: 110px;
            border-radius: 50%;
            background: var(--glass-bg);
            border: 2px solid var(--glass-border);
            backdrop-filter: blur(12px);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3), inset 0 1px 0 rgba(255,255,255,0.2);
            transition: var(--transition);
        }
        .logo-ring:hover { transform: scale(1.06) rotate(3deg); }
        .logo-ring img {
            width: 85px; height: 85px;
            border-radius: 50%;
            object-fit: contain;
            background: white;
            padding: 6px;
        }
        .school-name {
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
            letter-spacing: 0.02em;
            line-height: 1.3;
        }
        .school-sub {
            color: rgba(255,255,255,0.7);
            font-size: 0.82rem;
            margin-top: 4px;
            font-weight: 400;
        }

        /* Card */
        .login-card {
            width: 100%;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: var(--radius);
            padding: 36px 40px;
            box-shadow: var(--shadow-lg), inset 0 1px 0 rgba(255,255,255,0.15);
            transition: var(--transition);
        }
        .login-card:hover {
            box-shadow: var(--shadow-lg), inset 0 1px 0 rgba(255,255,255,0.2), 0 0 0 1px rgba(255,255,255,0.1);
        }

        /* Card heading */
        .card-title {
            text-align: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 28px;
            position: relative;
        }
        .card-title::after {
            content: '';
            display: block;
            width: 48px; height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--primary-light));
            border-radius: 2px;
            margin: 10px auto 0;
        }

        /* Alert */
        .alert-error {
            background: rgba(239,68,68,0.15);
            border: 1px solid rgba(239,68,68,0.4);
            color: #fca5a5;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.875rem;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }

        /* Form group */
        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block;
            color: rgba(255,255,255,0.85);
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 8px;
        }
        .input-wrap {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px; top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.5);
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.3s;
        }
        .form-control {
            width: 100%;
            padding: 13px 44px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            color: white;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: var(--transition);
            outline: none;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.4); }
        .form-control:focus {
            background: rgba(255,255,255,0.13);
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(96,165,250,0.2);
        }
        .form-control:focus ~ .input-icon,
        .input-wrap:focus-within .input-icon {
            color: var(--accent);
        }
        .form-control.is-invalid { border-color: var(--error); }
        .invalid-feedback {
            color: #fca5a5;
            font-size: 0.8rem;
            margin-top: 5px;
            display: none;
        }

        /* Password toggle */
        .toggle-pw {
            position: absolute;
            right: 14px; top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.5);
            cursor: pointer;
            font-size: 1rem;
            transition: color 0.3s;
            border: none; background: transparent; padding: 0;
        }
        .toggle-pw:hover { color: var(--accent); }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            border: none;
            border-radius: 10px;
            color: white;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 8px;
            box-shadow: 0 4px 15px rgba(59,130,246,0.4);
            letter-spacing: 0.02em;
            position: relative;
            overflow: hidden;
        }
        .btn-login::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
            opacity: 0; transition: opacity 0.3s;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(59,130,246,0.5); }
        .btn-login:hover::before { opacity: 1; }
        .btn-login:active { transform: translateY(0); }
        .btn-login:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

        .btn-spinner {
            width: 18px; height: 18px;
            border: 2px solid rgba(255,255,255,0.4);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Info panel */
        .info-panel {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 14px 16px;
            margin-top: 20px;
        }
        .info-panel p {
            color: rgba(255,255,255,0.6);
            font-size: 0.78rem;
            margin: 0;
            line-height: 1.6;
        }
        .info-panel strong { color: rgba(255,255,255,0.85); }

        /* Footer */
        .card-footer-text {
            text-align: center;
            color: rgba(255,255,255,0.45);
            font-size: 0.78rem;
            margin-top: 22px;
        }

        @media (max-width: 480px) {
            .login-card { padding: 28px 24px; }
            .logo-ring { width: 90px; height: 90px; }
            .logo-ring img { width: 68px; height: 68px; }
            .school-name { font-size: 1.05rem; }
        }
    </style>
</head>
<body>
    <!-- Animated background -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>
    <div class="particles" id="particles"></div>

    <div class="login-wrapper">
        <!-- Logo -->
        <div class="logo-area">
            <div class="logo-ring">
                <img src="img/logosmk.png" alt="Logo SMK N 2 Magelang">
            </div>
            <h1 class="school-name">SMK NEGERI 2 MAGELANG</h1>
            <p class="school-sub">Sistem Informasi Presensi Ekstrakurikuler</p>
        </div>

        <!-- Login Card -->
        <div class="login-card">
            <h2 class="card-title">Masuk ke Sistem</h2>

            <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login_proses.php" novalidate>
                <div class="form-group">
                    <label class="form-label" for="username">Username / NIS</label>
                    <div class="input-wrap">
                        <i class="fas fa-user input-icon"></i>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="Masukkan username atau NIS"
                            autocomplete="username"
                            required>
                    </div>
                    <div class="invalid-feedback" id="usernameError">Username harus diisi</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock input-icon"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required>
                        <button type="button" class="toggle-pw" id="togglePw" title="Tampilkan/sembunyikan password" aria-label="Toggle password visibility">
                            <i class="far fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback" id="passwordError">Password harus diisi</div>
                </div>

                <button type="submit" class="btn-login" id="submitBtn">
                    <span class="btn-spinner" id="btnSpinner"></span>
                    <i class="fas fa-sign-in-alt" id="btnIcon"></i>
                    <span id="btnText">Masuk</span>
                </button>

                <div class="info-panel">
                    <p>
                        <strong>Admin/Pembina:</strong> Gunakan username &amp; password akun Anda.<br>
                        <strong>Siswa:</strong> Username = NIS, Password = password akun Anda.<br>
                        Hubungi administrator jika lupa password.
                    </p>
                </div>
            </form>

            <p class="card-footer-text">© <?= date('Y') ?> Presensi Ekstrakurikuler — SMK Negeri 2 Magelang</p>
        </div>
    </div>

    <script>
    // Particles
    (function() {
        const container = document.getElementById('particles');
        for (let i = 0; i < 50; i++) {
            const p = document.createElement('div');
            p.className = 'particle';
            p.style.cssText = `
                left:${Math.random()*100}%;
                top:${Math.random()*100}%;
                animation-delay:${Math.random()*4}s;
                animation-duration:${3+Math.random()*4}s;
                width:${2+Math.random()*3}px;
                height:${2+Math.random()*3}px;
                opacity:${0.2+Math.random()*0.5};
            `;
            container.appendChild(p);
        }
    })();

    // Password toggle
    const togglePw  = document.getElementById('togglePw');
    const pwInput   = document.getElementById('password');
    const eyeIcon   = document.getElementById('eyeIcon');
    togglePw.addEventListener('click', () => {
        const isHidden = pwInput.type === 'password';
        pwInput.type  = isHidden ? 'text' : 'password';
        eyeIcon.className = isHidden ? 'far fa-eye-slash' : 'far fa-eye';
    });

    // Form validation
    const form      = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    const btnSpinner= document.getElementById('btnSpinner');
    const btnIcon   = document.getElementById('btnIcon');
    const btnText   = document.getElementById('btnText');

    form.addEventListener('submit', function(e) {
        let valid = true;
        const username = document.getElementById('username');
        const password = pwInput;
        const uErr     = document.getElementById('usernameError');
        const pErr     = document.getElementById('passwordError');

        [username, password].forEach(el => {
            el.classList.remove('is-invalid');
        });
        uErr.style.display = 'none';
        pErr.style.display = 'none';

        if (!username.value.trim()) {
            username.classList.add('is-invalid');
            uErr.style.display = 'block';
            valid = false;
        }
        if (!password.value.trim() || password.value.length < 3) {
            password.classList.add('is-invalid');
            pErr.textContent = password.value.trim() ? 'Password terlalu pendek' : 'Password harus diisi';
            pErr.style.display = 'block';
            valid = false;
        }

        if (!valid) { e.preventDefault(); return; }

        submitBtn.disabled  = true;
        btnSpinner.style.display = 'block';
        btnIcon.style.display    = 'none';
        btnText.textContent = 'Memproses...';
    });

    // Remove error on input
    document.querySelectorAll('.form-control').forEach(el => {
        el.addEventListener('input', () => {
            el.classList.remove('is-invalid');
            const errEl = document.getElementById(el.id + 'Error');
            if (errEl) errEl.style.display = 'none';
            if (submitBtn.disabled) {
                submitBtn.disabled = false;
                btnSpinner.style.display = 'none';
                btnIcon.style.display    = '';
                btnText.textContent = 'Masuk';
            }
        });
    });
    </script>
</body>
</html>