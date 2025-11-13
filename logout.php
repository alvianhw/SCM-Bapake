<?php
// Fungsi start_session ada di functions.php, tapi panggil manual di sini
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Hapus semua variabel session
$_SESSION = array();

// Hancurkan session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect ke halaman login dengan pesan sukses
header('Location: index.php?success=' . urlencode('Anda telah berhasil logout.'));
exit;
?>