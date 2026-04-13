<?php
session_start();
require 'db.php';
require 'image_helper.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_username = $_POST['new_username'];

    if (empty($new_username)) {
        $error = "Username tidak boleh kosong!";
    } else {
        // Ambil data user lama
        $stmt_old = $conn->prepare("SELECT profile_image, profile_thumb FROM users WHERE username = ?");
        $stmt_old->bind_param("s", $username);
        $stmt_old->execute();
        $old_user_data = $stmt_old->get_result()->fetch_assoc();
        $stmt_old->close();

        $image_name = $old_user_data['profile_image'];
        $thumb_name = $old_user_data['profile_thumb'];

        // Cek apakah upload foto baru
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $target_dir = "uploads/";
            $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
            $new_image_name = time() . "_" . $new_username . "." . $file_extension;
            $new_thumb_name = "thumb_" . $new_image_name;
            $target_file = $target_dir . $new_image_name;
            $thumb_file = $target_dir . $new_thumb_name;

            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                // Hapus foto lama jika bukan default
                if ($image_name !== 'default.png' && file_exists($target_dir . $image_name)) {
                    unlink($target_dir . $image_name);
                }
                // Hapus thumb lama jika bukan default
                if ($thumb_name !== 'default_thumb.png' && file_exists($target_dir . $thumb_name)) {
                    unlink($target_dir . $thumb_name);
                }

                // Buat thumbnail baru
                createThumbnail($target_file, $thumb_file, 100, 100);

                $image_name = $new_image_name;
                $thumb_name = $new_thumb_name;
            }
        }

        $stmt = $conn->prepare("UPDATE users SET username = ?, profile_image = ?, profile_thumb = ? WHERE username = ?");
        $stmt->bind_param("ssss", $new_username, $image_name, $thumb_name, $username);
        if ($update_result = $stmt->execute()) {
            $_SESSION['username'] = $new_username;
            $username = $new_username;
            $success = "Profil berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui profil. Username mungkin sudah digunakan.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - AuthApp</title>
    <style>
        :root { --primary-color: #4f46e5; --bg-color: #f9fafb; --card-bg: #ffffff; --text-main: #111827; --text-muted: #6b7280; --border-color: #e5e7eb; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-color); color: var(--text-main); display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 2rem; width: 100%; max-width: 400px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; font-size: 1.25rem; color: var(--primary-color); }
        .form-group { margin-bottom: 1rem; }
        label { display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.5rem; }
        input { width: 100%; padding: 0.625rem; border: 1px solid var(--border-color); border-radius: 6px; box-sizing: border-box; }
        .profile-img-preview { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 2px solid var(--primary-color); }
        .btn { width: 100%; padding: 0.625rem; background: var(--primary-color); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn:hover { background: #4338ca; }
        .btn-secondary { background: white; color: var(--text-main); border: 1px solid var(--border-color); margin-top: 0.5rem; display: block; text-align: center; text-decoration: none; font-size: 0.875rem; }
        .alert { padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.875rem; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
    </style>
</head>
<body>
    <?php
    // Ambil foto profil terbaru
    $stmt_img = $conn->prepare("SELECT profile_image FROM users WHERE username = ?");
    $stmt_img->bind_param("s", $username);
    $stmt_img->execute();
    $img_data = $stmt_img->get_result()->fetch_assoc();
    $current_image = getProfileImage($img_data['profile_image'] ?? 'default.png', $username);
    $stmt_img->close();
    ?>
    <div class="card">
        <h2>Edit Profil</h2>
        <?php if ($error) echo "<div class='alert alert-error'>$error</div>"; ?>
        <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>
        <form action="" method="POST" enctype="multipart/form-data">
            <div style="text-align: center;">
                <img src="<?php echo $current_image; ?>" alt="Profile" class="profile-img-preview">
            </div>
            <div class="form-group">
                <label>Ganti Foto Profil</label>
                <input type="file" name="profile_image" accept="image/*">
            </div>
            <div class="form-group">
                <label>Username Baru</label>
                <input type="text" name="new_username" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            <button type="submit" class="btn">Simpan Perubahan</button>
            <a href="dashboard.php" class="btn-secondary">Kembali</a>
        </form>
    </div>
</body>
</html>
