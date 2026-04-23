<?php
// Helper functions for the application

/**
 * Format currency to Brazilian Real
 */
function formatCurrency($amount) {
    return 'R$ ' . number_format($amount, 2, ',', '.');
}

/**
 * Get user's cart items
 */
function getCartItems($userId = null) {
    try {
        $pdo = getDBConnection();
        $sessionId = session_id();
        
        if ($userId) {
            $stmt = $pdo->prepare("
                SELECT c.*, p.name, p.price, p.image_path, p.stock
                FROM cart c
                INNER JOIN products p ON c.product_id = p.id
                WHERE c.user_id = :user_id AND p.status = 'active'
            ");
            $stmt->execute(['user_id' => $userId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT c.*, p.name, p.price, p.image_path, p.stock
                FROM cart c
                INNER JOIN products p ON c.product_id = p.id
                WHERE c.session_id = :session_id AND p.status = 'active'
            ");
            $stmt->execute(['session_id' => $sessionId]);
        }
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Get cart items error: " . $e->getMessage());
        return [];
    }
}

/**
 * Calculate cart total
 */
function getCartTotal($userId = null) {
    $items = getCartItems($userId);
    $total = 0;
    
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    return $total;
}

/**
 * Get order status label with badge
 */
function getOrderStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pendente</span>',
        'processing' => '<span class="badge badge-info">Processando</span>',
        'shipped' => '<span class="badge badge-primary">Enviado</span>',
        'delivered' => '<span class="badge badge-success">Entregue</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelado</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Truncate text with ellipsis
 */
function truncateText($text, $length = 100, $ellipsis = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $ellipsis;
}

/**
 * Generate unique filename for uploads
 */
function generateUniqueFilename($originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    return uniqid('upload_') . '_' . time() . '.' . $extension;
}

/**
 * Validate image file
 */
function validateImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $fileType = mime_content_type($file['tmp_name']);
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    
    if (!in_array($fileType, $allowedTypes)) {
        return false;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    return true;
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Get user error: " . $e->getMessage());
        return null;
    }
}

/**
 * Check if user is seller
 */
function isSeller($userId = null) {
    if ($userId === null && isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
    }
    
    if (!$userId) {
        return false;
    }
    
    $user = getUserById($userId);
    return $user && $user['role'] === 'seller';
}

/**
 * Check if user is admin
 */
function isAdmin($userId = null) {
    if ($userId === null && isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
    }
    
    if (!$userId) {
        return false;
    }
    
    $user = getUserById($userId);
    return $user && $user['role'] === 'admin';
}
?>