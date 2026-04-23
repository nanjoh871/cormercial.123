<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Gerenciar Categorias";

requireRole('admin');

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido.";
    } else {
        $action = $_POST['action'] ?? '';
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $slug = sanitizeInput($_POST['slug'] ?? '');
        
        if (empty($name)) {
            $error = "O nome da categoria é obrigatório.";
        } else {
            // Generate slug if not provided
            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            }
            
            try {
                $pdo = getDBConnection();
                
                if ($action === 'add') {
                    // Check if slug exists
                    $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = :slug");
                    $stmt->execute(['slug' => $slug]);
                    
                    if ($stmt->fetch()) {
                        $error = "Uma categoria com este slug já existe.";
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO categories (name, description, slug)
                            VALUES (:name, :description, :slug)
                        ");
                        $stmt->execute([
                            'name' => $name,
                            'description' => $description,
                            'slug' => $slug
                        ]);
                        
                        $success = "Categoria adicionada com sucesso!";
                    }
                } elseif ($action === 'edit' && $categoryId > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE categories 
                        SET name = :name, description = :description, slug = :slug
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'name' => $name,
                        'description' => $description,
                        'slug' => $slug,
                        'id' => $categoryId
                    ]);
                    
                    $success = "Categoria atualizada com sucesso!";
                } elseif ($action === 'delete' && $categoryId > 0) {
                    // Check if category has products
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id");
                    $stmt->execute(['id' => $categoryId]);
                    $productCount = $stmt->fetch()['count'];
                    
                    if ($productCount > 0) {
                        $error = "Não é possível excluir esta categoria pois há $productCount produto(s) associado(s).";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
                        $stmt->execute(['id' => $categoryId]);
                        $success = "Categoria excluída com sucesso!";
                    }
                }
            } catch (Exception $e) {
                error_log("Category management error: " . $e->getMessage());
                $error = "Erro ao processar ação.";
            }
        }
    }
}

// Get categories
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id
        ORDER BY c.name
    ");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Categories list error: " . $e->getMessage());
    $categories = [];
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
                <h1 class="admin-page-title">Gerenciar Categorias</h1>
                <a href="index.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <!-- Add/Edit Form -->
            <div class="admin-card mb-4">
                <h2 class="admin-card-title" id="form-title">Adicionar Nova Categoria</h2>
                
                <form method="POST" id="categoryForm">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="category_id" id="categoryId" value="">
                    
                    <div class="form-group">
                        <label for="name">Nome da Categoria *</label>
                        <input type="text" id="name" name="name" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="slug">Slug (URL amigável)</label>
                        <input type="text" id="slug" name="slug" class="form-control" 
                               placeholder="exemplo-categoria">
                        <small class="form-text">Deixe em branco para gerar automaticamente</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Descrição</label>
                        <textarea id="description" name="description" rows="3" class="form-control"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn" id="saveButton">Salvar Categoria</button>
                        <button type="button" class="btn btn-secondary" id="cancelButton" style="display: none;">Cancelar</button>
                    </div>
                </form>
            </div>
            
            <!-- Categories List -->
            <div class="admin-card">
                <h2 class="admin-card-title">Lista de Categorias</h2>
                
                <?php if (count($categories) > 0): ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Slug</th>
                                    <th>Descrição</th>
                                    <th>Produtos</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td>#<?= $category['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($category['name']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($category['slug']) ?></code></td>
                                        <td>
                                            <small class="text-gray-600">
                                                <?= htmlspecialchars(mb_substr($category['description'], 0, 50)) ?>...
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge <?= $category['product_count'] > 0 ? 'badge-success' : 'badge-secondary' ?>">
                                                <?= $category['product_count'] ?> produto(s)
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn-icon btn-primary edit-category" 
                                                    data-id="<?= $category['id'] ?>" 
                                                    data-name="<?= htmlspecialchars($category['name']) ?>" 
                                                    data-slug="<?= htmlspecialchars($category['slug']) ?>" 
                                                    data-description="<?= htmlspecialchars($category['description']) ?>" 
                                                    title="Editar">
                                                ✏️
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Tem certeza que deseja excluir esta categoria?')">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                                <button type="submit" class="btn-icon btn-danger" title="Excluir">🗑️</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500">Nenhuma categoria cadastrada.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const editButtons = document.querySelectorAll('.edit-category');
        const formTitle = document.getElementById('form-title');
        const formAction = document.getElementById('formAction');
        const categoryId = document.getElementById('categoryId');
        const nameInput = document.getElementById('name');
        const slugInput = document.getElementById('slug');
        const descriptionInput = document.getElementById('description');
        const saveButton = document.getElementById('saveButton');
        const cancelButton = document.getElementById('cancelButton');
        
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                formTitle.textContent = 'Editar Categoria';
                formAction.value = 'edit';
                categoryId.value = this.dataset.id;
                nameInput.value = this.dataset.name;
                slugInput.value = this.dataset.slug;
                descriptionInput.value = this.dataset.description;
                
                saveButton.textContent = 'Atualizar Categoria';
                cancelButton.style.display = 'inline-block';
                
                // Scroll to form
                document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
            });
        });
        
        cancelButton.addEventListener('click', function() {
            formTitle.textContent = 'Adicionar Nova Categoria';
            formAction.value = 'add';
            categoryId.value = '';
            nameInput.value = '';
            slugInput.value = '';
            descriptionInput.value = '';
            saveButton.textContent = 'Salvar Categoria';
            cancelButton.style.display = 'none';
        });
    });
    </script>
    
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>