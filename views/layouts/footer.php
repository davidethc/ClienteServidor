    </main>
    
    <footer class="footer">
        <div class="container">
            <p>Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC</p>
            <p><small>CLIENTE: Navegador Web | SERVIDOR: PHP + PostgreSQL</small></p>
            <?php if (getenv('APP_NODO')) : ?>
            <p class="node-info"><small>
                Respuesta generada por <strong><?php echo htmlspecialchars((string) getenv('APP_NODO'), ENT_QUOTES, 'UTF-8'); ?></strong>
                (<?php echo htmlspecialchars(gethostname() . ' ' . ($_SERVER['SERVER_ADDR'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>)
                · petición recibida desde el NODO 1 - CLIENTE (<?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
            </small></p>
            <?php endif; ?>
        </div>
    </footer>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>




