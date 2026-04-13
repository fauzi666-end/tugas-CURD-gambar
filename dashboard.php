<?php
session_start();
require 'db.php';
require 'image_helper.php';

// Proteksi Halaman Dashboard: Cek Session dan Cookie
if (!isset($_SESSION['username'])) {
    if (isset($_COOKIE['username'])) {
        // Jika session tidak ada tapi cookie ada, set session kembali (Remember Me)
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
    } else {
        header("Location: login.php");
        exit;
    }
}

$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'user';

// Ambil data user yang sedang login
$stmt_me = $conn->prepare("SELECT profile_image, profile_thumb FROM users WHERE username = ?");
$stmt_me->bind_param("s", $username);
$stmt_me->execute();
$me = $stmt_me->get_result()->fetch_assoc();
$profile_img = getProfileImage($me['profile_image'] ?? 'default.png', $username);
$profile_thumb = getProfileImage($me['profile_thumb'] ?? 'default_thumb.png', $username);
$stmt_me->close();

// Ambil statistik jika login sebagai admin
$stats = [];
$users = [];
if ($role === 'admin') {
    // Statistik sederhana
    $res_total = $conn->query("SELECT COUNT(*) as total FROM users");
    $stats['total'] = $res_total->fetch_assoc()['total'];
    
    $res_admin = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'");
    $stats['admin'] = $res_admin->fetch_assoc()['total'];
    
    $res_user = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stats['user'] = $res_user->fetch_assoc()['total'];

    // List user
    $result = $conn->query("SELECT id, username, role, profile_image, profile_thumb FROM users");
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo ucfirst($role); ?></title>
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #64748b;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-dark: #0f172a;
            --text-light: #64748b;
            --border: #e2e8f0;
            --radius: 12px;
            --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }
        body { 
            font-family: 'Inter', system-ui, sans-serif; 
            background-color: var(--bg-body); 
            background-image: radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.05) 0px, transparent 50%), radial-gradient(at 100% 0%, rgba(99, 102, 241, 0.05) 0px, transparent 50%);
            margin: 0; padding: 0; color: var(--text-dark); 
            min-height: 100vh;
        }
        
        /* Navbar */
        .navbar { 
            background: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border); 
            padding: 0.75rem 2rem; 
            display: flex; justify-content: space-between; align-items: center; 
            position: sticky; top: 0; z-index: 50; 
        }
        .navbar h1 { font-size: 1.5rem; margin: 0; font-weight: 800; letter-spacing: -0.025em; color: var(--primary); display: flex; align-items: center; gap: 0.5rem; }
        .nav-links { display: flex; align-items: center; gap: 1rem; }
        .nav-profile-img { width: 36px; height: 32px; border-radius: 10px; object-fit: cover; border: 2px solid var(--primary); }
        
        .main-content { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }
        
        /* Cards */
        .card { 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: var(--radius); 
            padding: 1.5rem; margin-bottom: 1.5rem; 
            box-shadow: var(--shadow);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1); }
        .card-header { border-bottom: 1px solid var(--border); margin-bottom: 1.25rem; padding-bottom: 0.75rem; font-weight: 700; font-size: 1.1rem; color: var(--text-dark); display: flex; align-items: center; gap: 0.5rem; }
        
        .badge { font-size: 0.75rem; font-weight: 600; padding: 0.35rem 0.85rem; border-radius: 8px; text-transform: uppercase; letter-spacing: 0.025em; }
        .badge-admin { background: #fee2e2; color: #b91c1c; }
        .badge-user { background: #e0e7ff; color: #4338ca; }
        
        /* Welcome Section */
        .welcome-card { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; }
        .welcome-card .card-header { color: white; border-color: rgba(255,255,255,0.2); }
        .welcome-card p { color: rgba(255,255,255,0.9); }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 2rem; }
        .stat-item { text-align: left; padding: 1.25rem; }
        .stat-label { font-size: 0.875rem; color: var(--text-light); font-weight: 500; display: block; margin-bottom: 0.5rem; }
        .stat-value { font-size: 1.875rem; font-weight: 800; color: var(--primary); }
        
        /* Info Grid */
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; margin-bottom: 2rem; }
        
        /* Table */
        .table-container { overflow-x: auto; border-radius: var(--radius); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 0.75rem; text-transform: uppercase; color: var(--text-light); font-weight: 700; padding: 1rem; background: #f8fafc; border-bottom: 2px solid var(--border); }
        td { padding: 1rem; border-bottom: 1px solid var(--border); font-size: 0.925rem; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        
        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.625rem 1.25rem; border-radius: 10px; text-decoration: none; font-size: 0.875rem; font-weight: 600; transition: 0.2s; gap: 0.5rem; cursor: pointer; border: 1px solid transparent; }
        .btn-outline { border-color: var(--border); background: white; color: var(--text-dark); }
        .btn-outline:hover { background: #f1f5f9; border-color: var(--primary); color: var(--primary); }
        .btn-danger { color: #ef4444; border-color: #fee2e2; background: #fff; }
        .btn-danger:hover { background: #ef4444; color: white; border-color: #ef4444; }
        .btn-logout { background: #fee2e2; color: #b91c1c; border: none; }
        .btn-logout:hover { background: #fecaca; }
        
        .list-unstyled { list-style: none; padding: 0; margin: 0; }
        .list-unstyled li { padding: 0.75rem 0; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .list-unstyled li:last-child { border: none; }
        .list-unstyled a { transition: 0.2s; font-weight: 500; }
        .list-unstyled a:hover { padding-left: 4px; color: var(--primary-dark) !important; }
        
        footer { text-align: center; padding: 3rem 2rem; color: var(--text-light); font-size: 0.875rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            AuthApp
        </h1>
        <div class="nav-links">
            <img src="<?php echo $profile_thumb; ?>" alt="Profile" class="nav-profile-img">
            <span class="badge <?php echo $role === 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                <?php echo htmlspecialchars($username); ?>
            </span>
            <a href="logout.php" class="btn btn-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </nav>

    <div class="main-content">
        <?php if (isset($_GET['msg'])): ?>
            <div class="card" style="background: #f0fdf4; border-color: #bbf7d0; color: #166534; display: flex; align-items: center; gap: 0.75rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>

        <div class="card welcome-card">
            <div class="card-header">Dashboard Overview</div>
            <div style="display: flex; align-items: center; gap: 2rem; flex-wrap: wrap;">
                <img src="<?php echo $profile_img; ?>" alt="Profile" style="width: 90px; height: 90px; border-radius: 20px; object-fit: cover; border: 4px solid rgba(255,255,255,0.3); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.2);">
                <div style="flex: 1; min-width: 250px;">
                    <h2 style="margin: 0; font-size: 1.75rem; font-weight: 800;">Selamat Datang, <?php echo htmlspecialchars($username); ?>! 👋</h2>
                    <p style="margin: 0.5rem 0 0; font-size: 1rem; opacity: 0.9;">Senang melihat Anda kembali. Kelola profil dan data Anda melalui panel kontrol di bawah ini.</p>
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="card">
                <div class="card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Informasi Akun
                </div>
                <ul class="list-unstyled">
                    <li><span style="color: var(--text-light)">Username</span> <strong><?php echo htmlspecialchars($username); ?></strong></li>
                    <li><span style="color: var(--text-light)">Status Akun</span> <span class="badge <?php echo $role === 'admin' ? 'badge-admin' : 'badge-user'; ?>"><?php echo ucfirst($role); ?></span></li>
                </ul>
            </div>
            <div class="card">
                <div class="card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    Pengumuman
                </div>
                <ul class="list-unstyled" style="font-size: 0.875rem;">
                    <li style="color: var(--text-light)">Sistem baru saja diperbarui ke v2.0</li>
                    <li style="color: var(--text-light)">Fitur optimasi gambar kini aktif</li>
                </ul>
            </div>
            <div class="card">
                <div class="card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Menu Cepat
                </div>
                <ul class="list-unstyled">
                    <li><a href="change_password.php" style="text-decoration: none; color: var(--primary);">Ganti Password</a></li>
                    <li><a href="edit_profile.php" style="text-decoration: none; color: var(--primary);">Edit Profil</a></li>
                    <li><a href="help_center.php" style="text-decoration: none; color: var(--primary);">Pusat Bantuan</a></li>
                </ul>
            </div>
        </div>

        <?php if ($role === 'admin'): ?>
            <div class="stats-grid">
                <div class="card stat-item">
                    <span class="stat-label">Total Pengguna</span>
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                </div>
                <div class="card stat-item">
                    <span class="stat-label">Administrator</span>
                    <span class="stat-value"><?php echo $stats['admin']; ?></span>
                </div>
                <div class="card stat-item">
                    <span class="stat-label">Member Biasa</span>
                    <span class="stat-value"><?php echo $stats['user']; ?></span>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Manajemen Pengguna
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 60px;">Foto</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): 
                                $u_thumb = getProfileImage($u['profile_thumb'] ?? 'default_thumb.png', $u['username']);
                            ?>
                                <tr>
                                    <td>
                                        <img src="<?php echo $u_thumb; ?>" alt="Avatar" style="width: 32px; height: 32px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border);">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                                    <td>
                                        <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                            <?php echo ucfirst($u['role']); ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                                            <a href="view_user.php?id=<?php echo $u['id']; ?>" class="btn btn-outline" style="padding: 0.4rem 0.75rem; font-size: 0.75rem;">Detail</a>
                                            <?php if ($u['username'] !== $username): ?>
                                                <a href="delete_user.php?id=<?php echo $u['id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.75rem; font-size: 0.75rem;" onclick="return confirm('Hapus user ini?')">Hapus</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        &copy; <?php echo date('Y'); ?> <strong>AuthApp Pro</strong> &bull; Design by ModernUI
    </footer>
</body>
</html>
