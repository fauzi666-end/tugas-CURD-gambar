<?php
session_start();

// Hapus semua data sesi
session_unset();
session_destroy();

// Hapus cookie dengan mengatur waktu kedaluwarsa ke masa lalu
if (isset($_COOKIE['username'])) {
    setcookie('username', '', time() - 3600, "/");
}

// Redirect ke halaman login
header("Location: login.php");
exit;
?>
