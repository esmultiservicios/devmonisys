                <footer class="access-footer">ES MULTISERVICIOS <span>Acceso institucional</span></footer>
            </div>
        </section>
        <aside class="access-brand" aria-hidden="true">
            <div class="brand-content">
                <?php if (isset($accessVariant)): ?>
                <div class="brand-message">Tu Control en<br><strong>Tiempo Real.</strong></div>
                <span>Supervisión de infraestructura desde el portal de tu empresa.</span>
                <div class="brand-network">
                    <i class="fa-solid fa-server"></i><i class="fa-solid fa-globe"></i>
                    <i class="fa-solid fa-wave-square"></i>
                    <i class="fa-solid fa-network-wired"></i><i class="fa-solid fa-database"></i>
                </div>
                <small>ES MULTISERVICIOS</small>
                <?php else: ?>
                <div class="brand-signal"><i class="fa-solid fa-tower-broadcast"></i></div>
                <p>MoniSys</p>
                <div>Tu control<br>en tiempo real.</div>
                <span>Supervisión de infraestructura desde el portal de tu empresa.</span>
                <?php endif; ?>
            </div>
        </aside>
    </main>
    <script src="asset/js/sweetalert2.min.js"></script>
    <script src="asset/js/access-notices.js"></script>
    <script src="asset/js/<?= $accessScript ?>"></script>
</body>
</html>
