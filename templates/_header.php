<?php
// Pastikan $page_title sudah didefinisikan
if (!isset($page_title)) {
    $page_title = "Sistem Manajemen Inventaris";
}
// Muat config & functions
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/src/functions.php';
// Pastikan session sudah dimulai
start_session_if_not_started();
// Dapatkan nama file saat ini untuk ID body
$body_id = 'page-' . basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Toko Bapake</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="img/favicon.png">

    <script src="js/menu.js" defer></script>
</head>
<body id="<?php echo $body_id; ?>">
    <header class="main-header">
        <div class="header-content container">
            <div class="logo-area">
                <img src="img/logo.png" alt="Logo Toko Bapake" class="logo">
                <div class="logo-text">
                    <h1>Toko Bapake</h1>
                    <span>Sistem Manajemen Inventaris</span>
                </div>
            </div>
            <button class="menu-toggle" aria-label="Toggle navigation menu">
            </button>
            <nav class="header-nav">
                <?php include 'navbar.php'; ?>
            </nav>
            <div class="menu-overlay"></div>
        </div>
    </header>

    <main class="container">
     <?php
     if (isset($_GET['error'])) { echo '<p class="message error" style="grid-column: 1 / -1;">' . htmlspecialchars(urldecode($_GET['error'])) . '</p>'; }
     if (isset($_GET['success'])) { echo '<p class="message success" style="grid-column: 1 / -1;">' . htmlspecialchars(urldecode($_GET['success'])) . '</p>'; }
     ?>