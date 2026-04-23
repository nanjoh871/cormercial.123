<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';
$page_title = "Admin Dashboard";

requireRole('admin');
?>
<?php
// Get statistics
try {
    $pdo = getDBConnection();
    
    // Total users by role
    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $usersByRole = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Pending sellers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'seller' AND is_active = FALSE");
    $pendingSellers = $stmt->fetch()['count'];
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $totalProducts = $stmt->fetch()['count'];
    
    // Active products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
    $activeProducts = $stmt->fetch()['count'];
    
    // Pending products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'pending'");
    $pendingProducts = $stmt->fetch()['count'];
    
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $totalOrders = $stmt->fetch()['count'];
    
    // Orders by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
    $ordersByStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Recent orders
    $stmt = $pdo->query("
        SELECT o.*, u.name as customer_name 
        FROM orders o
        INNER JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $recentOrders = $stmt->fetchAll();
    
    // Recent users
    $stmt = $pdo->query("
        SELECT id, name, email, role, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recentUsers = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    $usersByRole = $ordersByStatus = [];
    $pendingSellers = $totalProducts = $activeProducts = $pendingProducts = $totalOrders = 0;
    $recentOrders = $recentUsers = [];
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
            <h1 class="admin-page-title">Dashboard</h1>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-card-blue">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <div class="stat-label">Total de Usuários</div>
                        <div class="stat-value"><?= array_sum($usersByRole) ?? 0 ?></div>
                        <div class="stat-detail">
                            Admin: <?= $usersByRole['admin'] ?? 0 ?> | 
                            Vendedores: <?= $usersByRole['seller'] ?? 0 ?> | 
                            Clientes: <?= $usersByRole['customer'] ?? 0 ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-orange">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-info">
                        <div class="stat-label">Vendedores Pendentes</div>
                        <div class="stat-value"><?= $pendingSellers ?></div>
                        <div class="stat-detail">
                            <a href="users.php?filter=pending" class="stat-link">Ver todos</a>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-green">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <div class="stat-label">Produtos Ativos</div>
                        <div class="stat-value"><?= $activeProducts ?></div>
                        <div class="stat-detail">
                            Total: <?= $totalProducts ?> | Pendentes: <?= $pendingProducts ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-card-purple">
                    <div class="stat-icon">🛍️</div>
                    <div class="stat-info">
                        <div class="stat-label">Total de Pedidos</div>
                        <div class="stat-value"><?= $totalOrders ?></div>
                        <div class="stat-detail">
                            Processando: <?= $ordersByStatus['processing'] ?? 0 ?> | 
                            Entregues: <?= $ordersByStatus['delivered'] ?? 0 ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="admin-grid">
                <div class="admin-card">
                    <h2 class="admin-card-title">Pedidos Recentes</h2>
                    <?php if (count($recentOrders) > 0): ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>#<?= $order['id'] ?></td>
                                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                            <td>R$ <?= number_format($order['total'], 2, ',', '.') ?></td>
                                            <td>
                                                <span class="badge badge-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span>
                                            </td>
                                            <td><?= date('d/m H:i', strtotime($order['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="orders.php" class="btn btn-secondary btn-sm mt-2">Ver Todos</a>
                    <?php else: ?>
                        <p class="text-gray-500">Nenhum pedido recente.</p>
                    <?php endif; ?>
                </div>
                
                <div class="admin-card">
                    <h2 class="admin-card-title">Usuários Recentes</h2>
                    <?php if (count($recentUsers) > 0): ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nome</th>
                                        <th>Email</th>
                                        <th>Função</th>
                                        <th>Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentUsers as $user): ?>
                                        <tr>
                                            <td>#<?= $user['id'] ?></td>
                                            <td><?= htmlspecialchars($user['name']) ?></td>
                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                                            </td>
                                            <td><?= date('d/m', strtotime($user['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="users.php" class="btn btn-secondary btn-sm mt-2">Ver Todos</a>
                    <?php else: ?>
                        <p class="text-gray-500">Nenhum usuário recente.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="admin-card">
                <h2 class="admin-card-title">Ações Rápidas</h2>
                <div class="quick-actions">
                    <a href="users.php" class="quick-action">
                        <div class="quick-action-icon">👥</div>
                        <div class="quick-action-text">Gerenciar Usuários</div>
                    </a>
                    <a href="products.php" class="quick-action">
                        <div class="quick-action-icon">📦</div>
                        <div class="quick-action-text">Gerenciar Produtos</div>
                    </a>
                    <a href="orders.php" class="quick-action">
                        <div class="quick-action-icon">🛍️</div>
                        <div class="quick-action-text">Ver Pedidos</div>
                    </a>
                    <a href="categories.php" class="quick-action">
                        <div class="quick-action-icon">📂</div>
                        <div class="quick-action-text">Categorias</div>
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>