<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Enviar Mensagem";

requireRole('seller');

$sellerId = $_SESSION['user_id'];
$customerId = (int)($_GET['customer_id'] ?? 0);
$productId = (int)($_GET['product_id'] ?? 0);

if ($customerId <= 0) {
    $_SESSION['error'] = "Cliente não encontrado.";
    redirect('messages.php');
}

// Get customer info
try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = :id");
    $stmt->execute(['id' => $customerId]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        $_SESSION['error'] = "Cliente não encontrado.";
        redirect('messages.php');
    }
    
    // Get product info if provided
    $product = null;
    if ($productId > 0) {
        $stmt = $pdo->prepare("
            SELECT id, name FROM products 
            WHERE id = :id AND seller_id = :seller_id
        ");
        $stmt->execute(['id' => $productId, 'seller_id' => $sellerId]);
        $product = $stmt->fetch();
    }
    
    // Get conversation history
    $stmt = $pdo->prepare("
        SELECT m.*, 
               CASE WHEN m.sender_id = :seller_id THEN 'sent' ELSE 'received' END as message_type,
               u.name as sender_name
        FROM messages m
        INNER JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = :seller_id AND m.recipient_id = :customer_id)
           OR (m.sender_id = :customer_id AND m.recipient_id = :seller_id2)
        ORDER BY m.created_at ASC
    ");
    
    $stmt->execute([
        'seller_id' => $sellerId,
        'customer_id' => $customerId,
        'seller_id2' => $sellerId
    ]);
    
    $messages = $stmt->fetchAll();
    
    // Mark as read
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = TRUE 
        WHERE sender_id = :customer_id AND recipient_id = :seller_id AND is_read = FALSE
    ");
    $stmt->execute(['customer_id' => $customerId, 'seller_id' => $sellerId]);
    
} catch (Exception $e) {
    error_log("Message conversation error: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao carregar mensagens.";
    redirect('messages.php');
}

$success = '';
$error = '';
$messageSent = false;

// Handle message send
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido.";
    } else {
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $body = sanitizeInput($_POST['body'] ?? '');
        
        if (empty($body) || strlen($body) < 5) {
            $error = "A mensagem deve ter pelo menos 5 caracteres.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO messages (sender_id, recipient_id, product_id, subject, body)
                    VALUES (:sender_id, :recipient_id, :product_id, :subject, :body)
                ");
                
                $stmt->execute([
                    'sender_id' => $sellerId,
                    'recipient_id' => $customerId,
                    'product_id' => $productId > 0 ? $productId : null,
                    'subject' => $subject,
                    'body' => $body
                ]);
                
                $success = "Mensagem enviada com sucesso!";
                $messageSent = true;
                
                // Refresh messages
                $stmt = $pdo->prepare("
                    SELECT m.*, 
                           CASE WHEN m.sender_id = :seller_id THEN 'sent' ELSE 'received' END as message_type,
                           u.name as sender_name
                    FROM messages m
                    INNER JOIN users u ON m.sender_id = u.id
                    WHERE (m.sender_id = :seller_id AND m.recipient_id = :customer_id)
                       OR (m.sender_id = :customer_id AND m.recipient_id = :seller_id2)
                    ORDER BY m.created_at ASC
                ");
                
                $stmt->execute([
                    'seller_id' => $sellerId,
                    'customer_id' => $customerId,
                    'seller_id2' => $sellerId
                ]);
                
                $messages = $stmt->fetchAll();
                
            } catch (Exception $e) {
                error_log("Message send error: " . $e->getMessage());
                $error = "Erro ao enviar mensagem.";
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
    <style>
    .conversation-container {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 250px);
    }
    .messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        background: #f8fafc;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .message-bubble {
        max-width: 70%;
        padding: 12px 16px;
        margin-bottom: 12px;
        border-radius: 18px;
        position: relative;
        line-height: 1.5;
    }
    .message-bubble.sent {
        background: #2563eb;
        color: white;
        margin-left: auto;
        border-bottom-right-radius: 4px;
    }
    .message-bubble.received {
        background: white;
        color: #1e293b;
        margin-right: auto;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }
    .message-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 4px;
        font-size: 0.85rem;
    }
    .message-sender {
        font-weight: bold;
        color: #475569;
    }
    .message-time {
        color: #64748b;
        font-size: 0.8rem;
    }
    .message-form {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
    }
    </style>
</head>
<body>
    <div class="seller-container">
        <?php include 'includes/seller-header.php'; ?>
        
        <main class="seller-main">
            <div class="seller-header-with-actions">
                <div>
                    <h1 class="seller-page-title">Mensagens com <?= htmlspecialchars($customer['name']) ?></h1>
                    <p class="text-gray-600"><?= htmlspecialchars($customer['email']) ?></p>
                    <?php if ($product): ?>
                        <p class="text-sm text-gray-500 mt-1">
                            Sobre: <a href="../product-details.php?id=<?= $product['id'] ?>" 
                                      target="_blank" 
                                      class="text-primary hover:underline">
                                <?= htmlspecialchars($product['name']) ?>
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
                <a href="messages.php" class="btn btn-secondary">← Voltar</a>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="seller-card conversation-container">
                <div class="messages-container" id="messagesContainer">
                    <?php if (count($messages) > 0): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message-bubble <?= $msg['message_type'] ?>">
                                <div class="message-header">
                                    <span class="message-sender"><?= htmlspecialchars($msg['sender_name']) ?></span>
                                    <span class="message-time"><?= date('d/m H:i', strtotime($msg['created_at'])) ?></span>
                                </div>
                                <div class="message-body"><?= nl2br(htmlspecialchars($msg['body'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8">Nenhuma mensagem ainda. Seja o primeiro a enviar!</p>
                    <?php endif; ?>
                </div>
                
                <div class="message-form">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="form-group">
                            <label for="subject">Assunto</label>
                            <input type="text" id="subject" name="subject" 
                                   value="<?= htmlspecialchars($product ? 'Sobre: ' . $product['name'] : '') ?>"
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="body">Mensagem *</label>
                            <textarea id="body" name="body" rows="4" required 
                                      class="form-control"
                                      placeholder="Digite sua mensagem aqui..."><?= htmlspecialchars($_POST['body'] ?? '') ?></textarea>
                            <small class="form-text">Mínimo de 5 caracteres</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-lg">📤 Enviar Mensagem</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    // Auto-scroll to bottom
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('messagesContainer');
        container.scrollTop = container.scrollHeight;
        
        // Auto-focus message input
        document.getElementById('body').focus();
    });
    </script>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>