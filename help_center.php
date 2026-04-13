<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Bantuan - JoksApp</title>
    <style>
        :root { --primary-color: #4f46e5; --bg-color: #f9fafb; --card-bg: #ffffff; --text-main: #111827; --text-muted: #6b7280; --border-color: #e5e7eb; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-color); color: var(--text-main); line-height: 1.6; }
        .container { max-width: 600px; margin: 3rem auto; padding: 0 1.5rem; }
        .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; font-size: 1.5rem; color: var(--primary-color); border-bottom: 2px solid var(--border-color); padding-bottom: 0.5rem; }
        .faq-item { margin-bottom: 1.5rem; }
        .faq-question { font-weight: 600; color: var(--text-main); margin-bottom: 0.25rem; }
        .faq-answer { color: var(--text-muted); font-size: 0.875rem; }
        .btn-back { display: inline-block; margin-top: 1rem; padding: 0.5rem 1rem; background: var(--primary-color); color: white; text-decoration: none; border-radius: 6px; font-weight: 600; }
        .btn-back:hover { background: #4338ca; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Pusat Bantuan</h1>
            
            <div class="faq-item">
                <div class="faq-question">Bagaimana cara mengganti password?</div>
                <div class="faq-answer">Anda dapat mengganti password melalui menu "Ganti Password" yang ada di Dashboard pada bagian Menu Cepat.</div>
            </div>

            <div class="faq-item">
                <div class="faq-question">Apa itu fitur "Remember Me"?</div>
                <div class="faq-answer">Fitur ini memungkinkan Anda untuk tetap masuk ke sistem meskipun browser ditutup, selama jangka waktu tertentu (7 hari).</div>
            </div>

            <div class="faq-item">
                <div class="faq-question">Bagaimana cara menghapus akun?</div>
                <div class="faq-answer">Untuk penghapusan akun, silakan hubungi Administrator sistem melalui email support@authapp.com.</div>
            </div>

            <div class="faq-item">
                <div class="faq-question">Lupa password?</div>
                <div class="faq-answer">Jika Anda lupa password, silakan hubungi admin untuk melakukan reset password akun Anda.</div>
            </div>

            <a href="dashboard.php" class="btn-back">Kembali ke Dashboard</a>
        </div>
    </div>
</body>
</html>
