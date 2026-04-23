<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';
$page_title = "Carrinho de Compras";

requireLogin();

try {
    $pdo = getDBConnection();
    $userId = $_SESSION['user_id'];
    
    // Get cart items
    $stmt = $pdo->prepare("
        SELECT c.id as cart_id, c.quantity, p.*, u.name as seller_name
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        INNER JOIN users u ON p.seller_id = u.id
        WHERE c.user_id = :user_id AND p.status = 'active'
        ORDER BY c.added_at DESC
    ");
    $stmt->execute(['user_id' => $userId]);
    $cartItems = $stmt->fetchAll();
    
    // Calculate totals
    $subtotal = 0;
    $itemCount = 0;
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
        $itemCount += $item['quantity'];
    }
    
} catch (Exception $e) {
    error_log("Cart page error: " . $e->getMessage());
    $cartItems = [];
    $subtotal = 0;
    $itemCount = 0;
}
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">Carrinho de Compras</h1>
        
        <?php if (count($cartItems) > 0): ?>
            <form method="POST" action="checkout.php">
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Preço</th>
                                <th>Quantidade</th>
                                <th>Subtotal</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <img src="<?= ASSETS_URL ?>/images/products/<?= htmlspecialchars($item['image_path']) ?>" 
                                                 alt="<?= htmlspecialchars($item['name']) ?>" 
                                                 class="w-16 h-16 object-cover rounded"
                                                 onerror="this.src='<?= ASSETS_URL ?>/images/default-product.jpg'">
                                            <div>
                                                <p class="font-medium"><?= htmlspecialchars($item['name']) ?></p>
                                                <p class="text-sm text-gray-500">por <?= htmlspecialchars($item['seller_name']) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>R$ <?= number_format($item['price'], 2, ',', '.') ?></td>
                                    <td>
                                        <input type="number" 
                                               name="quantities[<?= $item['cart_id'] ?>]" 
                                               value="<?= $item['quantity'] ?>" 
                                               min="1" 
                                               max="<?= $item['stock'] ?>" 
                                               class="w-16 px-2 py-1 border rounded text-center"
                                               onchange="this.form.submit()">
                                    </td>
                                    <td>R$ <?= number_format($item['price'] * $item['quantity'], 2, ',', '.') ?></td>
                                    <td>
                                        <a href="api/remove-from-cart.php?id=<?= $item['cart_id'] ?>" 
                                           class="text-danger hover:underline"
                                           onclick="return confirm('Remover este item do carrinho?')">
                                            Remover
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-bold mb-4">Resumo do Pedido</h2>
                    
                    <div class="space-y-2 mb-6">
                        <div class="flex justify-between">
                            <span>Subtotal (<?= $itemCount ?> itens):</span>
                            <span class="font-bold">R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Frete:</span>
                            <span class="text-gray-500">A combinar com o vendedor</span>
                        </div>
                        <div class="border-t pt-2 mt-2">
                            <div class="flex justify-between font-bold text-lg">
                                <span>Total:</span>
                                <span>R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="shop.php" class="btn btn-secondary flex-1 text-center">
                            Continuar Comprando
                        </a>
                        <button type="submit" class="btn flex-1" 
                                <?= $itemCount === 0 ? 'disabled' : '' ?>>
                            Finalizar Compra
                        </button>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-info text-center py-12">
                <p class="text-xl mb-4">Seu carrinho está vazio</p>
                <a href="shop.php" class="btn">Explorar Produtos</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>