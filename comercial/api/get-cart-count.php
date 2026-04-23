<?php
define('APP_ENTRY', true);
header('Content-Type: application/json');
require_once '../includes/config.php';

try {
    $count = 0;
    $sessionId = session_id();
    
    if (isset($_SESSION['user_id'])) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $result = $stmt->fetch();
        $count = (int)($result['total'] ?? 0);
    } elseif (!empty($sessionId)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = :session_id");
        $stmt->execute(['session_id' => $sessionId]);
        $result = $stmt->fetch();
        $count = (int)($result['total'] ?? 0);
    }
    
    echo json_encode([
        'success' => true,
        'count' => max(0, $count)
    ]);
    
} catch (Exception $e) {
    error_log("Cart count API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'count' => 0,
        'error' => 'Erro ao obter contagem do carrinho'
    ]);
}
?>