<?php
// Time on page: receives the seconds that assets/js/visit-time.js reports for a counted page view.
// Always answers 204 (405 for a request that is not a POST), so a visitor's browser never shows an error for it.
require __DIR__ . '/app/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

$token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
$visit = analytics_timer_visit($token);
// One report can add at most ANALYTICS_TIMER_BEAT_MAX seconds, and active time never exceeds open time.
$open = max(0, min(ANALYTICS_TIMER_BEAT_MAX, (int) ($_POST['open'] ?? 0)));
$active = max(0, min($open, (int) ($_POST['active'] ?? 0)));

if ($visit > 0 && $open > 0) { 
    try {
        // Both counters stop at the same cap, so active can never grow past open.
        q(
            'UPDATE visits
             SET open_seconds   = LEAST(COALESCE(open_seconds, 0) + ?, ?),
                 active_seconds = LEAST(COALESCE(active_seconds, 0) + ?, ?)
             WHERE id = ?',
            [$open, ANALYTICS_TIMER_VISIT_MAX, $active, ANALYTICS_TIMER_VISIT_MAX, $visit]
        );
    } catch (Throwable $e) {
        // Statistics must never break a visit: this report is simply not stored.
    }
}

http_response_code(204);
