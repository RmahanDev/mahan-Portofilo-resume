<?php
/**
 * Fix: colour the two code blocks in the WordPress security article (keywords, functions, strings and constants in separate colours).
 * Replaces only the exact blocks written by the earlier fix, so later edits made in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'wordpress-security-guide';
    $pairs = [
        [<<<'OLD'
<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;">define( 'DISALLOW_FILE_EDIT', true );</code></pre>
OLD,
        <<<'NEW'
<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;"><span style="color:#ffdb6e;">define</span><span style="color:#a7a7ad;">( </span><span style="color:#f2e3c6;">'DISALLOW_FILE_EDIT'</span><span style="color:#a7a7ad;">, </span><span style="color:#ff8064;">true</span><span style="color:#a7a7ad;"> );</span></code></pre>
NEW],
        [<<<'OLD'
<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;">add_filter( 'xmlrpc_enabled', '__return_false' );</code></pre>
OLD,
        <<<'NEW'
<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;"><span style="color:#ffdb6e;">add_filter</span><span style="color:#a7a7ad;">( </span><span style="color:#f2e3c6;">'xmlrpc_enabled'</span><span style="color:#a7a7ad;">, </span><span style="color:#f2e3c6;">'__return_false'</span><span style="color:#a7a7ad;"> );</span></code></pre>
NEW],
    ];
    $select = $pdo->prepare('SELECT body_html FROM posts WHERE slug = ?');
    $select->execute([$slug]);
    $body = $select->fetchColumn();
    $select->closeCursor();
    if (!is_string($body)) {
        return;
    }
    $changed = false;
    foreach ($pairs as [$from, $to]) {
        if (str_contains($body, $from)) {
            $body = str_replace($from, $to, $body);
            $changed = true;
        }
    }
    if ($changed) {
        $update = $pdo->prepare('UPDATE posts SET body_html = ? WHERE slug = ?');
        $update->execute([$body, $slug]);
    }
};
