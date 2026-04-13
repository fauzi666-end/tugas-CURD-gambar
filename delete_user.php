<?php
session_start();
require 'db.php';

// Proteksi: Hanya Admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Jangan biarkan admin menghapus dirinya sendiri
    $stmt_check = $conn->prepare("SELECT username, profile_image, profile_thumb FROM users WHERE id = ?");
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $res = $stmt_check->get_result();
    $user_to_delete = $res->fetch_assoc();
    $stmt_check->close();

    if ($user_to_delete && $user_to_delete['username'] !== $_SESSION['username']) {
        // Hapus file gambar jika bukan default
        if ($user_to_delete['profile_image'] !== 'default.png') {
            $image_path = "uploads/" . $user_to_delete['profile_image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        // Hapus file thumb jika bukan default
        if ($user_to_delete['profile_thumb'] !== 'default_thumb.png') {
            $thumb_path = "uploads/" . $user_to_delete['profile_thumb'];
            if (file_exists($thumb_path)) {
                unlink($thumb_path);
            }
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $msg = "User berhasil dihapus!";
        } else {
            $msg = "Gagal menghapus user.";
        }
        $stmt->close();
    } else {
        $msg = "Anda tidak bisa menghapus diri sendiri!";
    }
    
    header("Location: dashboard.php?msg=" . urlencode($msg));
    exit;
} else {
    header("Location: dashboard.php");
    exit;
}
?>
