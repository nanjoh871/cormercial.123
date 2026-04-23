<?php
// Secure include - prevent direct access
if (!defined('APP_ENTRY')) define('APP_ENTRY', true);
require_once __DIR__ . '/config.php';

// Get cart count securely
function getCartCount() {
    $count = 0;
    $sessionId = session_id();
    
    try {
        $pdo = getDBConnection();
        
        // For logged-in users
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("
                SELECT SUM(quantity) as total 
                FROM cart 
                WHERE user_id = :user_id
            ");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
        } 
        // For guests
        else {
            if (empty($sessionId)) session_regenerate_id(true);
            $stmt = $pdo->prepare("
                SELECT SUM(quantity) as total 
                FROM cart 
                WHERE session_id = :session_id
            ");
            $stmt->execute(['session_id' => session_id()]);
        }
        
        $result = $stmt->fetch();
        $count = $result['total'] ?? 0;
    } catch (Exception $e) {
        error_log("Cart count error: " . $e->getMessage());
    }
    
    return max(0, (int)$count);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= APP_NAME ?> - Marketplace for local businesses">
    <title><?= APP_NAME ?> - <?= $page_title ?? 'Home' ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css?v=<?= time() ?>">
    <link rel="icon" href="<?= ASSETS_URL ?>/images/favicon.ico">
    <!-- Preconnect to important origins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <!-- Accessibility: Skip to content link -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
</head>
<body>
    <header class="navbar" role="banner">
        <div class="container nav-container">
            <a href="<?= BASE_URL ?>" class="logo" aria-label="<?= APP_NAME ?> Home">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <?= APP_NAME ?>
            </a>
            
            <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="navLinks">
                <span>☰</span>
            </button>
            
            <nav class="nav-links" id="navLinks" role="navigation">
                <a href="<?= BASE_URL ?>" <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : '' ?>>Home</a>
                <a href="<?= BASE_URL ?>/shop.php" <?= basename($_SERVER['PHP_SELF']) == 'shop.php' ? 'class="active"' : '' ?>>Products</a>
                <a href="<?= BASE_URL ?>/about.php" <?= basename($_SERVER['PHP_SELF']) == 'about.php' ? 'class="active"' : '' ?>>About</a>
                <a href="<?= BASE_URL ?>/contact.php" <?= basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'class="active"' : '' ?>>Contact</a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_role'] === 'seller'): ?>
                        <a href="<?= BASE_URL ?>/seller/dashboard.php">My Products</a>
                    <?php endif; ?>
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <a href="<?= BASE_URL ?>/admin/index.php">Admin</a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/cart.php" class="hidden-mobile">Cart</a>
                    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-secondary hidden-mobile">Logout</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="hidden-mobile">Login</a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn hidden-mobile">Register</a>
                <?php endif; ?>
            </nav>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>/cart.php" class="cart-icon" aria-label="Shopping cart">
                    🛒
                    <?php $cartCount = getCartCount(); ?>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-count" aria-label="<?= $cartCount ?> items in cart"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main id="main-content" class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>