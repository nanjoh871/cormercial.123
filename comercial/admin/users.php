<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Gerenciar Usuários";

requireRole('admin');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Token de segurança inválido.";
    } else {
        $userId = (int)($_POST['user_id'] ?? 0);
        
        if ($userId > 0) {
            try {
                $pdo = getDBConnection();
                
                switch ($_POST['action']) {
                    case 'activate':
                        $stmt = $pdo->prepare("UPDATE users SET is_active = TRUE WHERE id = :id");
                        $stmt->execute(['id' => $userId]);
                        $_SESSION['success'] = "Usuário ativado com sucesso!";
                        break;
                        
                    case 'deactivate':
                        $stmt = $pdo->prepare("UPDATE users SET is_active = FALSE WHERE id = :id");
                        $stmt->execute(['id' => $userId]);
                        $_SESSION['success'] = "Usuário desativado com sucesso!";
                        break;
                        
                    case 'delete':
                        // Don't delete admin users
                        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id");
                        $stmt->execute(['id' => $userId]);
                        $user = $stmt->fetch();
                        
                        if ($user && $user['role'] === 'admin') {
                            $_SESSION['error'] = "Não é possível excluir usuários administradores.";
                        } else {
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                            $stmt->execute(['id' => $userId]);
                            $_SESSION['success'] = "Usuário excluído com sucesso!";
                        }
                        break;
                }
            } catch (Exception $e) {
                error_log("User management error: " . $e->getMessage());
                $_SESSION['error'] = "Erro ao processar ação.";
            }
        }
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';

// Build query
try {
    $pdo = getDBConnection();
    
    $whereClauses = [];
    $params = [];
    
    if ($filter !== 'all') {
        $whereClauses[] = "role = :role";
        $params['role'] = $filter;
    }
    
    if ($statusFilter !== 'all') {
        $whereClauses[] = "is_active = :is_active";
        $params['is_active'] = $statusFilter === 'active' ? 1 : 0;
    }
    
    $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
    
    $stmt = $pdo->prepare("
        SELECT id, name, email, role, phone, is_active, created_at, updated_at
        FROM users
        $whereSQL
        ORDER BY created_at DESC
    ");
    
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Users list error: " . $e->getMessage());
    $users = [];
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
                <h1 class="admin-page-title">Gerenciar Usuários</h1>
                <a href="index.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <!-- Filters -->
            <div class="admin-card mb-4">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Tipo de Usuário</label>
                            <select name="filter" onchange="this.form.submit()">
                                <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Todos</option>
                                <option value="admin" <?= $filter === 'admin' ? 'selected' : '' ?>>Administradores</option>
                                <option value="seller" <?= $filter === 'seller' ? 'selected' : '' ?>>Vendedores</option>
                                <option value="customer" <?= $filter === 'customer' ? 'selected' : '' ?>>Clientes</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status" onchange="this.form.submit()">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Todos</option>
                                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Ativos</option>
                                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inativos</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Função</th>
                                <th>Status</th>
                                <th>Criado em</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>#<?= $user['id'] ?></td>
                                        <td><?= htmlspecialchars($user['name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td><?= htmlspecialchars($user['phone'] ?? '—') ?></td>
                                        <td>
                                            <span class="badge badge-<?= $user['role'] ?>">
                                                <?= ucfirst($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge badge-success">Ativo</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Inativo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Tem certeza?')">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                
                                                <?php if (!$user['is_active'] && $user['role'] === 'seller'): ?>
                                                    <button type="submit" name="action" value="activate" 
                                                            class="btn-icon btn-success" title="Ativar">
                                                        ✅
                                                    </button>
                                                <?php elseif ($user['role'] !== 'admin'): ?>
                                                    <button type="submit" name="action" value="deactivate" 
                                                            class="btn-icon btn-warning" title="Desativar">
                                                        ⏸️
                                                    </button>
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
                                    <td colspan="8" class="text-center py-8">
                                        <p class="text-gray-500">Nenhum usuário encontrado.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-4">
                    <p>Total de usuários: <?= count($users) ?></p>
                </div>
            </div>
        </main>
    </div>
    
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>