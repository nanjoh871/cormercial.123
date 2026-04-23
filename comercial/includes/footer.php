    </main>

    <footer class="footer" role="contentinfo">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3><?= APP_NAME ?></h3>
                    <p>Conectando compradores e vendedores locais com segurança e confiança desde 2026.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Links Úteis</h3>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/about.php">Sobre Nós</a></li>
                        <li><a href="<?= BASE_URL ?>/contact.php">Contato</a></li>
                        <li><a href="<?= BASE_URL ?>/shop.php">Todos os Produtos</a></li>
                        <li><a href="<?= BASE_URL ?>/privacy.php">Política de Privacidade</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Minha Conta</h3>
                    <ul class="footer-links">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="<?= BASE_URL ?>/cart.php">Meu Carrinho</a></li>
                            <?php if ($_SESSION['user_role'] === 'seller'): ?>
                                <li><a href="<?= BASE_URL ?>/seller/dashboard.php">Meus Produtos</a></li>
                            <?php endif; ?>
                            <li><a href="<?= BASE_URL ?>/logout.php">Sair</a></li>
                        <?php else: ?>
                            <li><a href="<?= BASE_URL ?>/login.php">Entrar</a></li>
                            <li><a href="<?= BASE_URL ?>/register.php">Registrar</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Todos os direitos reservados. 
                Desenvolvido com ❤️ para comunidades locais.</p>
                <p>Endereço: Rua Comercial, 123 - Centro - São Paulo/SP</p>
            </div>
        </div>
    </footer>

    <script>
        // Accessible mobile menu toggle
        document.addEventListener('DOMContentLoaded', () => {
            const menuToggle = document.getElementById('menuToggle');
            const navLinks = document.getElementById('navLinks');
            
            if (menuToggle && navLinks) {
                menuToggle.addEventListener('click', () => {
                    const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
                    menuToggle.setAttribute('aria-expanded', !expanded);
                    navLinks.classList.toggle('active');
                });
                
                // Close menu when clicking a link (mobile)
                navLinks.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', () => {
                        navLinks.classList.remove('active');
                        menuToggle.setAttribute('aria-expanded', 'false');
                    });
                });
                
                // Close menu when clicking outside
                document.addEventListener('click', (e) => {
                    if (!navLinks.contains(e.target) && !menuToggle.contains(e.target) && navLinks.classList.contains('active')) {
                        navLinks.classList.remove('active');
                        menuToggle.setAttribute('aria-expanded', 'false');
                    }
                });
            }
            
            // Cart count auto-update (progressive enhancement)
            if (document.querySelector('.cart-count')) {
                fetch('<?= BASE_URL ?>/api/get-cart-count.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.count > 0) {
                            const countEl = document.querySelector('.cart-count');
                            if (countEl) countEl.textContent = data.count;
                        }
                    })
                    .catch(console.error);
            }
        });
    </script>
</body>
</html>