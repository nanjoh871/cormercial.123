<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $_SESSION['error'] = "Método não permitido.";
    redirect('cart.php');
}

requireLogin();

$cartId = (int)($_GET['id'] ?? 0);

if ($cartId > 0) {
    try {
        $pdo = getDBConnection();
        
        // Verify cart item belongs to user
        $stmt = $pdo->prepare("
            SELECT id FROM cart 
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            'id' => $cartId,
            'user_id' => $_SESSION['user_id']
        ]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = :id");
            $stmt->execute(['id' => $cartId]);
            $_SESSION['success'] = "Item removido do carrinho.";
        } else {
            $_SESSION['error'] = "Item não encontrado.";
        }
    } catch (Exception $e) {
        error_log("Remove from cart error: " . $e->getMessage());
        $_SESSION['error'] = "Erro ao remover item.";
    }
}

redirect('cart.php');
?>