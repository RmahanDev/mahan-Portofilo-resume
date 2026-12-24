<?php
/**
 * Security tables:
 *  - rate_limits: one token bucket per key. 'tokens' refills every second; 'blocked_until' is set when a
 *    bucket runs out and is the time the visitor's access is cut until; 'strikes' counts repeated overflows
 *    (each one doubles the next lock), 'strike_at' is when the last overflow happened.
 *  - captcha_used: solved captcha tokens that were already spent (they work once only); rows are deleted
 *    after a day.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS rate_limits (
        bucket        CHAR(64)         NOT NULL PRIMARY KEY,
        tokens        DOUBLE           NOT NULL DEFAULT 0,
        updated_at    INT UNSIGNED     NOT NULL DEFAULT 0,
        blocked_until INT UNSIGNED     NOT NULL DEFAULT 0,
        strikes       TINYINT UNSIGNED NOT NULL DEFAULT 0,
        strike_at     INT UNSIGNED     NOT NULL DEFAULT 0,
        expires_at    INT UNSIGNED     NOT NULL DEFAULT 0,
        KEY idx_rate_limits_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS captcha_used (
        token_hash CHAR(64)     NOT NULL PRIMARY KEY,
        expires_at INT UNSIGNED NOT NULL DEFAULT 0,
        KEY idx_captcha_used_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
