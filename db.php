<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'auth_system';

// Koneksi ke MySQL (tanpa memilih database dulu untuk memastikan database ada)
$conn = new mysqli($host, $user, $pass);

// Periksa koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Buat database jika belum ada
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    // Gunakan database yang sudah dibuat
    $conn->select_db($dbname);
    
    // Buat tabel users jika belum ada
    $sql_table = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        profile_image VARCHAR(255) DEFAULT 'default.png',
        profile_thumb VARCHAR(255) DEFAULT 'default_thumb.png'
    )";
    
    if ($conn->query($sql_table) === TRUE) {
        // Cek apakah kolom role sudah ada (jika tabel sudah dibuat sebelumnya tanpa role)
        $check_role = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
        if ($check_role->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD role ENUM('admin', 'user') DEFAULT 'user'");
        }

        // Cek apakah kolom profile_image sudah ada
        $check_image = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
        if ($check_image->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD profile_image VARCHAR(255) DEFAULT 'default.png'");
        }

        // Cek apakah kolom profile_thumb sudah ada
        $check_thumb = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_thumb'");
        if ($check_thumb->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD profile_thumb VARCHAR(255) DEFAULT 'default_thumb.png'");
        }

        // Buat akun admin default jika belum ada
        $check_admin = $conn->query("SELECT * FROM users WHERE role = 'admin'");
        if ($check_admin->num_rows == 0) {
            $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (username, password, role) VALUES ('admin', '$admin_pass', 'admin')");
        }
    } else {
        echo "Error creating table: " . $conn->error;
    }
} else {
    echo "Error creating database: " . $conn->error;
}
?>
