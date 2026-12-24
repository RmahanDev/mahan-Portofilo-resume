<?php
/**
 * Rules for the public contact form (contact.php and contact-send.php).
 *
 * The browser checks the phone and the basic fields for a quick answer;
 * contact-send.php runs all of these checks again before a message is stored:
 *   - the mobile number must be a real Iranian mobile (09XXXXXXXXX);
 *   - the name and subject must look like words, not keyboard mashing;
 *   - the message must have a few real words, not repeated filler.
 */

declare(strict_types=1);

const CONTACT_MESSAGE_MIN_CHARS   = 15;
const CONTACT_MESSAGE_MIN_LETTERS = 10;
const CONTACT_MESSAGE_MIN_WORDS   = 3;
const CONTACT_SUBJECT_MIN_LETTERS = 3;
const CONTACT_NAME_MIN_LETTERS    = 2;

/** Persian (۰-۹) and Arabic-Indic (٠-٩) digits to Latin digits. */
function latin_digits(string $value): string
{
    return strtr($value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

/**
 * Iranian mobile number in 09XXXXXXXXX form, or null when it is not valid.
 * Accepts Persian/Arabic digits, spaces, dashes, parentheses, and +98 / 0098 / 98 / 9 forms.
 */
function mobile_normalize(string $raw): ?string
{
    $latin = latin_digits(trim($raw));
    if (preg_match('~[^0-9\s()+.\-]~', $latin)) {
        return null;
    }
    $number = preg_replace('~[^0-9+]~', '', $latin) ?? '';
    if (preg_match('~^(?:\+98|0098|98)0?(9\d{9})$~', $number, $m)
        || preg_match('~^0(9\d{9})$~', $number, $m)
        || preg_match('~^(9\d{9})$~', $number, $m)) {
        $normalized = '0' . $m[1];
        // Nine identical digits after 09 (09111111111) is a placeholder, not a line in use.
        return preg_match('~^09(\d)\1{8}$~', $normalized) === 1 ? null : $normalized;
    }
    return null;
}

/** True when text looks like keyboard mashing or repeated filler rather than real words. */
function contact_text_gibberish(string $text): bool
{
    if (!mb_check_encoding($text, 'UTF-8')) {
        return true;
    }
    $lower = mb_strtolower($text, 'UTF-8');
    preg_match_all('~\p{L}~u', $lower, $m);
    $letters = $m[0];
    $total = count($letters);
    if ($total < 2) {
        return true;
    }
    if (count(array_unique($letters)) / $total < 0.30) {
        return true;
    }
    $counts = array_count_values($letters);
    if ($total >= 10 && max($counts) / $total > 0.40) {
        return true;
    }
    // One letter repeated (ahhhhhh) or a short piece repeated at once (shshshsh) making up most of the text.
    foreach (['~(\p{L})\1{4,}~u', '~(\p{L}{2,4})\1{2,}~u'] as $pattern) {
        if (preg_match_all($pattern, $lower, $runs)) {
            foreach ($runs[0] as $run) {
                if (mb_strlen($run, 'UTF-8') / $total >= 0.5) {
                    return true;
                }
            }
        }
    }
    $words = preg_split('~\s+~u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $words = array_values(array_filter($words, static function (string $w): bool {
        return (bool) preg_match('~\p{L}~u', $w);
    }));
    if (count($words) >= 3) {
        $bare = array_map(static function (string $w): string {
            return mb_strtolower(trim($w, " \t\n\r\0\x0B.,!?؛،:;…\"'()[]{}«»-"), 'UTF-8');
        }, $words);
        if (count(array_unique($bare)) / count($words) < 0.5) {
            return true;
        }
    }
    // Latin words of four or more letters with no vowel ("lkjh", "mnbv"): keyboard mashing when half of them are like
    // that. Short acronyms such as CRM or SMS are not counted.
    $latinWords = [];
    foreach ($words as $w) {
        $plain = (string) preg_replace('~[^\p{L}]+~u', '', mb_strtolower($w, 'UTF-8'));
        if (preg_match('~^[a-z]{4,}$~', $plain) === 1) {
            $latinWords[] = $plain;
        }
    }
    if (count($latinWords) >= 3) {
        $noVowel = count(array_filter($latinWords, static fn(string $w): bool => preg_match('~[aeiouy]~', $w) !== 1));
        if ($noVowel / count($latinWords) >= 0.5) {
            return true;
        }
    }
    // Mostly Latin text with almost no vowels: "sdkfjhsdkjfh".
    $latin = preg_match_all('~[a-z]~', $lower);
    if ($latin >= 8 && $latin / $total >= 0.8) {
        $vowels = preg_match_all('~[aeiouy]~', $lower);
        if ($vowels / $latin < 0.15) {
            return true;
        }
    }
    return false;
}

/** Error text for a message that is too short or looks like gibberish; '' when it is acceptable. */
function contact_message_error(string $message): string
{
    $text = trim($message);
    $words = preg_split('~\s+~u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $letters = preg_match_all('~\p{L}~u', $text);
    if (mb_strlen($text, 'UTF-8') < CONTACT_MESSAGE_MIN_CHARS
        || $letters < CONTACT_MESSAGE_MIN_LETTERS
        || count($words) < CONTACT_MESSAGE_MIN_WORDS) {
        return 'متن پیام خیلی کوتاه است؛ لطفا کمی بیشتر توضیح بدهید (حداقل ۱۵ کاراکتر و ۳ کلمه).';
    }
    if (contact_text_gibberish($text)) {
        return 'متن پیام نامعتبر است؛ لطفا پیام خود را کامل و روان بنویسید.';
    }
    return '';
}

/** Error text for the sender name; '' when it looks like a name. */
function contact_name_error(string $name): string
{
    $name = trim($name);
    if (preg_match_all('~\p{L}~u', $name) < CONTACT_NAME_MIN_LETTERS || contact_text_gibberish($name)) {
        return 'نام فرستنده معتبر نیست؛ لطفا نام و نام خانوادگی را درست وارد کنید.';
    }
    return '';
}

/** Error text for the message subject; '' when it looks like a real subject. */
function contact_subject_error(string $subject): string
{
    $subject = trim($subject);
    if (preg_match_all('~\p{L}~u', $subject) < CONTACT_SUBJECT_MIN_LETTERS || contact_text_gibberish($subject)) {
        return 'موضوع پیام را واضح‌تر بنویسید.';
    }
    return '';
}
