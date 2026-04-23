<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Sobre Nós";
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold text-center mb-6">Sobre o <?= APP_NAME ?></h1>
        
        <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <h2 class="text-2xl font-bold mb-4">Nossa História</h2>
            <p class="text-gray-700 mb-4">
                Fundado em 2026, o <?= APP_NAME ?> nasceu com o propósito de conectar compradores e vendedores locais
                de forma simples, segura e eficiente. Percebemos que muitos pequenos empreendedores e artesãos
                locais tinham dificuldade em encontrar um espaço digital acessível para expor seus produtos,
                enquanto consumidores buscavam opções mais próximas e personalizadas.
            </p>
            <p class="text-gray-700">
                Hoje, somos uma plataforma que valoriza o comércio local, promove economia circular e fortalece
                laços comunitários através do comércio digital responsável.
            </p>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <h2 class="text-2xl font-bold mb-4">Nossa Missão</h2>
            <p class="text-gray-700">
                Democratizar o acesso ao comércio eletrônico para pequenos e médios empreendedores,
                oferecendo uma plataforma intuitiva, segura e acessível que permita o crescimento
                sustentável de negócios locais.
            </p>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <h2 class="text-2xl font-bold mb-4">Nossos Valores</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-blue-50 rounded-lg">
                    <h3 class="font-bold mb-2">🤝 Transparência</h3>
                    <p class="text-gray-700">Relações claras entre compradores e vendedores, sem taxas ocultas.</p>
                </div>
                
                <div class="p-4 bg-green-50 rounded-lg">
                    <h3 class="font-bold mb-2">🔒 Segurança</h3>
                    <p class="text-gray-700">Proteção de dados e transações seguras para todos os usuários.</p>
                </div>
                
                <div class="p-4 bg-purple-50 rounded-lg">
                    <h3 class="font-bold mb-2">🌱 Sustentabilidade</h3>
                    <p class="text-gray-700">Promovemos o comércio local, reduzindo impactos ambientais.</p>
                </div>
                
                <div class="p-4 bg-orange-50 rounded-lg">
                    <h3 class="font-bold mb-2">💡 Inovação</h3>
                    <p class="text-gray-700">Constantemente melhoramos nossa plataforma com base no feedback dos usuários.</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <h2 class="text-2xl font-bold mb-4">Como Funciona</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="text-5xl mb-3">🛒</div>
                    <h3 class="font-bold mb-2">Para Compradores</h3>
                    <p class="text-gray-700">
                        Navegue por produtos locais, entre em contato direto com vendedores,
                        compre com segurança e receba seus itens de forma conveniente.
                    </p>
                </div>
                
                <div class="text-center">
                    <div class="text-5xl mb-3">💼</div>
                    <h3 class="font-bold mb-2">Para Vendedores</h3>
                    <p class="text-gray-700">
                        Cadastre seus produtos, gerencie seu estoque, receba mensagens de clientes
                        e cresça seu negócio com nossa plataforma completa.
                    </p>
                </div>
                
                <div class="text-center">
                    <div class="text-5xl mb-3">📈</div>
                    <h3 class="font-bold mb-2">Para a Comunidade</h3>
                    <p class="text-gray-700">
                        Fortalecemos a economia local, criamos conexões reais e promovemos
                        o desenvolvimento sustentável da nossa região.
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow-sm">
            <h2 class="text-2xl font-bold mb-4">Números que Importam</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                <div>
                    <div class="text-3xl font-bold text-primary">1000+</div>
                    <div class="text-gray-600">Produtos</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-primary">250+</div>
                    <div class="text-gray-600">Vendedores</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-primary">5000+</div>
                    <div class="text-gray-600">Clientes</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-primary">98%</div>
                    <div class="text-gray-600">Satisfação</div>
                </div>
            </div>
        </div>
        
        <div class="bg-blue-50 p-6 rounded-lg shadow-sm mt-6 text-center">
            <h2 class="text-2xl font-bold mb-4">Junte-se a Nós!</h2>
            <p class="text-gray-700 mb-4">
                Seja você um comprador em busca de produtos únicos ou um vendedor
                querendo expandir seu negócio, o <?= APP_NAME ?> é o lugar certo para você.
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-3">
                <a href="register.php?role=customer" class="btn">Começar a Comprar</a>
                <a href="register.php?role=seller" class="btn btn-secondary">Registrar como Vendedor</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>