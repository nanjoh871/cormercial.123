<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';
$page_title = "Detalhes do Produto";

$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    $_SESSION['error'] = "Produto não encontrado.";
    redirect('shop.php');
}

try {
    $pdo = getDBConnection();
    
    // Get product details
    $stmt = $pdo->prepare("
        SELECT p.*, u.name as seller_name, u.email as seller_email, u.phone as seller_phone, 
               u.id as seller_id, c.name as category_name
        FROM products p
        INNER JOIN users u ON p.seller_id = u.id
        INNER JOIN categories c ON p.category_id = c.id
        WHERE p.id = :id AND p.status = 'active'
    ");
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = "Produto não encontrado ou indisponível.";
        redirect('shop.php');
    }
    
    // Get related products (same category, different product)
    $relatedStmt = $pdo->prepare("
        SELECT id, name, price, image_path, stock 
        FROM products 
        WHERE category_id = :category_id 
        AND id != :product_id 
        AND status = 'active' 
        AND stock > 0
        ORDER BY RAND()
        LIMIT 4
    ");
    $relatedStmt->execute([
        'category_id' => $product['category_id'],
        'product_id' => $productId
    ]);
    $relatedProducts = $relatedStmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Product details error: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao carregar produto.";
    redirect('shop.php');
}
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-6xl mx-auto">
        <!-- Breadcrumb -->
        <nav class="mb-4" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>" class="text-primary hover:underline">Início</a> 
            > <a href="<?= BASE_URL ?>/shop.php" class="text-primary hover:underline">Produtos</a> 
            > <span aria-current="page"><?= htmlspecialchars($product['name']) ?></span>
        </nav>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Product Images -->
            <div>
                <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>" 
                     class="w-full h-auto rounded-lg shadow-md"
                     onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
            </div>
            
            <!-- Product Info -->
            <div>
                <h1 class="text-3xl font-bold mb-2"><?= htmlspecialchars($product['name']) ?></h1>
                <span class="text-primary text-xl font-bold">R$ <?= number_format($product['price'], 2, ',', '.') ?></span>
                <span class="text-gray-500 ml-3">Categoria: <?= htmlspecialchars($product['category_name']) ?></span>
                
                <div class="mt-4 p-4 bg-green-50 rounded-lg">
                    <span class="font-medium">Disponibilidade:</span> 
                    <?php if ($product['stock'] > 0): ?>
                        <span class="text-success"><?= $product['stock'] ?> <?= $product['stock'] === 1 ? 'unidade em estoque' : 'unidades em estoque' ?></span>
                    <?php else: ?>
                        <span class="text-danger">Indisponível</span>
                    <?php endif; ?>
                </div>
                
                <div class="mt-4">
                    <h3 class="font-bold mb-2">Descrição</h3>
                    <p class="text-gray-700 whitespace-pre-line"><?= htmlspecialchars($product['description']) ?></p>
                </div>
                
                <!-- Seller Info -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                    <h3 class="font-bold mb-2">Vendedor</h3>
                    <p class="font-medium"><?= htmlspecialchars($product['seller_name']) ?></p>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="seller/messages.php?seller_id=<?= $product['seller_id'] ?>&product_id=<?= $product['id'] ?>" 
                           class="btn btn-sm mt-2 inline-block">
                           💬 Enviar Mensagem
                        </a>
                    <?php else: ?>
                        <p class="text-sm text-gray-600 mt-2">
                            <a href="login.php" class="text-primary hover:underline">Faça login</a> para entrar em contato com o vendedor.
                        </p>
                    <?php endif; ?>
                </div>
                
                <!-- Add to Cart -->
                <?php if (isset($_SESSION['user_id']) && $product['stock'] > 0): ?>
                    <div class="mt-6">
                        <form id="addToCartForm" class="flex gap-3">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            
                            <div>
                                <label class="block text-sm font-medium mb-1">Quantidade</label>
                                <input type="number" name="quantity" value="1" min="1" 
                                       max="<?= $product['stock'] ?>" 
                                       class="w-20 px-3 py-2 border rounded">
                            </div>
                            
                            <button type="submit" class="btn flex-1" 
                                    aria-label="Adicionar <?= htmlspecialchars($product['name']) ?> ao carrinho">
                                Adicionar ao Carrinho
                            </button>
                        </form>
                    </div>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                    <div class="mt-6 alert alert-info">
                        <p>Faça <a href="login.php" class="underline">login</a> para adicionar produtos ao carrinho.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if (count($relatedProducts) > 0): ?>
            <div class="mt-10">
                <h2 class="text-2xl font-bold mb-4">Produtos Relacionados</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <?php foreach ($relatedProducts as $related): ?>
                        <article class="product-card">
                            <a href="product-details.php?id=<?= $related['id'] ?>">
                                <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($related['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($related['name']) ?>" 
                                     class="product-image"
                                     loading="lazy"
                                     onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                            </a>
                            <div class="product-info">
                                <h3 class="product-title text-sm"><?= htmlspecialchars($related['name']) ?></h3>
                                <div class="flex justify-between items-center mt-2">
                                    <span class="product-price text-sm">R$ <?= number_format($related['price'], 2, ',', '.') ?></span>
                                    <a href="product-details.php?id=<?= $related['id'] ?>" class="text-primary text-sm hover:underline">
                                        Ver
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.getElementById('addToCartForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const productId = formData.get('product_id');
    const quantity = formData.get('quantity');
    const csrfToken = formData.get('csrf_token');
    
    fetch('<?= BASE_URL ?>/api/add-to-cart.php', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken
        },
        body: new URLSearchParams({
            product_id: productId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart count
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count;
            } else if (data.cart_count > 0) {
                const cartIcon = document.querySelector('.cart-icon');
                if (cartIcon) {
                    cartIcon.innerHTML += `<span class="cart-count">${data.cart_count}</span>`;
                }
            }
            
            // Show success message
            alert('✓ Produto adicionado ao carrinho!');
            
            // Optional: redirect to cart
            if (confirm('Deseja ir para o carrinho agora?')) {
                window.location.href = '<?= BASE_URL ?>/cart.php';
            }
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Erro ao adicionar ao carrinho.');
    });
});
</script>

<?php include 'includes/footer.php'; ?>