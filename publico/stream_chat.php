<?php
/**
 * API ligera: últimos mensajes del chat Ritual (para stream.php).
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$chat_file = __DIR__ . '/data/mensajes.txt';
$presencia_file = __DIR__ . '/data/presencia.txt';

$html = '';
if (is_readable($chat_file)) {
    $lineas = file($chat_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $html = implode("\n", array_slice($lineas, -40));
}

$almas = 0;
$ahora = time();
if (is_readable($presencia_file)) {
    $raw = file_get_contents($presencia_file);
    $ips = json_decode($raw ?: '[]', true);
    if (is_array($ips)) {
        foreach ($ips as $t) {
            if ($ahora - (int) $t < 300) {
                $almas++;
            }
        }
    }
}

echo json_encode([
    'html'  => $html,
    'almas' => $almas,
], JSON_UNESCAPED_UNICODE);
