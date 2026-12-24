<?php
// Hidden captcha endpoint for the free downloads (see assets/js/tools.js).
//   ?a=challenge             -> {"c": "...", "z": 3}
//   ?a=solve&c=...&n=...     -> {"t": "token"} or HTTP 403
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true) || analytics_is_bot($ua)) {
    http_response_code(403);
    exit('{"error":"bot"}');
}

$scope = captcha_scope((string) ($_GET['s'] ?? 'download'));
$action = (string) ($_GET['a'] ?? '');
if ($action === 'challenge') {
    echo json_encode(['c' => captcha_challenge($scope), 'z' => CAPTCHA_ZEROS, 'wait' => CAPTCHA_MIN_SECONDS]);
    exit;
}
if ($action === 'solve') {
    $token = captcha_solve((string) ($_GET['c'] ?? ''), (string) ($_GET['n'] ?? ''), $scope);
    if ($token === null) {
        http_response_code(403);
        exit('{"error":"failed"}');
    }
    echo json_encode(['t' => $token]);
    exit;
}
http_response_code(400);
echo '{"error":"bad request"}';
