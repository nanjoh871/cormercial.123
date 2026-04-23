<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Registrar-se";

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
$success = '';
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'role' => 'customer'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido.";
    } else {
        $formData = [
            'name' => sanitizeInput($_POST['name'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
            'role' => $_POST['role'] ?? 'customer'
        ];
        
        // Validation
        if (empty($formData['name']) || empty($formData['email']) || empty($formData['password'])) {
            $error = "Preencha todos os campos obrigatórios.";
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $error = "Email inválido.";
        } elseif (strlen($formData['password']) < 6) {
            $error = "A senha deve ter pelo menos 6 caracteres.";
        } elseif ($formData['password'] !== $formData['confirm_password']) {
            $error = "As senhas não coincidem.";
        } elseif (!in_array($formData['role'], ['customer', 'seller'])) {
            $error = "Tipo de conta inválido.";
        } else {
            try {
                $pdo = getDBConnection();
                
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute(['email' => $formData['email']]);
                if ($stmt->fetch()) {
                    $error = "Este email já está cadastrado.";
                } else {
                    // Create user
                    $hashedPassword = password_hash($formData['password'], PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("
                        INSERT INTO users (name, email, password, phone, address, role, is_active)
                        VALUES (:name, :email, :password, :phone, :address, :role, :is_active)
                    ");
                    
                    $stmt->execute([
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'password' => $hashedPassword,
                        'phone' => $formData['phone'],
                        'address' => $formData['address'],
                        'role' => $formData['role'],
                        'is_active' => $formData['role'] === 'seller' ? false : true // Sellers need approval
                    ]);
                    
                    $success = $formData['role'] === 'seller' 
                        ? "Registro realizado! Sua conta de vendedor será ativada após aprovação da administração."
                        : "Registro realizado com sucesso! Faça login para continuar.";
                    
                    // Auto-login for customers
                    if ($formData['role'] === 'customer') {
                        $_SESSION['user_id'] = $pdo->lastInsertId();
                        $_SESSION['user_email'] = $formData['email'];
                        $_SESSION['user_name'] = $formData['name'];
                        $_SESSION['user_role'] = 'customer';
                        redirect('index.php');
                    } else {
                        redirect('login.php');
                    }
                }
            } catch (Exception $e) {
                error_log("Registration error: " . $e->getMessage());
                $error = "Erro no sistema. Tente novamente mais tarde.";
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="max-w-md mx-auto mt-5">
    <h1 class="text-2xl font-bold text-center mb-4">Criar Conta</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <form method="POST" action="register.php" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        
        <div class="form-group">
            <label for="name">Nome Completo *</label>
            <input type="text" id="name" name="name" required 
                   value="<?= htmlspecialchars($formData['name']) ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required 
                   value="<?= htmlspecialchars($formData['email']) ?>">
        </div>
        
        <div class="form-group">
            <label for="phone">Telefone</label>
            <input type="tel" id="phone" name="phone" 
                   value="<?= htmlspecialchars($formData['phone']) ?>"
                   placeholder="(11) 99999-9999">
        </div>
        
        <div class="form-group">
            <label for="address">Endereço</label>
            <textarea id="address" name="address" rows="3" 
                      placeholder="Rua, número, bairro, cidade, estado, CEP"><?= htmlspecialchars($formData['address']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="role">Tipo de Conta *</label>
            <select id="role" name="role" required class="w-full px-3 py-2 border rounded">
                <option value="customer" <?= $formData['role'] === 'customer' ? 'selected' : '' ?>>
                    Comprador (Comprar produtos)
                </option>
                <option value="seller" <?= $formData['role'] === 'seller' ? 'selected' : '' ?>>
                    Vendedor (Vender produtos) - Requer aprovação
                </option>
            </select>
            <small class="text-gray-600 mt-1 block">
                Como vendedor, você poderá cadastrar e gerenciar seus produtos após aprovação.
            </small>
        </div>
        
        <div class="form-group">
            <label for="password">Senha *</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirmar Senha *</label>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
        </div>
        
        <button type="submit" class="btn btn-block">Registrar</button>
    </form>
    
    <div class="text-center mt-4">
        <p>Já tem conta? <a href="login.php" class="text-primary font-medium hover:underline">Entrar</a></p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>