<?php
/**
 * Move the 2026-12-24 text-update block of every article from the end of the body
 * to right after the opening "جواب کوتاه" callout, so the changed text appears near the top
 * where readers and Google see it, and the page still ends with its own closing section.
 *
 * Expected order on 2026-12-24: after 2026_12_24_001..016_*_text_update (the blocks were
 * appended to the end), and after 2026_12_24_017_move_new_sections_ahead, which moved the
 * new sections but left the update note where it was.
 * Each move runs once and is skipped when the marker already sits in the first block.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $marker = 'data-update="2026-12-24"';
    $note   = '<div class="callout" ' . $marker . '>';
    $select = $pdo->prepare('SELECT id, body_html FROM posts WHERE is_published = 1 ORDER BY id');
    $select->execute();
    $update = $pdo->prepare('UPDATE posts SET body_html = ? WHERE id = ?');

    foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $post) {
        $body = (string) $post['body_html'];

        // The first block after the opening callout decides: if it is already the update note, nothing to do.
        $first = strpos($body, $note);
        if ($first === false) {
            continue;
        }
        $head = '<div class="caption-post">';
        $callout = strpos($body, '<div class="callout">');
        if (str_starts_with($body, $head) && $callout !== false && $callout > $first) {
            continue;
        }

        // Read the update note (its own div, three lines) apart from the rest of the update block.
        $lines = explode("\n", $body);
        $noteOut = [];
        $seen = false;
        foreach ($lines as $i => $line) {
            if (!$seen && str_contains($line, $note)) {
                $seen = true;
                $noteOut[] = array_splice($lines, $i, 3);
                break;
            }
        }
        if (!$seen || !$noteOut) {
            continue;
        }
        $noteBlock = implode("\n", $noteOut[0]);
        $rest = implode("\n", $lines);

        // Put the note after the first callout div (which ends on the first line that is just </div>).
        $open = strpos($rest, '<div class="callout">');
        if ($open === false) {
            continue;
        }
        $end = strpos($rest, "</div>\n", $open);
        if ($end === false) {
            continue;
        }
        $end += strlen("</div>\n");
        $rest = substr($rest, 0, $end) . $noteBlock . "\n" . substr($rest, $end);

        $update->execute([$rest, (int) $post['id']]);
    }
};
