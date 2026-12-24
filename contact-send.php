<?php
// AJAX endpoint for the contact form: validates and stores the message.
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function reply(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, 'Method not allowed');
}

$field = static fn(string $k, int $max): string => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);

$name    = $field('nameContact', 200);
$email   = $field('emailContact', 200);
$phone   = $field('phoneContact', 50);
$subject = $field('subjectContact', 300);
$message = $field('messageContact', 5000);

// Bots fill the hidden "website" field or submit instantly; pretend success.
$ts = (int) ($_POST['ts'] ?? 0);
if ($field('website', 200) !== '' || ($ts > 0 && time() - $ts < 3)) {
    reply(200, setting('contact_success_text'));
}

// The browser must have solved the hidden captcha puzzle first (see assets/js/tools.js).
// The token belongs to the contact form only ('contact') and works once.
$captcha = (string) ($_POST['captcha'] ?? '');
if (!captcha_token_valid($captcha, 'contact')) {
    reply(403, 'تایید امنیتی انجام نشد. لطفا دوباره تلاش کنید.');
}

if ($name === '' || $email === '' || $phone === '' || $subject === '' || $message === '') {
    reply(422, 'لطفا همه فیلدهای ضروری را پر کنید.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    reply(422, 'ایمیل نادرست است.');
}

$mobile = mobile_normalize($phone);
if ($mobile === null) {
    reply(422, 'شماره موبایل معتبر نیست؛ نمونهٔ درست: ۰۹۱۲۱۲۳۴۵۶۷');
}
$error = contact_name_error($name);
if ($error !== '') {
    reply(422, $error);
}
$error = contact_subject_error($subject);
if ($error !== '') {
    reply(422, $error);
}
$error = contact_message_error($message);
if ($error !== '') {
    reply(422, $error);
}

// The same text from the same email address again within a day is a resend or a bot replaying one message.
$duplicate = (int) row(
    'SELECT COUNT(*) AS c FROM messages WHERE email = ? AND message = ? AND created_at > (NOW() - INTERVAL 1 DAY)',
    [$email, $message]
)['c'];
if ($duplicate > 0) {
    reply(422, 'این پیام قبلا ارسال شده است؛ لطفا پیام تکراری نفرستید.');
}

// One email address cannot fill the inbox: at most 3 messages an hour, whatever IP address they come from.
$fromEmail = (int) row(
    'SELECT COUNT(*) AS c FROM messages WHERE email = ? AND created_at > (NOW() - INTERVAL 1 HOUR)',
    [$email]
)['c'];
if ($fromEmail >= 3) {
    reply(429, 'از این ایمیل در یک ساعت گذشته پیام زیادی ارسال شده است، لطفا کمی بعد دوباره تلاش کنید.');
}

// Use the token up only now, so a typo in the form does not waste the puzzle the visitor's browser solved.
// A replayed token (sent a second time) is refused here.
if (!captcha_token_spend($captcha, 'contact')) {
    reply(403, 'تایید امنیتی انجام نشد. لطفا دوباره تلاش کنید.');
}

$ip = client_ip();
$recent = (int) row(
    'SELECT COUNT(*) AS c FROM messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)',
    [$ip]
)['c'];
if ($recent >= 5) {
    reply(429, 'تعداد پیام‌های ارسالی شما زیاد است، لطفا کمی بعد دوباره تلاش کنید.');
}

q(
    'INSERT INTO messages (name, email, phone, subject, message, ip) VALUES (?, ?, ?, ?, ?, ?)',
    [$name, $email, $mobile, $subject, $message, $ip]
);

reply(200, setting('contact_success_text'));
