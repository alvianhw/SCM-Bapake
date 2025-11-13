<?php
require_once 'config.php';
// Functions tidak dibutuhkan langsung, tapi perlu start_session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error_msg = 'Username dan password wajib diisi.';
    } else {
        // [PERUBAHAN] Ambil juga nama_lengkap
        $stmt = $db->prepare("SELECT id_user, password_hash, role, nama_lengkap FROM users WHERE CONVERT(username USING utf8) = ?");
        if (!$stmt) {
             $error_msg = "Database error (prepare): " . $db->error;
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password_hash'])) {
                    // Password benar, set session
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $user['role'];
                    // [BARU] Simpan nama lengkap ke session
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?? $username; // Fallback ke username jika nama kosong

                    session_regenerate_id(true);
                    header('Location: dashboard.php'); // Redirect ke dashboard
                    exit;
                } else {
                    $error_msg = 'Username atau password salah.';
                }
            } else {
                $error_msg = 'Username atau password salah.';
            }
            $stmt->close();
        }
    }
} else {
    header('Location: index.php'); // Redirect jika bukan POST
    exit;
}

// Redirect kembali ke login jika ada error
if (!empty($error_msg)) {
    header('Location: index.php?error=' . urlencode($error_msg));
    exit;
}

$db->close();
?>