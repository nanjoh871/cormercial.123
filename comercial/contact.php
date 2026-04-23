<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Contato";

$success = '';
$error = '';
$formData = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido.";
    } else {
        $formData = [
            'name' => sanitizeInput($_POST['name'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'subject' => sanitizeInput($_POST['subject'] ?? ''),
            'message' => sanitizeInput($_POST['message'] ?? '')
        ];
        
        if (empty($formData['name']) || empty($formData['email']) || empty($formData['message'])) {
            $error = "Preencha todos os campos obrigatórios.";
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $error = "Email inválido.";
        } elseif (strlen($formData['message']) < 10) {
            $error = "A mensagem deve ter pelo menos 10 caracteres.";
        } else {
            // In production: send email using PHPMailer or similar
            // For now, just log and show success
            error_log("Contact form submission: " . print_r($formData, true));
            
            $success = "Mensagem enviada com sucesso! Responderemos em breve.";
                        $formData = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold text-center mb-6">Entre em Contato</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Contact Form -->
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <?php if ($success): ?>
                    <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="contact.php" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="name">Nome *</label>
                        <input type="text" id="name" name="name" required 
                               value="<?= htmlspecialchars($formData['name']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?= htmlspecialchars($formData['email']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Assunto</label>
                        <input type="text" id="subject" name="subject" 
                               value="<?= htmlspecialchars($formData['subject']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Mensagem *</label>
                        <textarea id="message" name="message" rows="6" required><?= htmlspecialchars($formData['message']) ?></textarea>
                        <small class="text-gray-600">Mínimo de 10 caracteres</small>
                    </div>
                    
                    <button type="submit" class="btn btn-block">Enviar Mensagem</button>
                </form>
            </div>
            
            <!-- Contact Info -->
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <h2 class="text-xl font-bold mb-4">Informações de Contato</h2>
                
                <div class="space-y-4">
                    <div>
                        <h3 class="font-bold mb-2">📧 Email</h3>
                        <p>suporte@comercial.local</p>
                        <p>comercial@comercial.local</p>
                    </div>
                    
                    <div>
                        <h3 class="font-bold mb-2">📱 WhatsApp</h3>
                        <p>(11) 99999-9999</p>
                        <p class="text-sm text-gray-600">Segunda a Sexta, 9h às 18h</p>
                    </div>
                    
                    <div>
                        <h3 class="font-bold mb-2">🏢 Endereço</h3>
                        <p>Rua Comercial, 123</p>
                        <p>Centro - São Paulo/SP</p>
                        <p>CEP: 01234-567</p>
                    </div>
                    
                    <div>
                        <h3 class="font-bold mb-2">🕐 Horário de Atendimento</h3>
                        <p>Segunda a Sexta: 9h às 18h</p>
                        <p>Sábado: 10h às 14h</p>
                        <p>Domingo: Fechado</p>
                    </div>
                </div>
                
                <div class="mt-6 pt-6 border-t">
                    <h3 class="font-bold mb-2">FAQ Rápido</h3>
                    <ul class="space-y-2 text-sm">
                        <li>• <strong>Como comprar?</strong> Crie uma conta e navegue pelos produtos</li>
                        <li>• <strong>Como vender?</strong> Registre-se como vendedor e aguarde aprovação</li>
                        <li>• <strong>Entrega?</strong> Cada vendedor define sua forma de entrega</li>
                        <li>• <strong>Pagamento?</strong> Combine diretamente com o vendedor</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Map Placeholder (would integrate Google Maps or similar in production) -->
        <div class="bg-white p-6 rounded-lg shadow-sm mt-6">
            <h2 class="text-xl font-bold mb-4">Localização</h2>
            <div class="aspect-video bg-gray-200 rounded-lg flex items-center justify-center">
                <p class="text-gray-600">Mapa de localização será exibido aqui</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>