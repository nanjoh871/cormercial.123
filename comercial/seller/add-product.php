<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Adicionar Produto";

requireRole('seller');

$success = '';
$error = '';
$formData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'stock' => '',
    'category_id' => ''
];

// Get categories
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Categories fetch error: " . $e->getMessage());
    $categories = [];
}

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
            // Handle image upload
            $imagePath = 'default-product.jpg';
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['image']['tmp_name'];
                $fileName = $_FILES['image']['name'];
                $fileSize = $_FILES['image']['size'];
                $fileType = $_FILES['image']['type'];
                
                // Validate file
                if ($fileSize > MAX_FILE_SIZE) {
                    $error = "A imagem deve ter no máximo 2MB.";
                } elseif (!in_array($fileType, ALLOWED_IMAGE_TYPES)) {
                    $error = "Formato de imagem não permitido. Use JPG, PNG ou WebP.";
                } else {
                    // Generate unique filename
                    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = uniqid('product_') . '_' . time() . '.' . $fileExtension;
                    $destPath = IMAGE_PATH . '/' . $newFileName;
                    
                    // Create directory if not exists
                    if (!is_dir(IMAGE_PATH)) {
                        mkdir(IMAGE_PATH, 0755, true);
                    }
                    
                    // Move uploaded file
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
                        INSERT INTO products (seller_id, category_id, name, description, price, stock, image_path, status)
                        VALUES (:seller_id, :category_id, :name, :description, :price, :stock, :image_path, :status)
                    ");
                    
                    $stmt->execute([
                        'seller_id' => $_SESSION['user_id'],
                        'category_id' => $formData['category_id'],
                        'name' => $formData['name'],
                        'description' => $formData['description'],
                        'price' => $formData['price'],
                        'stock' => $formData['stock'],
                        'image_path' => $imagePath,
                        'status' => 'pending' // Requires admin approval
                    ]);
                    
                    $success = "Produto adicionado com sucesso! Aguardando aprovação da administração.";
                    $formData = ['name' => '', 'description' => '', 'price' => '', 'stock' => '', 'category_id' => ''];
                    
                } catch (Exception $e) {
                    error_log("Product insert error: " . $e->getMessage());
                    $error = "Erro ao salvar produto.";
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
                <h1 class="seller-page-title">Adicionar Novo Produto</h1>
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
                                   value="<?= htmlspecialchars($formData['name']) ?>"
                                   placeholder="Ex: Camiseta Personalizada">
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
                        <textarea id="description" name="description" rows="6" required 
                                  placeholder="Descreva seu produto em detalhes. Inclua características, materiais, dimensões, etc."><?= htmlspecialchars($formData['description']) ?></textarea>
                        <small class="form-text">Mínimo de 20 caracteres. Seja detalhado para atrair mais compradores!</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group form-group-third">
                            <label for="price">Preço (R$) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0.01" required 
                                   value="<?= htmlspecialchars($formData['price']) ?>"
                                   placeholder="0.00">
                        </div>
                        
                        <div class="form-group form-group-third">
                            <label for="stock">Estoque *</label>
                            <input type="number" id="stock" name="stock" min="0" required 
                                   value="<?= htmlspecialchars($formData['stock']) ?>"
                                   placeholder="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Foto do Produto</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <small class="form-text">
                            Formatos aceitos: JPG, PNG, WebP. Tamanho máximo: 2MB.
                            Recomendamos fotos de alta qualidade com fundo branco.
                        </small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-lg">💾 Salvar Produto</button>
                        <a href="products.php" class="btn btn-secondary btn-lg">Cancelar</a>
                    </div>
                </form>
            </div>
            
            <div class="seller-card mt-4">
                <h3 class="seller-card-title">Dicas para um Bom Anúncio</h3>
                <ul class="tips-list">
                    <li>📸 Use fotos nítidas e bem iluminadas do produto</li>
                    <li>📝 Descreva detalhadamente todas as características</li>
                    <li>📏 Informe dimensões, peso e materiais corretamente</li>
                    <li>💰 Defina um preço competitivo e justo</li>
                    <li>📦 Mantenha o estoque sempre atualizado</li>
                </ul>
            </div>
        </main>
    </div>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>