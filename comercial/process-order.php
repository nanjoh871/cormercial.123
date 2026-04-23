<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('shop.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = "Token de segurança inválido.";
    redirect('cart.php');
}

requireLogin();

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    $userId = $_SESSION['user_id'];
    $ordersData = $_POST['orders'] ?? [];
    $successfulOrders = 0;
    
    foreach ($ordersData as $order) {
        $sellerId = (int)($order['seller_id'] ?? 0);
        $total = (float)($order['total'] ?? 0);
        $shippingAddress = sanitizeInput($order['shipping_address'] ?? '');
        $paymentMethod = sanitizeInput($order['payment_method'] ?? '');
        $notes = sanitizeInput($order['notes'] ?? '');
        $items = $order['items'] ?? [];
        
        if ($sellerId <= 0 || $total <= 0 || empty($shippingAddress) || empty($paymentMethod)) {
            continue;
        }
        
        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total, status, shipping_address, payment_method, notes)
            VALUES (:user_id, :total, 'pending', :shipping_address, :payment_method, :notes)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'total' => $total,
            'shipping_address' => $shippingAddress,
            'payment_method' => $paymentMethod,
            'notes' => $notes
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        // Add order items and reduce stock
        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $quantity = (int)($item['quantity'] ?? 0);
            $price = (float)($item['price'] ?? 0);
            
            if ($productId <= 0 || $quantity <= 0) continue;
            
            // Add to order_items
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (:order_id, :product_id, :quantity, :price)
            ");
            $stmt->execute([
                'order_id' => $orderId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $price
            ]);
            
            // Reduce product stock
            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock = stock - :quantity 
                WHERE id = :product_id AND stock >= :quantity
            ");
            $stmt->execute([
                'quantity' => $quantity,
                'product_id' => $productId
            ]);
        }
        
        $successfulOrders++;
    }
    
    // Clear cart
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    
    $pdo->commit();
    
    if ($successfulOrders > 0) {
        $_SESSION['success'] = "Pedido(s) realizado(s) com sucesso! Você receberá um email de confirmação em breve.";
    } else {
        $_SESSION['error'] = "Nenhum pedido foi processado. Verifique os dados e tente novamente.";
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Order processing error: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao processar pedido. Tente novamente.";
}

redirect('index.php');
?>