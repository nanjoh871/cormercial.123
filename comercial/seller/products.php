<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Meus Produtos";

requireRole('seller');

$sellerId = $_SESSION['user_id'];

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Token de segurança inválido.";
    } else {
        $productId = (int)($_POST['product_id'] ?? 0);
        
        if ($productId > 0) {
            try {
                $pdo = getDBConnection();
                
                // Verify product belongs to this seller
                $stmt = $pdo->prepare("SELECT id FROM products WHERE id = :id AND seller_id = :seller_id");
                $stmt->execute(['id' => $productId, 'seller_id' => $sellerId]);
                
                if ($stmt->fetch()) {
                    $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
                    $stmt->execute(['id' => $productId]);
                    $_SESSION['success'] = "Produto excluído com sucesso!";
                } else {
                    $_SESSION['error'] = "Produto não encontrado ou acesso negado.";
                }
            } catch (Exception $e) {
                error_log("Product delete error: " . $e->getMessage());
                $_SESSION['error'] = "Erro ao excluir produto.";
            }
        }
    }
}

// Get products
try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        INNER JOIN categories c ON p.category_id = c.id
        WHERE p.seller_id = :seller_id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute(['seller_id' => $sellerId]);
    $products = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Products list error: " . $e->getMessage());
    $products = [];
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
            <div class="seller-header-with-actions">
                <h1 class="seller-page-title">Meus Produtos</h1>
                <a href="add-product.php" class="btn">➕ Adicionar Produto</a>
            </div>
            
            <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card-seller">
                            <div class="product-card-image">
                                <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>"
                                     onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                            </div>
                            
                            <div class="product-card-content">
                                <h3 class="product-card-title"><?= htmlspecialchars($product['name']) ?></h3>
                                <p class="product-card-category"><?= htmlspecialchars($product['category_name']) ?></p>
                                <p class="product-card-description">
                                    <?= htmlspecialchars(mb_substr($product['description'], 0, 100)) ?>...
                                </p>
                                
                                <div class="product-card-stats">
                                    <div>
                                        <span class="stat-label">Preço:</span>
                                        <span class="stat-value">R$ <?= number_format($product['price'], 2, ',', '.') ?></span>
                                    </div>
                                    <div>
                                        <span class="stat-label">Estoque:</span>
                                        <span class="stat-value <?= $product['stock'] == 0 ? 'text-danger' : '' ?>">
                                            <?= $product['stock'] ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="stat-label">Status:</span>
                                        <span class="badge badge-<?= $product['status'] ?>">
                                            <?= ucfirst($product['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="product-card-actions">
                                <a href="edit-product.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-primary">✏️ Editar</a>
                                
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Tem certeza que deseja excluir este produto?')">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">🗑️ Excluir</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-6">
                    <p>Total de produtos: <?= count($products) ?></p>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <h2>Você ainda não tem produtos</h2>
                    <p>Comece adicionando seu primeiro produto para vender</p>
                    <a href="add-product.php" class="btn btn-lg">➕ Adicionar Produto</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>