<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';
$page_title = "Painel do Vendedor";

requireRole('seller');
?>
<?php
$sellerId = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();
    
    // Get product statistics
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM products 
        WHERE seller_id = :seller_id 
        GROUP BY status
    ");
    $stmt->execute(['seller_id' => $sellerId]);
    $productStats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get total products
    $totalProducts = array_sum($productStats);
    
    // Get recent products
    $stmt = $pdo->prepare("
        SELECT id, name, price, stock, status, image_path, created_at
        FROM products
        WHERE seller_id = :seller_id
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute(['seller_id' => $sellerId]);
    $recentProducts = $stmt->fetchAll();
    
    // Get recent messages
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as customer_name, p.name as product_name
        FROM messages m
        INNER JOIN users u ON m.sender_id = u.id
        LEFT JOIN products p ON m.product_id = p.id
        WHERE m.recipient_id = :seller_id
        ORDER BY m.created_at DESC
        LIMIT 5
    ");
    $stmt->execute(['seller_id' => $sellerId]);
    $recentMessages = $stmt->fetchAll();
    
    // Get order statistics (products sold)
    $stmt = $pdo->prepare("
        SELECT o.status, COUNT(*) as count, SUM(oi.quantity * oi.price) as total_value
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.id
        INNER JOIN products p ON oi.product_id = p.id
        WHERE p.seller_id = :seller_id
        GROUP BY o.status
    ");
    $stmt->execute(['seller_id' => $sellerId]);
    $orderStats = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Seller dashboard error: " . $e->getMessage());
    $productStats = $orderStats = [];
    $totalProducts = 0;
    $recentProducts = $recentMessages = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> Seller - <?= $page_title ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/seller-style.css?v=<?= time() ?>">
</head>
<body>
    <div class="seller-container">
        <?php include 'includes/seller-header.php'; ?>
        
        <main class="seller-main">
            <h1 class="seller-page-title">Bem-vindo, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h1>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-card-blue">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <div class="stat-label">Total de Produtos</div>
                        <div class="stat-value"><?= $totalProducts ?></div>
                        <div class="stat-detail">
                            Ativos: <?= $productStats['active'] ?? 0 ?> | 
                            Pendentes: <?= $productStats['pending'] ?? 0 ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-green">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <div class="stat-label">Produtos Ativos</div>
                        <div class="stat-value"><?= $productStats['active'] ?? 0 ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-orange">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-info">
                        <div class="stat-label">Pendentes de Aprovação</div>
                        <div class="stat-value"><?= $productStats['pending'] ?? 0 ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-purple">
                    <div class="stat-icon">💬</div>
                    <div class="stat-info">
                        <div class="stat-label">Mensagens Recentes</div>
                        <div class="stat-value"><?= count($recentMessages) ?></div>
                        <a href="messages.php" class="stat-link">Ver todas</a>
                    </div>
                </div>
            </div>
            
            <!-- Recent Products -->
            <div class="seller-grid">
                <div class="seller-card">
                    <div class="seller-card-header">
                        <h2 class="seller-card-title">Meus Produtos Recentes</h2>
                        <a href="products.php" class="btn btn-secondary btn-sm">Ver Todos</a>
                    </div>
                    
                    <?php if (count($recentProducts) > 0): ?>
                        <div class="products-list">
                            <?php foreach ($recentProducts as $product): ?>
                                <div class="product-item">
                                    <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                         alt="<?= htmlspecialchars($product['name']) ?>"
                                         class="product-item-img"
                                         onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                                    <div class="product-item-info">
                                        <h4><?= htmlspecialchars($product['name']) ?></h4>
                                        <p class="product-item-price">R$ <?= number_format($product['price'], 2, ',', '.') ?></p>
                                        <p class="product-item-stock">
                                            Estoque: <?= $product['stock'] ?> | 
                                            <span class="badge badge-<?= $product['status'] ?>"><?= ucfirst($product['status']) ?></span>
                                        </p>
                                    </div>
                                    <div class="product-item-actions">
                                        <a href="edit-product.php?id=<?= $product['id'] ?>" class="btn-icon" title="Editar">✏️</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8">Você ainda não tem produtos cadastrados.</p>
                        <div class="text-center mt-4">
                            <a href="add-product.php" class="btn">➕ Adicionar Primeiro Produto</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="seller-card">
                    <h2 class="seller-card-title">Ações Rápidas</h2>
                    
                    <div class="quick-actions">
                        <a href="add-product.php" class="quick-action">
                            <div class="quick-action-icon">➕</div>
                            <div class="quick-action-text">Adicionar Produto</div>
                        </a>
                        
                        <a href="products.php" class="quick-action">
                            <div class="quick-action-icon">📦</div>
                            <div class="quick-action-text">Gerenciar Produtos</div>
                        </a>
                        
                        <a href="messages.php" class="quick-action">
                            <div class="quick-action-icon">💬</div>
                            <div class="quick-action-text">Mensagens</div>
                            <?php if (count($recentMessages) > 0): ?>
                                <span class="quick-action-badge"><?= count($recentMessages) ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    
                    <div class="seller-card-divider"></div>
                    
                    <h3 class="seller-subtitle">Dicas para Vendedores</h3>
                    <ul class="tips-list">
                        <li>✅ Use fotos de alta qualidade dos seus produtos</li>
                        <li>✅ Descreva detalhadamente as características</li>
                        <li>✅ Mantenha o estoque sempre atualizado</li>
                        <li>✅ Responda mensagens rapidamente</li>
                        <li>✅ Ofereça boas condições de entrega</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>