<?php
declare(strict_types=1);

/**
 * Motor de subida Ritual — MIME + tamaño + nombre único.
 */

function ritual_webroot(): string
{
    return dirname(__DIR__);
}

function ritual_upload_max_bytes(): int
{
    return 100 * 1024 * 1024; // 100M — alineado a mis_ajustes.ini
}

/**
 * @return array{ok:bool, error?:string, path?:string}
 */
function ritual_process_upload(array $filesField): array
{
    if (($filesField['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error de subida.'];
    }
    if (($filesField['size'] ?? 0) <= 0 || ($filesField['size'] ?? 0) > ritual_upload_max_bytes()) {
        return ['ok' => false, 'error' => 'Archivo vacío o demasiado grande (máx. 100MB).'];
    }

    $ext = strtolower(pathinfo((string) $filesField['name'], PATHINFO_EXTENSION));
    $tmp = (string) ($filesField['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Subida inválida.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmp);

    $imageExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $videoExt = ['mp4', 'webm'];
    $audioExt = ['mp3', 'wav', 'ogg', 'm4a'];

    $imageMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $videoMime = ['video/mp4', 'video/webm'];
    $audioMime = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'audio/aac'];

    $baseDir = ritual_webroot();
    if (in_array($ext, $imageExt, true) && in_array($mime, $imageMime, true)) {
        $destDir = $baseDir . '/fotos/home';
        $kind = 'img';
    } elseif (in_array($ext, $videoExt, true) && in_array($mime, $videoMime, true)) {
        $destDir = $baseDir . '/videos/home';
        $kind = 'vid';
    } elseif (in_array($ext, $audioExt, true) && (in_array($mime, $audioMime, true) || str_starts_with($mime, 'audio/'))) {
        $destDir = $baseDir . '/musica/home';
        $kind = 'aud';
    } else {
        return ['ok' => false, 'error' => 'Tipo no permitido (extensión/MIME).'];
    }

    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo((string) $filesField['name'], PATHINFO_FILENAME)) ?: $kind;
    $filename = $safeBase . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $target   = $destDir . '/' . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'error' => 'No se pudo guardar en el depósito (home).'];
    }
    @chmod($target, 0644);
    return ['ok' => true, 'path' => $filename];
}

/**
 * @return array{ok:bool, error?:string, path?:string}
 */
function ritual_process_upload_medicina(array $filesField, string $slug): array
{
    if (($filesField['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error de subida.'];
    }
    if (($filesField['size'] ?? 0) <= 0 || ($filesField['size'] ?? 0) > ritual_upload_max_bytes()) {
        return ['ok' => false, 'error' => 'Archivo vacío o demasiado grande (máx. 100MB).'];
    }

    $ext = strtolower(pathinfo((string) $filesField['name'], PATHINFO_EXTENSION));
    $tmp = (string) ($filesField['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Subida inválida.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmp);
    $baseDir = ritual_webroot();
    $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower($slug)) ?: 'medicina';

    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
        && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        $destDir = $baseDir . '/fotos/medicina';
        $relPrefix = 'fotos/medicina/';
    } elseif (in_array($ext, ['mp4', 'webm'], true)
        && in_array($mime, ['video/mp4', 'video/webm'], true)) {
        $destDir = $baseDir . '/videos/medicina';
        $relPrefix = 'videos/medicina/';
    } else {
        return ['ok' => false, 'error' => 'En esta sección solo se permiten imágenes o videos.'];
    }

    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo((string) $filesField['name'], PATHINFO_FILENAME)) ?: 'file';
    $filename = $slug . '_' . $safe . '_' . date('Ymd_His') . '.' . $ext;
    $target = $destDir . '/' . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'error' => 'No se pudo guardar en el depósito (medicina).'];
    }
    @chmod($target, 0644);
    return ['ok' => true, 'path' => $relPrefix . $filename];
}

/**
 * Borra un archivo de home/ solo si está dentro del directorio permitido.
 * @param 'musica'|'fotos'|'videos' $kind
 */
function ritual_delete_home_media(string $kind, string $basename): array
{
    $basename = basename($basename);
    if ($basename === '' || $basename === '.' || $basename === '..') {
        return ['ok' => false, 'error' => 'Nombre inválido.'];
    }
    $map = [
        'musica' => ['dir' => 'musica/home', 'ext' => ['mp3', 'm4a', 'ogg', 'wav']],
        'fotos'  => ['dir' => 'fotos/home',  'ext' => ['jpg', 'jpeg', 'png', 'gif', 'webp']],
        'videos' => ['dir' => 'videos/home', 'ext' => ['mp4', 'webm']],
    ];
    if (!isset($map[$kind])) {
        return ['ok' => false, 'error' => 'Tipo inválido.'];
    }
    $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
    if (!in_array($ext, $map[$kind]['ext'], true)) {
        return ['ok' => false, 'error' => 'Extensión no permitida para borrar.'];
    }
    $path = ritual_webroot() . '/' . $map[$kind]['dir'] . '/' . $basename;
    $real = realpath($path);
    $root = realpath(ritual_webroot() . '/' . $map[$kind]['dir']);
    if ($real === false || $root === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'error' => 'Archivo no encontrado.'];
    }
    if (!@unlink($real)) {
        return ['ok' => false, 'error' => 'No se pudo eliminar.'];
    }
    return ['ok' => true];
}

/**
 * Renombra un archivo en home/ (mismo directorio, sanitize).
 * @param 'musica'|'fotos'|'videos' $kind
 */
function ritual_rename_home_media(string $kind, string $oldName, string $newBase): array
{
    $oldName = basename($oldName);
    $map = [
        'musica' => ['dir' => 'musica/home', 'ext' => ['mp3', 'm4a', 'ogg', 'wav']],
        'fotos'  => ['dir' => 'fotos/home',  'ext' => ['jpg', 'jpeg', 'png', 'gif', 'webp']],
        'videos' => ['dir' => 'videos/home', 'ext' => ['mp4', 'webm']],
    ];
    if (!isset($map[$kind])) {
        return ['ok' => false, 'error' => 'Tipo inválido.'];
    }
    $ext = strtolower(pathinfo($oldName, PATHINFO_EXTENSION));
    if (!in_array($ext, $map[$kind]['ext'], true)) {
        return ['ok' => false, 'error' => 'Extensión inválida.'];
    }
    $newBase = preg_replace('/[^a-zA-Z0-9._\- ]/', '', $newBase) ?? '';
    $newBase = trim(str_replace(' ', '_', $newBase));
    if ($newBase === '') {
        return ['ok' => false, 'error' => 'Nuevo nombre vacío.'];
    }
    $dir = ritual_webroot() . '/' . $map[$kind]['dir'];
    $old = $dir . '/' . $oldName;
    $new = $dir . '/' . $newBase . '.' . $ext;
    $realOld = realpath($old);
    $root = realpath($dir);
    if ($realOld === false || $root === false || !str_starts_with($realOld, $root . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'error' => 'Archivo no encontrado.'];
    }
    if (file_exists($new)) {
        return ['ok' => false, 'error' => 'Ya existe un archivo con ese nombre.'];
    }
    if (!@rename($realOld, $new)) {
        return ['ok' => false, 'error' => 'No se pudo renombrar.'];
    }
    return ['ok' => true, 'path' => basename($new)];
}
