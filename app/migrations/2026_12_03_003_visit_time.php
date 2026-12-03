<?php
/**
 * Time on page for each counted visit: open_seconds is how long the tab was visible, active_seconds how long the
 * visitor was actually using the page (see assets/js/visit-time.js). NULL means the visit was never timed: older rows,
 * or a browser that did not run the script. Each column is added only when it is missing, so this can run twice.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    foreach (['open_seconds', 'active_seconds'] as $column) {
        $has = $pdo->query("SHOW COLUMNS FROM visits LIKE '{$column}'");
        $exists = $has->fetch() !== false;
        $has->closeCursor();
        if (!$exists) {
            $pdo->exec("ALTER TABLE visits ADD COLUMN {$column} INT UNSIGNED NULL DEFAULT NULL");
        }
    }
};
