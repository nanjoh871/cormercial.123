<?php
define('APP_ENTRY', true);
header('Content-Type: application/json');
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

try {
    // Verify CSRF token from header (for AJAX)
    $csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCSRFToken($csrfHeader)) {
        throw new Exception('Token de segurança inválido');
    }
    
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if ($productId <= 0 || $quantity <= 0) {
        throw new Exception('Dados inválidos');
    }
    
    // Get product details and verify stock
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT id, price, stock, name 
        FROM products 
        WHERE id = :id AND status = 'active' AND stock >= :quantity
    ");
    $stmt->execute(['id' => $productId, 'quantity' => $quantity]);
    $product = $stmt->fetch();
    
    if (!$product) {
        throw new Exception('Produto não disponível ou estoque insuficiente');
    }
    
    // Determine user/session identifier
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = session_id();
    if (empty($sessionId)) session_regenerate_id(true);
    
    // Check existing cart item
    $stmt = $pdo->prepare("
        SELECT id, quantity FROM cart 
        WHERE " . ($userId ? "user_id = :user_id" : "session_id = :session_id") . " 
        AND product_id = :product_id
    ");
    
    $params = [
        'product_id' => $productId,
        ($userId ? 'user_id' : 'session_id') => ($userId ? $userId : session_id())
    ];
    
    $stmt->execute($params);
    $existingItem = $stmt->fetch();
    
    if ($existingItem) {
        // Update quantity if within stock limits
        $newQuantity = min($existingItem['quantity'] + $quantity, $product['stock']);
        $stmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = :quantity 
            WHERE id = :id
        ");
        $stmt->execute(['quantity' => $newQuantity, 'id' => $existingItem['id']]);
    } else {
        // Insert new cart item
        $stmt = $pdo->prepare("
            INSERT INTO cart (user_id, session_id, product_id, quantity) 
            VALUES (:user_id, :session_id, :product_id, :quantity)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'session_id' => session_id(),
            'product_id' => $productId,
            'quantity' => min($quantity, $product['stock'])
        ]);
    }
    
    // Get updated cart count
    $stmt = $pdo->prepare("
        SELECT SUM(quantity) as total FROM cart 
        WHERE " . ($userId ? "user_id = :user_id" : "session_id = :session_id")
    );
    $stmt->execute([
        ($userId ? 'user_id' : 'session_id') => ($userId ? $userId : session_id())
    ]);
    $cartTotal = $stmt->fetch()['total'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'message' => 'Produto adicionado ao carrinho!',
        'cart_count' => (int)$cartTotal,
        'product_name' => htmlspecialchars($product['name'])
    ]);
    
} catch (Exception $e) {
    error_log("Add to cart error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>