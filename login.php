<?php
session_start();
require 'db.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['username']) || isset($_COOKIE['username'])) {
    if (isset($_COOKIE['username']) && !isset($_SESSION['username'])) {
        $user_cookie = $_COOKIE['username'];
        $stmt = $conn->prepare("SELECT username, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $user_cookie);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($u = $res->fetch_assoc()) {
            $_SESSION['username'] = $u['username'];
            $_SESSION['role'] = $u['role'];
        }
        $stmt->close();
    }
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    // Cari user di database
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Verifikasi password menggunakan password_verify()
        if (password_verify($password, $user['password'])) {
            // Berhasil login, set session
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Jika Remember Me dicentang, set cookie (berlaku 7 hari)
            if ($remember) {
                setcookie('username', $user['username'], time() + (7 * 24 * 60 * 60), "/");
            }

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AuthApp Pro</title>
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-dark: #111827;
            --text-muted: #6b7280;
            --border: #e2e8f0;
            --radius: 12px;
            --shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -2px rgb(0 0 0 / 0.05);
        }
        body { 
            font-family: 'Inter', system-ui, sans-serif; 
            background-color: var(--bg-body); 
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.1) 0px, transparent 50%), 
                radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.1) 0px, transparent 50%);
            margin: 0; padding: 0; 
            display: flex; justify-content: center; align-items: center; 
            min-height: 100vh;
        }
        .login-container { 
            background: var(--bg-card); 
            padding: 2.5rem; 
            border-radius: var(--radius); 
            box-shadow: var(--shadow); 
            width: 100%; max-width: 400px; 
            border: 1px solid var(--border);
        }
        .brand { text-align: center; margin-bottom: 2rem; }
        .brand svg { color: var(--primary); margin-bottom: 0.5rem; }
        .brand h2 { margin: 0; font-size: 1.5rem; font-weight: 800; color: var(--text-dark); letter-spacing: -0.025em; }
        .brand p { margin: 0.5rem 0 0; color: var(--text-muted); font-size: 0.875rem; }

        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; font-size: 0.875rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; }
        .input-wrapper { position: relative; }
        .input-wrapper input { 
            width: 100%; padding: 0.75rem 1rem; 
            border: 1px solid var(--border); border-radius: 10px; 
            box-sizing: border-box; font-size: 0.95rem; transition: 0.2s;
            background: #fcfcfd;
        }
        .input-wrapper input:focus { 
            outline: none; border-color: var(--primary); 
            background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .remember-me { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
        .checkbox-group { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: var(--text-muted); cursor: pointer; }
        .checkbox-group input { cursor: pointer; }

        .btn-login { 
            width: 100%; padding: 0.75rem; 
            background: var(--primary); color: white; 
            border: none; border-radius: 10px; 
            font-size: 1rem; font-weight: 700; cursor: pointer; 
            transition: 0.2s; box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.4);
        }
        .btn-login:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .btn-login:active { transform: translateY(0); }

        .register-link { text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--text-muted); }
        .register-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .register-link a:hover { text-decoration: underline; }

        .error-alert { 
            background: #fef2f2; border: 1px solid #fee2e2; color: #b91c1c; 
            padding: 0.75rem; border-radius: 8px; font-size: 0.875rem; 
            margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="brand">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <h2>Selamat Datang</h2>
            <p>Silakan masuk ke akun AuthApp Pro Anda</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="error-alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-wrapper">
                    <input type="text" name="username" id="username" placeholder="Masukkan username" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                </div>
            </div>
            <div class="remember-me">
                <label class="checkbox-group">
                    <input type="checkbox" name="remember" id="remember">
                    Ingat saya
                </label>
                <a href="#" style="font-size: 0.875rem; color: var(--primary); text-decoration: none;">Lupa password?</a>
            </div>
            <button type="submit" class="btn-login">Masuk Sekarang</button>
        </form>

        <div class="register-link">
            Belum punya akun? <a href="register.php">Daftar Akun Baru</a>
        </div>
    </div>
</body>
</html>
