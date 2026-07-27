<?php
declare(strict_types=1);

/**
 * Lectura/escritura con flock para data/ compartida.
 */

function ritual_data_dir(): string
{
    return dirname(__DIR__) . '/data';
}

function ritual_file_read_locked(string $path, int $maxBytes = 1048576): string
{
    if (!is_readable($path)) {
        return '';
    }
    $fh = @fopen($path, 'rb');
    if ($fh === false) {
        return '';
    }
    try {
        flock($fh, LOCK_SH);
        $data = stream_get_contents($fh, $maxBytes);
        return $data === false ? '' : $data;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function ritual_file_write_locked(string $path, string $contents): bool
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $fh = @fopen($path, 'c+b');
    if ($fh === false) {
        return false;
    }
    try {
        flock($fh, LOCK_EX);
        ftruncate($fh, 0);
        rewind($fh);
        $ok = fwrite($fh, $contents) !== false;
        fflush($fh);
        return $ok;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function ritual_json_read(string $path, $default = [])
{
    $raw = ritual_file_read_locked($path);
    if ($raw === '') {
        return $default;
    }
    $dec = json_decode($raw, true);
    return $dec === null ? $default : $dec;
}

function ritual_json_write(string $path, $data): bool
{
    return ritual_file_write_locked(
        $path,
        (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
}

/** Título limpio para tracks (sin IDs de YouTube ni basura de filename). */
function ritual_track_label(string $basename): string
{
    $n = pathinfo($basename, PATHINFO_FILENAME);
    $n = preg_replace('/-[a-zA-Z0-9_-]{10,12}$/', '', $n) ?? $n;
    $n = str_replace(['_', '..'], [' ', '.'], $n);
    $n = preg_replace('/\s+/', ' ', $n) ?? $n;
    return trim($n);
}

/* ── Chat (JSON) ─────────────────────────────────────────────────── */

function ritual_chat_path(): string
{
    return ritual_data_dir() . '/mensajes.json';
}

function ritual_chat_legacy_path(): string
{
    return ritual_data_dir() . '/mensajes.txt';
}

/**
 * @return list<array{name:string,text:string,ts:int}>
 */
function ritual_chat_load(int $limit = 50): array
{
    $path = ritual_chat_path();
    if (is_readable($path)) {
        $rows = ritual_json_read($path, []);
        if (!is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $out[] = [
                'name' => (string) ($r['name'] ?? ''),
                'text' => (string) ($r['text'] ?? ''),
                'ts'   => (int) ($r['ts'] ?? 0),
            ];
        }
        return array_slice($out, -$limit);
    }

    // Migración única desde mensajes.txt (HTML legacy)
    $legacy = ritual_chat_legacy_path();
    if (!is_readable($legacy)) {
        return [];
    }
    $lines = file($legacy, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $out = [];
    foreach ($lines as $line) {
        if (preg_match("/<b>(.*?):<\\/b>\\s*(.*)<\\/div>/u", $line, $m)) {
            $out[] = [
                'name' => html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'),
                'text' => html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'),
                'ts'   => 0,
            ];
        }
    }
    ritual_json_write($path, $out);
    return array_slice($out, -$limit);
}

function ritual_chat_append(string $name, string $text): void
{
    $path = ritual_chat_path();
    $rows = ritual_chat_load(500);
    $rows[] = [
        'name' => mb_substr($name, 0, 50),
        'text' => mb_substr($text, 0, 300),
        'ts'   => time(),
    ];
    if (count($rows) > 500) {
        $rows = array_slice($rows, -500);
    }
    ritual_json_write($path, $rows);
}

function ritual_chat_clear(): void
{
    ritual_json_write(ritual_chat_path(), []);
}

function ritual_chat_delete_at(int $index): bool
{
    $rows = ritual_chat_load(500);
    if ($index < 0 || $index >= count($rows)) {
        return false;
    }
    array_splice($rows, $index, 1);
    return ritual_json_write(ritual_chat_path(), $rows);
}

/* ── Presencia / visitas ─────────────────────────────────────────── */

function ritual_presencia_path(): string
{
    return ritual_data_dir() . '/presencia.txt';
}

/**
 * @return array{count:int, is_new:bool}
 */
function ritual_presencia_touch(string $ip, int $ttl = 300): array
{
    $path = ritual_presencia_path();
    $fh = @fopen($path, 'c+b');
    if ($fh === false) {
        return ['count' => 1, 'is_new' => true];
    }
    try {
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $ips = $raw ? (json_decode($raw, true) ?: []) : [];
        if (!is_array($ips)) {
            $ips = [];
        }
        $ahora = time();
        $isNew = !isset($ips[$ip]);
        $ips[$ip] = $ahora;
        foreach ($ips as $k => $t) {
            if ($ahora - (int) $t > $ttl) {
                unset($ips[$k]);
            }
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) json_encode($ips));
        fflush($fh);
        return ['count' => count($ips), 'is_new' => $isNew];
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function ritual_presencia_count(int $ttl = 300): int
{
    $ips = ritual_json_read(ritual_presencia_path(), []);
    if (!is_array($ips)) {
        return 0;
    }
    $ahora = time();
    $n = 0;
    foreach ($ips as $t) {
        if ($ahora - (int) $t < $ttl) {
            $n++;
        }
    }
    return $n;
}

function ritual_visitas_path(): string
{
    return ritual_data_dir() . '/visitas.txt';
}

function ritual_visitas_increment(): int
{
    $path = ritual_visitas_path();
    $fh = @fopen($path, 'c+b');
    if ($fh === false) {
        return 0;
    }
    try {
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $n = max(0, (int) trim((string) $raw)) + 1;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) $n);
        fflush($fh);
        return $n;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function ritual_geo_cache_path(): string
{
    return ritual_data_dir() . '/geo_cache.json';
}

function ritual_geo_lookup(string $ip): string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return 'Red Local';
    }
    $cache = ritual_json_read(ritual_geo_cache_path(), []);
    if (!is_array($cache)) {
        $cache = [];
    }
    if (isset($cache[$ip]['city']) && isset($cache[$ip]['ts']) && time() - (int) $cache[$ip]['ts'] < 86400 * 30) {
        return (string) $cache[$ip]['city'];
    }
    $geo = 'Desconocida';
    $gj = @file_get_contents('https://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,city,country');
    if ($gj) {
        $gd = json_decode($gj);
        if ($gd && ($gd->status ?? '') === 'success') {
            $geo = $gd->city . ', ' . $gd->country;
        }
    }
    $cache[$ip] = ['city' => $geo, 'ts' => time()];
    if (count($cache) > 500) {
        $cache = array_slice($cache, -400, null, true);
    }
    ritual_json_write(ritual_geo_cache_path(), $cache);
    return $geo;
}
