<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
$page_title = "Mensagens";

requireRole('seller');

$sellerId = $_SESSION['user_id'];

// Mark messages as read
if (isset($_GET['mark_read'])) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = TRUE 
            WHERE recipient_id = :recipient_id AND is_read = FALSE
        ");
        $stmt->execute(['recipient_id' => $sellerId]);
    } catch (Exception $e) {
        error_log("Mark read error: " . $e->getMessage());
    }
}

// Get messages
try {
    $pdo = getDBConnection();
    
    // Get conversations (grouped by sender)
    $stmt = $pdo->prepare("
        SELECT 
            m.sender_id,
            u.name as sender_name,
            u.email as sender_email,
            MAX(m.created_at) as last_message_date,
            COUNT(CASE WHEN m.is_read = FALSE AND m.recipient_id = :seller_id THEN 1 END) as unread_count,
            (SELECT body FROM messages 
             WHERE (sender_id = m.sender_id AND recipient_id = :seller_id2) 
                OR (sender_id = :seller_id3 AND recipient_id = m.sender_id)
             ORDER BY created_at DESC LIMIT 1) as last_message
        FROM messages m
        INNER JOIN users u ON m.sender_id = u.id
        WHERE m.recipient_id = :seller_id4 OR m.sender_id = :seller_id5
        GROUP BY m.sender_id, u.name, u.email
        ORDER BY last_message_date DESC
    ");
    
    $stmt->execute([
        'seller_id' => $sellerId,
        'seller_id2' => $sellerId,
        'seller_id3' => $sellerId,
        'seller_id4' => $sellerId,
        'seller_id5' => $sellerId
    ]);
    
    $conversations = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Messages fetch error: " . $e->getMessage());
    $conversations = [];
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
            <h1 class="seller-page-title">Mensagens</h1>
            
            <?php if (count($conversations) > 0): ?>
                <div class="messages-list">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="send-message.php?customer_id=<?= $conv['sender_id'] ?>" 
                           class="message-conversation <?= $conv['unread_count'] > 0 ? 'unread' : '' ?>">
                            <div class="conversation-header">
                                <div class="conversation-info">
                                    <h3><?= htmlspecialchars($conv['sender_name']) ?></h3>
                                    <p class="conversation-email"><?= htmlspecialchars($conv['sender_email']) ?></p>
                                </div>
                                <div class="conversation-meta">
                                    <span class="conversation-date">
                                        <?= date('d/m H:i', strtotime($conv['last_message_date'])) ?>
                                    </span>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span class="unread-badge"><?= $conv['unread_count'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="conversation-preview">
                                <?= htmlspecialchars(mb_substr($conv['last_message'], 0, 80)) ?>...
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">💬</div>
                    <h2>Nenhuma mensagem ainda</h2>
                    <p>Você receberá mensagens dos clientes interessados em seus produtos</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include 'includes/seller-footer.php'; ?>
</body>
</html>