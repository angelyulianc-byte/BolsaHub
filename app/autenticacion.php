<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

function esHttps(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

/** Cabeceras de seguridad. No se usan scripts ni fuentes externas, así que la política es estricta. */
function enviarCabecerasSeguridad(): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; "
        . "script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}

function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('BHSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => esHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    enviarCabecerasSeguridad();
}

function tokenCsrf(): string
{
    iniciarSesionSegura();
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido(mixed $enviado): bool
{
    iniciarSesionSegura();
    return is_string($enviado) && isset($_SESSION['csrf']) && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $enviado);
}

function cerrarSesionLocal(): void
{
    iniciarSesionSegura();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

function preferenciasPorDefecto(): array
{
    return ['tema' => 'sistema', 'tamano' => 16, 'acento' => '#7c4dff',
        'fuente' => 'moderna', 'animaciones' => true, 'compacto' => false];
}

/** Usuario con sesión activa (o null). Se consulta la BD en cada petición: no se confía solo en la cookie. */
function usuarioActual(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    iniciarSesionSegura();
    $id = $_SESSION['usuario_id'] ?? null;
    if (!is_int($id)) return $cache = null;
    $ultima = $_SESSION['ultima_actividad'] ?? 0;
    if (!is_int($ultima) || time() - $ultima > 43200) { // 12 horas sin actividad
        cerrarSesionLocal();
        return $cache = null;
    }
    try {
        $st = conectarPDO()->prepare(
            'SELECT u.id, u.nombre, u.usuario, u.correo, u.bio, u.ubicacion, u.color_avatar, u.rol, u.creado_en,
                    p.tema, p.tamano, p.acento, p.fuente, p.animaciones, p.compacto
               FROM usuarios u LEFT JOIN preferencias p ON p.usuario_id = u.id
              WHERE u.id = :id AND u.activo = TRUE LIMIT 1'
        );
        $st->execute([':id' => $id]);
        $u = $st->fetch();
        if (!$u) {
            cerrarSesionLocal();
            return $cache = null;
        }
        $_SESSION['ultima_actividad'] = time();
        $u['id'] = (int)$u['id'];
        return $cache = $u;
    } catch (Throwable $e) {
        error_log('BolsaHub: no se pudo validar la sesión: ' . get_class($e));
        return $cache = null;
    }
}

/** Preferencias normalizadas de un usuario (con valores por defecto). */
function prefsDe(?array $u): array
{
    $d = preferenciasPorDefecto();
    if (!$u) return $d;
    return [
        'tema' => in_array($u['tema'] ?? null, ['claro', 'oscuro', 'sistema'], true) ? $u['tema'] : $d['tema'],
        'tamano' => max(13, min(22, (int)($u['tamano'] ?? $d['tamano']))),
        'acento' => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($u['acento'] ?? '')) ? strtolower($u['acento']) : $d['acento'],
        'fuente' => in_array($u['fuente'] ?? null, ['moderna', 'clasica', 'mono'], true) ? $u['fuente'] : $d['fuente'],
        'animaciones' => isset($u['animaciones']) ? esVerdadero($u['animaciones']) : $d['animaciones'],
        'compacto' => isset($u['compacto']) ? esVerdadero($u['compacto']) : $d['compacto'],
    ];
}

function exigirAcceso(): array
{
    $u = usuarioActual();
    if ($u === null) {
        header('Location: /login.php', true, 302);
        exit;
    }
    return $u;
}

/** Páginas de invitados (login/registro): si ya hay sesión, van directo al inicio. */
function exigirInvitado(): void
{
    if (usuarioActual() !== null) {
        header('Location: /inicio.php', true, 302);
        exit;
    }
}
