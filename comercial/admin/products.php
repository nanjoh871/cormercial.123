<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Gerenciar Produtos";

requireRole('admin');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Token de segurança inválido.";
    } else {
        $productId = (int)($_POST['product_id'] ?? 0);
        
        if ($productId > 0) {
            try {
                $pdo = getDBConnection();
                
                switch ($_POST['action']) {
                    case 'approve':
                        $stmt = $pdo->prepare("UPDATE products SET status = 'active' WHERE id = :id");
                        $stmt->execute(['id' => $productId]);
                        $_SESSION['success'] = "Produto aprovado com sucesso!";
                        break;
                        
                    case 'reject':
                        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = :id");
                        $stmt->execute(['id' => $productId]);
                        $_SESSION['success'] = "Produto rejeitado.";
                        break;
                        
                    case 'delete':
                        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
                        $stmt->execute(['id' => $productId]);
                        $_SESSION['success'] = "Produto excluído com sucesso!";
                        break;
                }
            } catch (Exception $e) {
                error_log("Product management error: " . $e->getMessage());
                $_SESSION['error'] = "Erro ao processar ação.";
            }
        }
    }
}

// Get filter
$statusFilter = $_GET['status'] ?? 'all';

// Build query
try {
    $pdo = getDBConnection();
    
    $whereClauses = [];
    $params = [];
    
    if ($statusFilter !== 'all') {
        $whereClauses[] = "p.status = :status";
        $params['status'] = $statusFilter;
    }
    
    $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
    
    $stmt = $pdo->prepare("
        SELECT p.*, u.name as seller_name, c.name as category_name
        FROM products p
        INNER JOIN users u ON p.seller_id = u.id
        INNER JOIN categories c ON p.category_id = c.id
        $whereSQL
        ORDER BY p.created_at DESC
    ");
    
    $stmt->execute($params);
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
    <title><?= APP_NAME ?> Admin - <?= $page_title ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin-style.css?v=<?= time() ?>">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <main class="admin-main">
            <div class="admin-header-with-actions">
                <h1 class="admin-page-title">Gerenciar Produtos</h1>
                <a href="index.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid mb-4">
                <?php
                $pdo = getDBConnection();
                $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM products GROUP BY status");
                $stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                ?>
                <div class="stat-card stat-card-blue">
                    <div class="stat-info">
                        <div class="stat-label">Total</div>
                        <div class="stat-value"><?= array_sum($stats) ?></div>
                    </div>
                </div>
                <div class="stat-card stat-card-green">
                    <div class="stat-info">
                        <div class="stat-label">Ativos</div>
                        <div class="stat-value"><?= $stats['active'] ?? 0 ?></div>
                    </div>
                </div>
                <div class="stat-card stat-card-orange">
                    <div class="stat-info">
                        <div class="stat-label">Pendentes</div>
                        <div class="stat-value"><?= $stats['pending'] ?? 0 ?></div>
                    </div>
                </div>
                <div class="stat-card stat-card-red">
                    <div class="stat-info">
                        <div class="stat-label">Inativos</div>
                        <div class="stat-value"><?= $stats['inactive'] ?? 0 ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="admin-card mb-4">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status" onchange="this.form.submit()">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Todos os Status</option>
                                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Ativos</option>
                                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pendentes</option>
                                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inativos</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Products Table -->
            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Produto</th>
                                <th>Vendedor</th>
                                <th>Categoria</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Status</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($products) > 0): ?>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>#<?= $product['id'] ?></td>
                                        <td>
                                            <div class="product-cell">
                                                <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                                     alt="<?= htmlspecialchars($product['name']) ?>"
                                                     class="product-thumb"
                                                     onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                                                <span><?= htmlspecialchars($product['name']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($product['seller_name']) ?></td>
                                        <td><?= htmlspecialchars($product['category_name']) ?></td>
                                        <td>R$ <?= number_format($product['price'], 2, ',', '.') ?></td>
                                        <td><?= $product['stock'] ?></td>
                                        <td>
                                            <span class="badge badge-<?= $product['status'] ?>">
                                                <?= ucfirst($product['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($product['created_at'])) ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Tem certeza?')">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                
                                                <?php if ($product['status'] === 'pending'): ?>
                                                    <button type="submit" name="action" value="approve" 
                                                            class="btn-icon btn-success" title="Aprovar">
                                                        ✅
                                                    </button>
                                                    <button type="submit" name="action" value="reject" 
                                                            class="btn-icon btn-danger" title="Rejeitar">
                                                        ❌
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" name="action" value="delete" 
                                                            class="btn-icon btn-danger" title="Excluir">
                                                        🗑️
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-8">
                                        <p class="text-gray-500">Nenhum produto encontrado.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>