<?php
// ⚠️ TEMPORARY DEBUG FILE - REMOVE IN PRODUCTION
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Debug Login";

// Quick login for testing - REMOVE BEFORE PRODUCTION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $testUsers = [
        'admin' => ['email' => 'admin@comercial.local', 'password' => 'secureadmin123', 'role' => 'admin'],
        'seller' => ['email' => 'seller@comercial.local', 'password' => 'sellerspass123', 'role' => 'seller'],
        'customer' => ['email' => 'customer@comercial.local', 'password' => 'customerpass123', 'role' => 'customer']
    ];
    
    $userType = $_POST['user_type'] ?? '';
    
    if (isset($testUsers[$userType])) {
        $userData = $testUsers[$userType];
        
        try {
            $pdo = getDBConnection();
            
            // Check if user exists, create if not
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE email = :email");
            $stmt->execute(['email' => $userData['email']]);
            $user = $stmt->fetch();
            
            if (!$user) {
                // Create test user
                $hashedPassword = password_hash($userData['password'], PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, is_active)
                    VALUES (:name, :email, :password, :role, :is_active)
                ");
                $stmt->execute([
                    'name' => ucfirst($userType) . ' Teste',
                    'email' => $userData['email'],
                    'password' => $hashedPassword,
                    'role' => $userData['role'],
                    'is_active' => true
                ]);
                
                $userId = $pdo->lastInsertId();
            } else {
                $userId = $user['id'];
                // Update role if changed
                if ($user['role'] !== $userData['role']) {
                    $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
                    $stmt->execute(['role' => $userData['role'], 'id' => $userId]);
                }
            }
            
            // Login
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_email'] = $userData['email'];
            $_SESSION['user_name'] = ucfirst($userType) . ' Teste';
            $_SESSION['user_role'] = $userData['role'];
            
            $_SESSION['success'] = "Login como {$userType} realizado com sucesso!";
            redirect('index.php');
            
        } catch (Exception $e) {
            error_log("Debug login error: " . $e->getMessage());
            $_SESSION['error'] = "Erro ao fazer login.";
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="max-w-md mx-auto mt-10">
    <div class="bg-yellow-100 border-l-4 border-yellow-500 p-4 mb-6">
        <p class="font-bold">⚠️ ATENÇÃO: Este é um arquivo de debug</p>
        <p>Remova este arquivo antes de colocar em produção!</p>
    </div>
    
    <h1 class="text-2xl font-bold text-center mb-6">Login Rápido para Testes</h1>
    
    <div class="space-y-4">
        <form method="POST">
            <button type="submit" name="user_type" value="admin" class="btn btn-block">
                🔑 Login como Administrador
            </button>
        </form>
        
        <form method="POST">
            <button type="submit" name="user_type" value="seller" class="btn btn-block btn-secondary">
                💼 Login como Vendedor
            </button>
        </form>
        
        <form method="POST">
            <button type="submit" name="user_type" value="customer" class="btn btn-block">
                🛒 Login como Cliente
            </button>
        </form>
    </div>
    
    <div class="mt-6 p-4 bg-gray-100 rounded">
        <h3 class="font-bold mb-2">Credenciais para Teste:</h3>
        <ul class="space-y-1 text-sm">
            <li><strong>Admin:</strong> admin@comercial.local / secureadmin123</li>
            <li><strong>Seller:</strong> seller@comercial.local / sellerspass123</li>
            <li><strong>Customer:</strong> customer@comercial.local / customerpass123</li>
        </ul>
    </div>
    
    <div class="mt-4 text-center">
        <a href="login.php" class="text-primary hover:underline">Ou faça login normalmente</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>