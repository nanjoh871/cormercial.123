<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Gerenciar Pedidos";

requireRole('admin');

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Token de segurança inválido.";
    } else {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        
        if ($orderId > 0 && in_array($newStatus, $validStatuses)) {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET status = :status, updated_at = NOW() 
                    WHERE id = :id
                ");
                $stmt->execute([
                    'status' => $newStatus,
                    'id' => $orderId
                ]);
                
                $_SESSION['success'] = "Status do pedido atualizado com sucesso!";
            } catch (Exception $e) {
                error_log("Order status update error: " . $e->getMessage());
                $_SESSION['error'] = "Erro ao atualizar status.";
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
        $whereClauses[] = "o.status = :status";
        $params['status'] = $statusFilter;
    }
    
    $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
    
    $stmt = $pdo->prepare("
        SELECT o.*, u.name as customer_name, u.email as customer_email,
               COUNT(oi.id) as item_count, SUM(oi.quantity) as total_items
        FROM orders o
        INNER JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        $whereSQL
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Orders list error: " . $e->getMessage());
    $orders = [];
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
                <h1 class="admin-page-title">Gerenciar Pedidos</h1>
                <a href="index.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <!-- Filters -->
            <div class="admin-card mb-4">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Status do Pedido</label>
                            <select name="status" onchange="this.form.submit()">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Todos</option>
                                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pendente</option>
                                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processando</option>
                                <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Enviado</option>
                                <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Entregue</option>
                                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelado</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Orders Table -->
            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Itens</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Endereço</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($orders) > 0): ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?= $order['id'] ?></td>
                                        <td>
                                            <div>
                                                <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                                                <small class="text-gray-500"><?= htmlspecialchars($order['customer_email']) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <?= $order['total_items'] ?> item(s)<br>
                                            <small class="text-gray-500">(<?= $order['item_count'] ?> produto(s))</small>
                                        </td>
                                        <td><strong>R$ <?= number_format($order['total'], 2, ',', '.') ?></strong></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                <input type="hidden" name="update_status" value="1">
                                                
                                                <select name="status" onchange="this.form.submit()" 
                                                        class="status-select status-<?= $order['status'] ?>">
                                                    <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pendente</option>
                                                    <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processando</option>
                                                    <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Enviado</option>
                                                    <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Entregue</option>
                                                    <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelado</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <small title="<?= htmlspecialchars($order['shipping_address']) ?>">
                                                <?= htmlspecialchars(mb_substr($order['shipping_address'], 0, 30)) ?>...
                                            </small>
                                        </td>
                                        <td>
                                            <div><?= date('d/m/Y', strtotime($order['created_at'])) ?></div>
                                            <small class="text-gray-500"><?= date('H:i', strtotime($order['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <a href="order-details.php?id=<?= $order['id'] ?>" 
                                               class="btn-icon btn-primary" title="Ver Detalhes">
                                                👁️
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-8">
                                        <p class="text-gray-500">Nenhum pedido encontrado.</p>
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