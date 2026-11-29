<?php
declare(strict_types=1);

/*
 * captcha.php - our own image CAPTCHA built with PHP GD (handout 7.1).
 *
 *  - 6 random characters (random_int), drawn rotated, with noise lines and dots.
 *  - The answer is kept ONLY in the server session (never sent to the page).
 *  - Compared case-insensitively.
 *  - Single use: the answer is erased on every check, so each attempt
 *    needs a new image. A refresh button loads a new one.
 *  - Each form (login, register, forgot) has its own CAPTCHA.
 * If the CAPTCHA field is deleted with browser tools, the answer is empty
 * and the server refuses the request.
 */

const CAPTCHA_FORMS = ['login', 'register', 'forgot'];
const CAPTCHA_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O or 1/I look-alikes

function captcha_output_image(string $form): never
{
    if (!in_array($form, CAPTCHA_FORMS, true)) {
        http_response_code(404);
        exit;
    }
    $answer = '';
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $answer .= CAPTCHA_ALPHABET[random_int(0, strlen(CAPTCHA_ALPHABET) - 1)];
    }
    $_SESSION['captcha'][$form] = ['answer' => $answer, 'created' => time()];

    $width = 240;
    $height = 72;
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 238, 244, 248));

    // Background noise dots
    for ($i = 0; $i < 500; $i++) {
        $c = imagecolorallocate($img, random_int(150, 210), random_int(160, 215), random_int(170, 220));
        imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $c);
    }

    // Each character: drawn small, scaled up, rotated, then placed with jitter.
    $palette = [[23, 59, 99], [16, 43, 73], [22, 140, 131], [41, 112, 184]];
    $slot = (int)(($width - 20) / CAPTCHA_LENGTH);
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $glyph = imagecreatetruecolor(12, 16);
        $bg = imagecolorallocate($glyph, 238, 244, 248);
        imagefill($glyph, 0, 0, $bg);
        [$r, $g, $b] = $palette[random_int(0, count($palette) - 1)];
        imagestring($glyph, 5, 2, 0, $answer[$i], imagecolorallocate($glyph, $r, $g, $b));
        $big = imagecreatetruecolor(36, 48);
        imagecopyresized($big, $glyph, 0, 0, 0, 0, 36, 48, 12, 16);
        $rotated = imagerotate($big, random_int(-25, 25), imagecolorallocate($big, 238, 244, 248));
        imagecolortransparent($rotated, imagecolorallocate($rotated, 238, 244, 248));
        imagecopy($img, $rotated, 10 + $i * $slot + random_int(-3, 3), random_int(2, 18), 0, 0, imagesx($rotated), imagesy($rotated));
        imagedestroy($glyph);
        imagedestroy($big);
        imagedestroy($rotated);
    }

    // Noise lines over the text
    imagesetthickness($img, 2);
    for ($i = 0; $i < 6; $i++) {
        $c = imagecolorallocate($img, random_int(60, 160), random_int(90, 170), random_int(110, 190));
        imageline($img, random_int(0, 40), random_int(0, $height), random_int($width - 40, $width), random_int(0, $height), $c);
    }

    send_no_cache_headers();
    header('Content-Type: image/png');
    imagepng($img);
    imagedestroy($img);
    exit;
}

/** True only if the typed answer matches. The stored answer is erased either way. */
function captcha_verify(string $form, string $typed): bool
{
    $stored = $_SESSION['captcha'][$form] ?? null;
    unset($_SESSION['captcha'][$form]);
    if (!$stored || time() - (int)$stored['created'] > 600 || $typed === '') {
        return false;
    }
    return hash_equals($stored['answer'], strtoupper(trim($typed)));
}
