<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
?>
        </main>
        <footer class="app-footer no-print">
            <span><?= e(APP_NAME) ?> version <?= e(APP_VERSION) ?></span>
            <span><?= e(APP_TAGLINE) ?></span>
        </footer>
    </div>
</div>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<?php if (!empty($useCharts)): ?>
    <script src="<?= e(url('assets/vendor/chartjs/chart.umd.min.js')) ?>"></script>
    <script src="<?= e(url('assets/js/charts.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($useTree)): ?>
    <script src="<?= e(url('assets/js/family-tree.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($inlineScript)): ?>
    <script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
