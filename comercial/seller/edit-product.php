<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Editar Produto";

requireRole('seller');

$productId = (int)($_GET['id'] ?? 0);
$sellerId = $_SESSION['user_id'];

if ($productId <= 0) {
    $_SESSION['error'] = "Produto não encontrado.";
    redirect('products.php');
}

// Get product
try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE id = :id AND seller_id = :seller_id
    ");
    $stmt->execute(['id' => $productId, 'seller_id' => $sellerId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = "Produto não encontrado ou acesso negado.";
        redirect('products.php');
    }
    
    // Get categories
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Edit product fetch error: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao carregar produto.";
    redirect('products.php');
}

$success = '';
$error = '';
$formData = $product;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido.";
    } else {
        $formData = [
            'name' => sanitizeInput($_POST['name'] ?? ''),
            'description' => sanitizeInput($_POST['description'] ?? ''),
            'price' => (float)($_POST['price'] ?? 0),
            'stock' => (int)($_POST['stock'] ?? 0),
            'category_id' => (int)($_POST['category_id'] ?? 0)
        ];
        
        // Validation
        if (empty($formData['name']) || empty($formData['description'])) {
            $error = "Nome e descrição são obrigatórios.";
        } elseif (strlen($formData['description']) < 20) {
            $error = "A descrição deve ter pelo menos 20 caracteres.";
        } elseif ($formData['price'] <= 0) {
            $error = "O preço deve ser maior que zero.";
        } elseif ($formData['stock'] < 0) {
            $error = "O estoque não pode ser negativo.";
        } elseif ($formData['category_id'] <= 0) {
            $error = "Selecione uma categoria.";
        } else {
            // Handle image upload (only if new image provided)
            $imagePath = $product['image_path'];
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['image']['tmp_name'];
                $fileName = $_FILES['image']['name'];
                $fileSize = $_FILES['image']['size'];
                $fileType = $_FILES['image']['type'];
                
                if ($fileSize > MAX_FILE_SIZE) {
                    $error = "A imagem deve ter no máximo 2MB.";
                } elseif (!in_array($fileType, ALLOWED_IMAGE_TYPES)) {
                    $error = "Formato de imagem não permitido.";
                } else {
                    // Delete old image if not default
                    if ($imagePath !== 'default-product.jpg' && file_exists(IMAGE_PATH . '/' . $imagePath)) {
                        unlink(IMAGE_PATH . '/' . $imagePath);
                    }
                    
                    // Upload new image
                    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = uniqid('product_') . '_' . time() . '.' . $fileExtension;
                    $destPath = IMAGE_PATH . '/' . $newFileName;
                    
                    if (!is_dir(IMAGE_PATH)) {
                        mkdir(IMAGE_PATH, 0755, true);
                    }
                    
                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $imagePath = $newFileName;
                    } else {
                        $error = "Erro ao fazer upload da imagem.";
                    }
                }
            }
            
            if (!$error) {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET category_id = :category_id,
                            name = :name,
                            description = :description,
                            price = :price,
                            stock = :stock,
                            image_path = :image_path,
                            updated_at = NOW()
                        WHERE id = :id AND seller_id = :seller_id
                    ");
                    
                    $stmt->execute([
                        'category_id' => $formData['category_id'],
                        'name' => $formData['name'],
                        'description' => $formData['description'],
                        'price' => $formData['price'],
                        'stock' => $formData['stock'],
                        'image_path' => $imagePath,
                        'id' => $productId,
                        'seller_id' => $sellerId
                    ]);
                    
                    $success = "Produto atualizado com sucesso!";
                    // Refresh product data
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
                    $stmt->execute(['id' => $productId]);
                    $product = $stmt->fetch();
                    $formData = $product;
                    
                } catch (Exception $e) {
                    error_log("Product update error: " . $e->getMessage());
                    $error = "Erro ao atualizar produto.";
                }
            }
        }
    }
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
                <h1 class="seller-page-title">Editar Produto</h1>
                <a href="products.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="seller-card">
                <form method="POST" enctype="multipart/form-data" class="product-form">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-row">
                        <div class="form-group form-group-half">
                            <label for="name">Nome do Produto *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?= htmlspecialchars($formData['name']) ?>">
                        </div>
                        
                        <div class="form-group form-group-half">
                            <label for="category_id">Categoria *</label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Selecione uma categoria</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>" 
                                            <?= $formData['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Descrição *</label>
                        <textarea id="description" name="description" rows="6" required><?= htmlspecialchars($formData['description']) ?></textarea>
                        <small class="form-text">Mínimo de 20 caracteres</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group form-group-third">
                            <label for="price">Preço (R$) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0.01" required 
                                   value="<?= htmlspecialchars($formData['price']) ?>">
                        </div>
                        
                        <div class="form-group form-group-third">
                            <label for="stock">Estoque *</label>
                            <input type="number" id="stock" name="stock" min="0" required 
                                   value="<?= htmlspecialchars($formData['stock']) ?>">
                        </div>
                        
                        <div class="form-group form-group-third">
                            <label>Status</label>
                            <div class="status-display">
                                <span class="badge badge-<?= $product['status'] ?>">
                                    <?= ucfirst($product['status']) ?>
                                </span>
                                <?php if ($product['status'] === 'pending'): ?>
                                    <small class="form-text">Aguardando aprovação</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto Atual</label>
                        <div class="current-image-preview">
                            <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Nova Foto (opcional)</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <small class="form-text">Deixe em branco para manter a foto atual</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-lg">💾 Atualizar Produto</button>
                        <a href="products.php" class="btn btn-secondary btn-lg">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>