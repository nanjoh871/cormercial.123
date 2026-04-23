<?php
define('APP_ENTRY', true);
require_once 'includes/config.php';
$page_title = "Política de Privacidade";
?>
<?php include 'includes/header.php'; ?>

<section class="py-5">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">Política de Privacidade</h1>
        
        <div class="bg-white p-6 rounded-lg shadow-sm space-y-6">
            <div>
                <h2 class="text-xl font-bold mb-3">1. Informações que Coletamos</h2>
                <p class="text-gray-700">
                    Coletamos informações pessoais que você nos fornece voluntariamente ao se registrar,
                    fazer compras ou entrar em contato conosco. Isso inclui nome, email, telefone,
                    endereço e informações de pagamento.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">2. Como Usamos Suas Informações</h2>
                <p class="text-gray-700">
                    Usamos suas informações para:
                    <ul class="list-disc list-inside mt-2 space-y-1">
                        <li>Processar e gerenciar seus pedidos</li>
                        <li>Entrar em contato sobre seus pedidos ou perguntas</li>
                        <li>Melhorar nossa plataforma e serviços</li>
                        <li>Enviar comunicações importantes sobre sua conta</li>
                    </ul>
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">3. Compartilhamento de Informações</h2>
                <p class="text-gray-700">
                    Não vendemos, comercializamos ou transferimos suas informações pessoais para terceiros,
                    exceto quando necessário para processar transações (como vendedores para entrega) ou
                    quando exigido por lei.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">4. Segurança</h2>
                <p class="text-gray-700">
                    Implementamos medidas de segurança para proteger suas informações pessoais contra acesso
                    não autorizado, alteração, divulgação ou destruição.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">5. Cookies</h2>
                <p class="text-gray-700">
                    Usamos cookies para melhorar sua experiência no site, lembrar suas preferências e
                    analisar o tráfego do site.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">6. Seus Direitos</h2>
                <p class="text-gray-700">
                    Você tem o direito de acessar, corrigir ou solicitar a exclusão de suas informações
                    pessoais. Para exercer esses direitos, entre em contato conosco.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">7. Alterações nesta Política</h2>
                <p class="text-gray-700">
                    Podemos atualizar esta política periodicamente. Publicaremos o novo aviso nesta página
                    com a data de vigência atualizada.
                </p>
            </div>
            
            <div>
                <h2 class="text-xl font-bold mb-3">8. Contato</h2>
                <p class="text-gray-700">
                    Se você tiver perguntas sobre esta política de privacidade, entre em contato conosco:
                </p>
                <p class="mt-2">
                    Email: privacidade@comercial.local<br>
                    Endereço: Rua Comercial, 123 - Centro - São Paulo/SP
                </p>
            </div>
            
            <div class="border-t pt-4 mt-4">
                <p class="text-sm text-gray-500">
                    Última atualização: <?= date('d/m/Y') ?>
                </p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>