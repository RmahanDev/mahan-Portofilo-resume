<?php
/**
 * Closes the content column opened by layout_top.php and loads the page scripts.
 *
 * @var string $prefix
 * @var string $beforeTop   markup placed right after </main> (PhotoSwipe)
 * @var string $afterMain   markup placed after the back-to-top button (review popups)
 * @var string $extraScripts markup placed after common.js
 * @var string $visitTimer   timer token of a counted page view (set by layout_top.php); loads visit-time.js when set
 */
$p = $prefix;
?>
                    </div>
                </div>
            </div>
        </div>
    </main>
<?php require __DIR__ . '/site_footer.php'; ?>
<?= $beforeTop ?? '' ?>

    <div class="back-to-top"></div>
<?= $afterMain ?? '' ?>

    <script src="<?= $p ?>assets/js/jquery-3.4.1.min.js"></script>
    <script src="<?= $p ?>assets/js/plugins.min.js?v=<?= ASSET_VERSION ?>"></script>
    <script src="<?= $p ?>assets/js/common.js?v=<?= ASSET_VERSION ?>"></script>
    <script src="<?= $p ?>assets/js/enhance.js?v=<?= ASSET_VERSION ?>"></script>
    <script src="<?= $p ?>assets/js/article-tables.js?v=<?= ASSET_VERSION ?>"></script>
<?php if (($visitTimer ?? '') !== ''): ?>
    <script src="<?= $p ?>assets/js/visit-time.js?v=<?= ASSET_VERSION ?>" data-token="<?= e($visitTimer) ?>" data-endpoint="<?= e($p . 'track-time.php') ?>"></script>
<?php endif; ?>
<?= $extraScripts ?? '' ?>
</body>

</html>
