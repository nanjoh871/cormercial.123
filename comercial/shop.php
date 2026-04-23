<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';
$page_title = "Produtos";

// Pagination and filtering
$page = (int)($_GET['page'] ?? 1);
$perPage = 12;
$offset = ($page - 1) * $perPage;

$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : null;
$searchQuery = sanitizeInput($_GET['search'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sortBy = $_GET['sort'] ?? 'newest';

// Build query
try {
    $pdo = getDBConnection();
    
    $whereClauses = ["p.status = 'active' AND p.stock > 0"];
    $params = [];
    
    if ($categoryFilter) {
        $whereClauses[] = "p.category_id = :category_id";
        $params['category_id'] = $categoryFilter;
    }
    
    if ($searchQuery) {
        $whereClauses[] = "(p.name LIKE :search OR p.description LIKE :search)";
        $params['search'] = "%$searchQuery%";
    }
    
    if ($minPrice !== null) {
        $whereClauses[] = "p.price >= :min_price";
        $params['min_price'] = $minPrice;
    }
    
    if ($maxPrice !== null) {
        $whereClauses[] = "p.price <= :max_price";
        $params['max_price'] = $maxPrice;
    }
    
    $whereSQL = implode(' AND ', $whereClauses);
    
    // Get total count for pagination
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM products p 
        WHERE $whereSQL
    ");
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'];
    $totalPages = ceil($totalCount / $perPage);
    
    // Sorting
    $orderSQL = match($sortBy) {
        'price_low' => 'p.price ASC',
        'price_high' => 'p.price DESC',
        'name' => 'p.name ASC',
        default => 'p.created_at DESC'
    };
    
    // Get products
    $stmt = $pdo->prepare("
        SELECT p.*, u.name as seller_name, c.name as category_name
        FROM products p
        INNER JOIN users u ON p.seller_id = u.id
        INNER JOIN categories c ON p.category_id = c.id
        WHERE $whereSQL
        ORDER BY $orderSQL
        LIMIT :limit OFFSET :offset
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // Get categories for filter
    $catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
    $categories = $catStmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Shop page error: " . $e->getMessage());
    $products = [];
    $categories = [];
    $totalPages = 1;
}
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="flex flex-col md:flex-row gap-5">
        <!-- Filters Sidebar -->
        <aside class="md:w-1/4 bg-white p-4 rounded-lg shadow-sm">
            <h3 class="font-bold mb-4">Filtros</h3>
            
            <form method="GET" action="shop.php" id="filterForm" class="space-y-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium mb-1">Buscar</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" 
                           placeholder="Nome ou descrição..." class="w-full px-3 py-2 border rounded">
                </div>
                
                <!-- Category Filter -->
                <div>
                    <label class="block text-sm font-medium mb-1">Categoria</label>
                    <select name="category" class="w-full px-3 py-2 border rounded">
                        <option value="">Todas as categorias</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Price Range -->
                <div>
                    <label class="block text-sm font-medium mb-1">Preço</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_price" step="0.01" placeholder="Mín" 
                               value="<?= $minPrice ?>" class="w-1/2 px-2 py-1 border rounded text-sm">
                        <input type="number" name="max_price" step="0.01" placeholder="Máx" 
                               value="<?= $maxPrice ?>" class="w-1/2 px-2 py-1 border rounded text-sm">
                    </div>
                </div>
                
                <!-- Sort -->
                <div>
                    <label class="block text-sm font-medium mb-1">Ordenar por</label>
                    <select name="sort" class="w-full px-3 py-2 border rounded">
                        <option value="newest" <?= $sortBy == 'newest' ? 'selected' : '' ?>>Mais recentes</option>
                        <option value="price_low" <?= $sortBy == 'price_low' ? 'selected' : '' ?>>Menor preço</option>
                        <option value="price_high" <?= $sortBy == 'price_high' ? 'selected' : '' ?>>Maior preço</option>
                        <option value="name" <?= $sortBy == 'name' ? 'selected' : '' ?>>Nome (A-Z)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-block">Aplicar Filtros</button>
                <a href="shop.php" class="btn btn-secondary btn-block text-center">Limpar Filtros</a>
            </form>
        </aside>
        
        <!-- Products Grid -->
        <main class="md:w-3/4">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-2xl font-bold">Produtos</h1>
                <span class="text-gray-600">
                    <?= $totalCount ?> <?= $totalCount === 1 ? 'produto' : 'produtos' ?> encontrado<?= $totalCount === 1 ? '' : 's' ?>
                </span>
            </div>
            
            <?php if (count($products) > 0): ?>
                <div class="grid">
                    <?php foreach ($products as $product): ?>
                        <article class="product-card" role="article">
                            <a href="product-details.php?id=<?= $product['id'] ?>" 
                               aria-label="Ver detalhes de <?= htmlspecialchars($product['name']) ?>">
                                <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($product['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>" 
                                     class="product-image"
                                     loading="lazy"
                                     onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                            </a>
                            <div class="product-info">
                                <span class="text-xs text-primary mb-1 block"><?= htmlspecialchars($product['category_name']) ?></span>
                                <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                                <p class="product-description text-sm text-gray-600 mb-2">
                                    <?= htmlspecialchars(mb_substr($product['description'], 0, 80)) ?>...
                                </p>
                                <div class="flex justify-between items-center mb-2">
                                    <span class="product-price">R$ <?= number_format($product['price'], 2, ',', '.') ?></span>
                                    <span class="text-xs text-gray-500">Estoque: <?= $product['stock'] ?></span>
                                </div>
                                <div class="flex gap-2">
                                    <a href="product-details.php?id=<?= $product['id'] ?>" class="btn btn-sm flex-1">
                                        Ver Detalhes
                                    </a>
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'customer'): ?>
                                        <button class="btn btn-sm btn-secondary add-to-cart" 
                                                data-product-id="<?= $product['id'] ?>" 
                                                aria-label="Adicionar <?= htmlspecialchars($product['name']) ?> ao carrinho">
                                            ➕
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex justify-center gap-2 mt-6">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>&<?= http_build_query(array_filter($_GET)) ?>" 
                               class="px-3 py-1 <?= $i == $page ? 'bg-primary text-white' : 'bg-white text-gray-700' ?> 
                                      border rounded hover:bg-gray-100">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="alert alert-info text-center py-8">
                    <p class="text-lg">Nenhum produto encontrado.</p>
                    <p class="mt-2 text-gray-600">Tente ajustar os filtros ou volte mais tarde.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const csrfToken = '<?= generateCSRFToken() ?>';
            
            fetch('<?= BASE_URL ?>/api/add-to-cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: new URLSearchParams({
                    product_id: productId,
                    quantity: 1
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
                    
                    // Show feedback
                    const originalText = this.innerHTML;
                    this.innerHTML = '✓ Adicionado!';
                    this.disabled = true;
                    this.classList.remove('btn-secondary');
                    this.classList.add('btn-success');
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                        this.classList.add('btn-secondary');
                        this.classList.remove('btn-success');
                    }, 2000);
                } else {
                    alert(data.message || 'Erro ao adicionar ao carrinho');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro ao adicionar ao carrinho. Tente novamente.');
            });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>