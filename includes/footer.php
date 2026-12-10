</main>
    <footer class="site-footer">
        <p>SowSure supports farm record-keeping and does not replace veterinary advice.</p>
        <p>&copy; <?= date('Y') ?> SowSure</p>
    </footer>
    <?php if (is_authenticated()): ?></div><?php endif; ?>
</div>
<script src="<?= e(url('/assets/js/i18n-auto.js')) ?>" defer></script>
</body>
</html>