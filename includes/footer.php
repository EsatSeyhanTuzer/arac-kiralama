<?php
/**
 * includes/footer.php
 * header.php'de açılan etiketleri kapatır ve JavaScript dosyasını yükler.
 * $bareLayout true ise sadece script yüklenir.
 */
$bareLayout = $bareLayout ?? false;
?>
<?php if (!$bareLayout): ?>
        </main>
    </div><!-- /.app-main -->
</div><!-- /.app-shell -->
<?php endif; ?>
<script src="assets/js/script.js"></script>
</body>
</html>
