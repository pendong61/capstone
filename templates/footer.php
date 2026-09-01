<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
?>
        </main>
    </div>
</div>
<?php if (!empty($useCharts)): ?>
    <script src="<?= e(url('assets/vendor/chartjs/chart.umd.min.js')) ?>"></script>
    <script src="<?= e(url('assets/js/charts.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($useTree)): ?>
    <script src="<?= e(asset_url('assets/js/family-tree.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
<?php if (!empty($inlineScript)): ?>
    <script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
