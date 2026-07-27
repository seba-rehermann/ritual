<?php
declare(strict_types=1);

/**
 * Auth helpers para Ritual Admin (bcrypt + CSRF).
 */

function admin_password_ok(string $pass): bool
{
    $hash = getenv('SEBAJI_ADMIN_PASSWORD_HASH') ?: '';
    if ($hash !== '') {
        return password_verify($pass, $hash);
    }
    $plain = getenv('SEBAJI_ADMIN_PASSWORD') ?: '';
    if ($plain !== '') {
        return hash_equals($plain, $pass);
    }
    return false;
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['admin_csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="admin_csrf" value="'
        . htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function admin_require_csrf(): void
{
    $tok = isset($_POST['admin_csrf']) ? (string) $_POST['admin_csrf'] : '';
    if ($tok === '' || !hash_equals(admin_csrf_token(), $tok)) {
        http_response_code(403);
        exit('CSRF inválido.');
    }
}

function admin_webroot(): string
{
    return dirname(__DIR__);
}
