<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Entrar";

if (isset($_SESSION['user_id'])) {
    redirect($_SESSION['redirect_after_login'] ?? 'index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido. Tente novamente.";
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = "Preencha todos os campos.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email inválido.";
        } else {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare("SELECT id, email, password, role, name, is_active FROM users WHERE email = :email LIMIT 1");
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    if (!$user['is_active']) {
                        $error = "Conta desativada. Contate o suporte.";
                    } else {
                        // Regenerate session ID to prevent fixation
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['last_activity'] = time();
                        
                        // Clear redirect session after use
                        $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
                        unset($_SESSION['redirect_after_login']);
                        
                        redirect($redirect);
                    }
                } else {
                    $error = "Email ou senha inválidos.";
                    // Log failed attempt (without sensitive data)
                    error_log("Failed login attempt for: " . substr($email, 0, 5) . "...");
                }
            } catch (Exception $e) {
                error_log("Login error: " . $e->getMessage());
                $error = "Erro no sistema. Tente novamente mais tarde.";
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="max-w-md mx-auto mt-5">
    <h1 class="text-2xl font-bold text-center mb-4">Entrar na sua Conta</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required 
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   aria-required="true">
        </div>
        
        <div class="form-group">
            <label for="password">Senha</label>
            <input type="password" id="password" name="password" required aria-required="true">
            <small class="block mt-1">
                <a href="#" class="text-primary hover:underline">Esqueceu sua senha?</a>
            </small>
        </div>
        
        <button type="submit" class="btn btn-block">Entrar</button>
    </form>
    
    <div class="text-center mt-4">
        <p>Não tem conta? <a href="register.php" class="text-primary font-medium hover:underline">Registrar-se</a></p>
    </div>
    
    <div class="mt-4 text-center text-sm text-gray-500">
        <p>Para teste: admin@comercial.local / secureadmin123</p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>