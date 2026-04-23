<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';
$page_title = "Finalizar Compra";

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

try {
    $pdo = getDBConnection();
    $userId = $_SESSION['user_id'];
    
    // Get cart items
    $stmt = $pdo->prepare("
        SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.seller_id, u.name as seller_name
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        INNER JOIN users u ON p.seller_id = u.id
        WHERE c.user_id = :user_id AND p.status = 'active' AND p.stock >= c.quantity
    ");
    $stmt->execute(['user_id' => $userId]);
    $cartItems = $stmt->fetchAll();
    
    if (count($cartItems) === 0) {
        $_SESSION['error'] = "Seu carrinho está vazio ou produtos indisponíveis.";
        redirect('cart.php');
    }
    
    // Group items by seller (since each seller handles their own orders)
    $ordersBySeller = [];
    foreach ($cartItems as $item) {
        $sellerId = $item['seller_id'];
        if (!isset($ordersBySeller[$sellerId])) {
            $ordersBySeller[$sellerId] = [
                'seller_name' => $item['seller_name'],
                'items' => [],
                'total' => 0
            ];
        }
        
        $ordersBySeller[$sellerId]['items'][] = $item;
        $ordersBySeller[$sellerId]['total'] += $item['price'] * $item['quantity'];
    }
    
} catch (Exception $e) {
    error_log("Checkout error: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao processar checkout.";
    redirect('cart.php');
}
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">Finalizar Compra</h1>
        
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Dados do Comprador</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="font-medium"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                    <p class="text-gray-600"><?= htmlspecialchars($_SESSION['user_email']) ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">
                        Para atualizar seu endereço, edite seu perfil nas configurações da conta.
                    </p>
                </div>
            </div>
        </div>
        
        <form method="POST" action="process-order.php">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <?php $orderIndex = 0; ?>
            <?php foreach ($ordersBySeller as $sellerId => $orderData): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="text-xl font-bold mb-4">Pedido para: <?= htmlspecialchars($orderData['seller_name']) ?></h2>
                    
                    <input type="hidden" name="orders[<?= $orderIndex ?>][seller_id]" value="<?= $sellerId ?>">
                    <input type="hidden" name="orders[<?= $orderIndex ?>][total]" value="<?= $orderData['total'] ?>">
                    
                    <table class="cart-table mb-4">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Preço</th>
                                <th>Quantidade</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderData['items'] as $idx => $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td>R$ <?= number_format($item['price'], 2, ',', '.') ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td>R$ <?= number_format($item['price'] * $item['quantity'], 2, ',', '.') ?></td>
                                    <input type="hidden" name="orders[<?= $orderIndex ?>][items][<?= $idx ?>][product_id]" value="<?= $item['product_id'] ?>">
                                    <input type="hidden" name="orders[<?= $orderIndex ?>][items][<?= $idx ?>][quantity]" value="<?= $item['quantity'] ?>">
                                    <input type="hidden" name="orders[<?= $orderIndex ?>][items][<?= $idx ?>][price]" value="<?= $item['price'] ?>">
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="border-t pt-2 mb-4">
                        <div class="flex justify-between font-bold">
                            <span>Total deste pedido:</span>
                            <span>R$ <?= number_format($orderData['total'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block font-medium mb-2">Endereço de Entrega</label>
                        <textarea name="orders[<?= $orderIndex ?>][shipping_address]" 
                                  required 
                                  rows="3" 
                                  class="w-full px-3 py-2 border rounded"
                                  placeholder="Rua, número, bairro, cidade, estado, CEP"><?= htmlspecialchars($_SESSION['user_address'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block font-medium mb-2">Método de Pagamento</label>
                        <select name="orders[<?= $orderIndex ?>][payment_method]" required class="w-full px-3 py-2 border rounded">
                            <option value="">Selecione...</option>
                            <option value="pix">PIX</option>
                            <option value="bank_transfer">Transferência Bancária</option>
                            <option value="cash_on_delivery">Dinheiro na Entrega</option>
                            <option value="other">Outro (combinar com vendedor)</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block font-medium mb-2">Observações (opcional)</label>
                        <textarea name="orders[<?= $orderIndex ?>][notes]" 
                                  rows="2" 
                                  class="w-full px-3 py-2 border rounded"
                                  placeholder="Alguma instrução especial para o vendedor?"></textarea>
                    </div>
                </div>
                <?php $orderIndex++; ?>
            <?php endforeach; ?>
            
            <div class="bg-blue-50 rounded-lg p-4 mb-6">
                <p class="font-bold mb-2">Importante:</p>
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <li>Você receberá um email de confirmação após finalizar o pedido</li>
                    <li>Cada vendedor entrará em contato para combinar detalhes de entrega e pagamento</li>
                    <li>Você pode acompanhar seus pedidos na área "Meus Pedidos" do seu perfil</li>
                </ul>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="cart.php" class="btn btn-secondary flex-1 text-center">Voltar ao Carrinho</a>
                <button type="submit" class="btn flex-1" id="confirmButton">
                    Confirmar Pedido(s)
                </button>
            </div>
        </form>
    </div>
</section>

<script>
document.getElementById('confirmButton').addEventListener('click', function() {
    const confirmed = confirm('Deseja confirmar este(s) pedido(s)? Após confirmar, você não poderá alterar os itens.');
    if (!confirmed) {
        event.preventDefault();
    }
});
</script>

<?php include 'includes/footer.php'; ?>