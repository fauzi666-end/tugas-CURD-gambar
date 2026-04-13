<?php
require 'db.php';
require 'image_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Enkripsi password menggunakan password_hash()
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Proses Upload Gambar
    $image_name = 'default.png'; 
    $thumb_name = 'default_thumb.png'; 

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "uploads/";
        $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
        $image_name = time() . "_" . $username . "." . $file_extension;
        $thumb_name = "thumb_" . $image_name;
        $target_file = $target_dir . $image_name;
        $thumb_file = $target_dir . $thumb_name;

        // Pindahkan file ke folder uploads
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            // Buat thumbnail
            createThumbnail($target_file, $thumb_file, 100, 100);
        } else {
            $image_name = 'default.png';
            $thumb_name = 'default_thumb.png';
        }
    }

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO users (username, password, profile_image, profile_thumb) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $hashed_password, $image_name, $thumb_name);

    if ($stmt->execute()) {
        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pengguna</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f4f4f4; }
        .register-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); width: 300px; }
        .register-container h2 { text-align: center; }
        .register-container input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .register-container button { width: 100%; padding: 10px; background-color: #28a745; border: none; color: white; border-radius: 4px; cursor: pointer; }
        .register-container button:hover { background-color: #218838; }
        .login-link { text-align: center; margin-top: 10px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Registrasi</h2>
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <div style="margin-bottom: 15px;">
                <label style="font-size: 0.8em; color: #666; display: block; margin-bottom: 5px;">Foto Profil (Opsional)</label>
                <input type="file" name="profile_image" accept="image/*" style="padding: 5px; font-size: 0.8em;">
            </div>
            <button type="submit">Daftar</button>
        </form>
        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</body>
</html>
