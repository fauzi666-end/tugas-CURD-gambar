<?php
session_start();
require 'db.php';
require 'image_helper.php';

// Proteksi: Hanya Admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Ambil detail user
    $stmt = $conn->prepare("SELECT id, username, role, profile_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
} else {
    header("Location: dashboard.php");
    exit;
}

if (!$user) {
    header("Location: dashboard.php?msg=" . urlencode("User tidak ditemukan!"));
    exit;
}

$user_image = getProfileImage($user['profile_image'] ?? 'default.png', $user['username']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail User - <?php echo htmlspecialchars($user['username']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .header { border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 25px; }
        h1 { margin: 0; color: #1a73e8; font-size: 22px; }
        
        .detail-item { margin-bottom: 20px; }
        .label { font-weight: bold; color: #666; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px; display: block; }
        .value { font-size: 1.1em; color: #111; }
        
        .badge { display: inline-block; padding: 4px 12px; border-radius: 15px; font-size: 0.85em; font-weight: bold; }
        .admin-badge { background: #fce8e6; color: #d93025; }
        .user-badge { background: #e8f0fe; color: #1967d2; }
        
        .back-btn { display: inline-block; margin-top: 20px; padding: 8px 18px; background-color: #5f6368; color: white; text-decoration: none; border-radius: 6px; transition: 0.2s; }
        .back-btn:hover { background-color: #3c4043; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Detail Pengguna</h1>
        </div>
        
        <div style="text-align: center; margin-bottom: 25px;">
            <img src="<?php echo $user_image; ?>" alt="Profile" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #1a73e8;">
        </div>
        
        <div class="detail-item">
            <span class="label">ID Pengguna</span>
            <span class="value">#<?php echo $user['id']; ?></span>
        </div>
        
        <div class="detail-item">
            <span class="label">Username</span>
            <span class="value"><?php echo htmlspecialchars($user['username']); ?></span>
        </div>
        
        <div class="detail-item">
            <span class="label">Role / Hak Akses</span>
            <span class="value">
                <span class="badge <?php echo $user['role'] === 'admin' ? 'admin-badge' : 'user-badge'; ?>">
                    <?php echo ucfirst($user['role']); ?>
                </span>
            </span>
        </div>

        <a href="dashboard.php" class="back-btn">Kembali ke Dashboard</a>
    </div>
</body>
</html>
