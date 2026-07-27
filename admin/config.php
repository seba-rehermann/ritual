<?php
declare(strict_types=1);

define('BASE_URL_PUBLIC', 'https://ritual.sebaji.org');
define('BASE_URL_ADMIN', 'https://admin-ritual.sebaji.org');

/**
 * Configuración y secretos vía entorno (.env / compose).
 *
 *   SEBAJI_YOUTUBE_CANAL_URL
 *   SEBAJI_ADMIN_PASSWORD_HASH   (preferido, bcrypt)
 *   SEBAJI_ADMIN_PASSWORD        (fallback plaintext)
 *   TELEGRAM_BOT_TOKEN
 *   TELEGRAM_CHAT_ID
 */

$nombre_sitio = 'Sebaji';

$enlace_youtube_canal = getenv('SEBAJI_YOUTUBE_CANAL_URL') ?: 'https://www.youtube.com/@sebajiyou';

$bot_token = getenv('TELEGRAM_BOT_TOKEN') ?: '';
$chat_id   = getenv('TELEGRAM_CHAT_ID')   ?: '';

function avisarTelegram(string $msg, string $token, string $id): void
{
    if ($token === '' || $id === '') {
        return;
    }
    $cmd = 'curl -s -X POST https://api.telegram.org/bot' . $token
         . '/sendMessage -d chat_id=' . $id
         . ' -d text=' . escapeshellarg($msg);
    exec($cmd . ' > /dev/null &');
}

$__ritual_lib = __DIR__ . '/lib';
if (is_dir($__ritual_lib)) {
    require_once $__ritual_lib . '/ritual_io.php';
    require_once $__ritual_lib . '/home_config_lib.php';
    require_once $__ritual_lib . '/ritual_upload.php';
    require_once $__ritual_lib . '/admin_auth.php';
}
unset($__ritual_lib);
