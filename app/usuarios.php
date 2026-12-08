<?php
declare(strict_types=1);

/** Valida el formulario de registro. Devuelve valores limpios y errores por campo. */
function validarRegistro(array $in): array
{
    $err = [];
    $v = [];
    foreach (['nombre', 'usuario', 'correo', 'contrasena', 'confirmar'] as $c) {
        $x = $in[$c] ?? '';
        $v[$c] = is_string($x) ? (in_array($c, ['contrasena', 'confirmar'], true) ? $x : trim($x)) : '';
    }
    $v['usuario'] = ltrim(mb_strtolower($v['usuario']), '@');
    $v['correo'] = mb_strtolower($v['correo']);

    if (!preg_match('/\A[^\x00-\x1F\x7F<>]{2,60}\z/u', $v['nombre'])) {
        $err['nombre'] = 'Escribe tu nombre (2 a 60 caracteres, sin símbolos < >).';
    }
    if (!preg_match('/\A[a-z0-9_]{3,20}\z/', $v['usuario'])) {
        $err['usuario'] = 'Usuario de 3 a 20 caracteres: letras minúsculas, números o guion bajo.';
    }
    if (strlen($v['correo']) > 150 || filter_var($v['correo'], FILTER_VALIDATE_EMAIL) === false) {
        $err['correo'] = 'Escribe un correo válido.';
    }
    $errPass = validarContrasena($v['contrasena']);
    if ($errPass !== null) {
        $err['contrasena'] = $errPass;
    } elseif ($v['contrasena'] !== $v['confirmar']) {
        $err['confirmar'] = 'Las contraseñas no coinciden.';
    }
    if (empty($in['acepto'])) {
        $err['acepto'] = 'Debes aceptar para crear tu cuenta.';
    }
    return ['valores' => $v, 'errores' => $err];
}

function validarContrasena(string $p): ?string
{
    if (strlen($p) < 8 || strlen($p) > 72) {
        return 'La contraseña debe tener entre 8 y 72 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
        return 'Usa al menos una letra y un número.';
    }
    return null;
}

function usuarioDisponible(PDO $pdo, string $usuario): bool
{
    $st = $pdo->prepare('SELECT 1 FROM usuarios WHERE lower(usuario) = :u');
    $st->execute([':u' => strtolower($usuario)]);
    return $st->fetchColumn() === false;
}

/**
 * Crea la cuenta y sus preferencias. Devuelve ['id'=>int] o ['errores'=>[campo=>mensaje]].
 */
function registrarUsuario(PDO $pdo, array $v): array
{
    $paleta = array_keys(COLORES_ACENTO);
    $color = $paleta[random_int(0, count($paleta) - 1)];
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO usuarios (nombre, usuario, correo, contrasena_hash, color_avatar)
             VALUES (:nombre, :usuario, :correo, :hash, :color) RETURNING id'
        );
        $st->execute([
            ':nombre' => $v['nombre'], ':usuario' => $v['usuario'], ':correo' => $v['correo'],
            ':hash' => password_hash($v['contrasena'], PASSWORD_DEFAULT), ':color' => $color,
        ]);
        $id = (int)$st->fetchColumn();
        $pdo->prepare('INSERT INTO preferencias (usuario_id, acento) VALUES (:id, :a)')
            ->execute([':id' => $id, ':a' => $color]);
        $pdo->commit();
        return ['id' => $id];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode() === '23505') {
            $m = $e->getMessage();
            if (str_contains($m, 'uq_usuarios_correo')) {
                return ['errores' => ['correo' => 'Ese correo ya tiene una cuenta.']];
            }
            return ['errores' => ['usuario' => 'Ese nombre de usuario ya está en uso.']];
        }
        throw $e;
    }
}

/* ---------- Inicio de sesión con límite de intentos ---------- */

function loginBloqueado(PDO $pdo, string $clave): bool
{
    $pdo->exec("DELETE FROM intentos_login WHERE creado_en < now() - interval '1 day'");
    $st = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM intentos_login WHERE clave = :c AND creado_en > now() - interval '15 minutes') AS por_cuenta,
            (SELECT COUNT(*) FROM intentos_login WHERE ip = :i AND creado_en > now() - interval '15 minutes') AS por_ip"
    );
    $st->execute([':c' => $clave, ':i' => ipCliente()]);
    $f = $st->fetch();
    return (int)$f['por_cuenta'] >= 5 || (int)$f['por_ip'] >= 20;
}

function registrarIntentoFallido(PDO $pdo, string $clave): void
{
    $pdo->prepare('INSERT INTO intentos_login (clave, ip) VALUES (:c, :i)')
        ->execute([':c' => $clave, ':i' => ipCliente()]);
}

/** Devuelve el id del usuario si las credenciales son correctas; null si no. */
function verificarCredenciales(PDO $pdo, string $identificador, string $contrasena): ?int
{
    $ident = ltrim(mb_strtolower(trim($identificador)), '@');
    $st = $pdo->prepare(
        'SELECT id, contrasena_hash, activo FROM usuarios
          WHERE lower(correo) = :correo OR lower(usuario) = :usuario LIMIT 1'
    );
    $st->execute([':correo' => $ident, ':usuario' => $ident]);
    $u = $st->fetch();
    static $falso = null;
    $falso ??= password_hash('bolsahub-relleno', PASSWORD_DEFAULT);
    $hash = $u ? (string)$u['contrasena_hash'] : $falso; // mismo tiempo exista o no la cuenta
    $ok = password_verify($contrasena, $hash);
    return ($u && $ok && esVerdadero($u['activo'])) ? (int)$u['id'] : null;
}

function abrirSesion(int $usuarioId): void
{
    iniciarSesionSegura();
    session_regenerate_id(true);
    $_SESSION = [
        'usuario_id' => $usuarioId,
        'ultima_actividad' => time(),
        'csrf' => bin2hex(random_bytes(32)),
    ];
}

/* ---------- Perfiles ---------- */

function obtenerPerfil(PDO $pdo, string $handle, int $yo): ?array
{
    $st = $pdo->prepare(
        "SELECT u.id, u.nombre, u.usuario, u.bio, u.ubicacion, u.color_avatar, u.demo, u.creado_en,
                (SELECT COUNT(*) FROM seguidores s WHERE s.seguido_id = u.id) AS seguidores,
                (SELECT COUNT(*) FROM seguidores s WHERE s.seguidor_id = u.id) AS siguiendo,
                (SELECT COUNT(*) FROM publicaciones p WHERE p.usuario_id = u.id AND NOT p.eliminado AND p.padre_id IS NULL) AS publicaciones,
                (SELECT COUNT(*) FROM publicaciones p WHERE p.usuario_id = u.id AND NOT p.eliminado AND p.sentimiento = 'alcista') AS alcistas,
                (SELECT COUNT(*) FROM publicaciones p WHERE p.usuario_id = u.id AND NOT p.eliminado AND p.sentimiento = 'bajista') AS bajistas,
                EXISTS (SELECT 1 FROM seguidores s WHERE s.seguidor_id = :yo AND s.seguido_id = u.id) AS lo_sigo
           FROM usuarios u WHERE lower(u.usuario) = :handle AND u.activo = TRUE LIMIT 1"
    );
    $st->execute([':yo' => $yo, ':handle' => strtolower($handle)]);
    $p = $st->fetch();
    return $p ?: null;
}

function validarPerfil(array $in): array
{
    $err = [];
    $nombre = is_string($in['nombre'] ?? null) ? trim($in['nombre']) : '';
    $bio = is_string($in['bio'] ?? null) ? trim($in['bio']) : '';
    $ubic = is_string($in['ubicacion'] ?? null) ? trim($in['ubicacion']) : '';
    $color = is_string($in['color_avatar'] ?? null) ? strtolower(trim($in['color_avatar'])) : '';
    if (!preg_match('/\A[^\x00-\x1F\x7F<>]{2,60}\z/u', $nombre)) $err['nombre'] = 'Nombre de 2 a 60 caracteres, sin < >.';
    if (mb_strlen($bio) > 160 || preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F]/u', $bio)) $err['bio'] = 'La biografía admite hasta 160 caracteres, sin < >.';
    if (mb_strlen($ubic) > 40 || preg_match('/[<>\x00-\x1F]/u', $ubic)) $err['ubicacion'] = 'Ubicación de hasta 40 caracteres.';
    if (!preg_match('/\A#[0-9a-f]{6}\z/', $color)) $err['color_avatar'] = 'Color no válido.';
    return ['valores' => ['nombre' => $nombre, 'bio' => $bio, 'ubicacion' => $ubic, 'color_avatar' => $color], 'errores' => $err];
}

function actualizarPerfil(PDO $pdo, int $id, array $v): void
{
    $pdo->prepare('UPDATE usuarios SET nombre = :n, bio = :b, ubicacion = :u, color_avatar = :c WHERE id = :id')
        ->execute([':n' => $v['nombre'], ':b' => $v['bio'], ':u' => $v['ubicacion'], ':c' => $v['color_avatar'], ':id' => $id]);
}

function cambiarContrasena(PDO $pdo, int $id, string $actual, string $nueva): ?string
{
    $st = $pdo->prepare('SELECT contrasena_hash FROM usuarios WHERE id = :id');
    $st->execute([':id' => $id]);
    $hash = (string)$st->fetchColumn();
    if (!password_verify($actual, $hash)) return 'La contraseña actual no es correcta.';
    $e = validarContrasena($nueva);
    if ($e !== null) return $e;
    $pdo->prepare('UPDATE usuarios SET contrasena_hash = :h WHERE id = :id')
        ->execute([':h' => password_hash($nueva, PASSWORD_DEFAULT), ':id' => $id]);
    return null;
}

/** Valida y guarda las preferencias de apariencia. */
function validarPreferencias(array $in): ?array
{
    $d = preferenciasPorDefecto();
    $tema = $in['tema'] ?? $d['tema'];
    $fuente = $in['fuente'] ?? $d['fuente'];
    $tam = $in['tamano'] ?? $d['tamano'];
    $acento = $in['acento'] ?? $d['acento'];
    if (!is_string($tema) || !in_array($tema, ['claro', 'oscuro', 'sistema'], true)) return null;
    if (!is_string($fuente) || !in_array($fuente, ['moderna', 'clasica', 'mono'], true)) return null;
    if (!is_int($tam) || $tam < 13 || $tam > 22) return null;
    if (!is_string($acento) || !preg_match('/\A#[0-9a-fA-F]{6}\z/', $acento)) return null;
    return [
        'tema' => $tema, 'fuente' => $fuente, 'tamano' => $tam, 'acento' => strtolower($acento),
        'animaciones' => (bool)($in['animaciones'] ?? true), 'compacto' => (bool)($in['compacto'] ?? false),
    ];
}

function guardarPreferencias(PDO $pdo, int $id, array $p): void
{
    $st = $pdo->prepare(
        'INSERT INTO preferencias (usuario_id, tema, tamano, acento, fuente, animaciones, compacto)
         VALUES (:id, :tema, :tam, :ac, :fu, :an, :co)
         ON CONFLICT (usuario_id) DO UPDATE SET tema = EXCLUDED.tema, tamano = EXCLUDED.tamano,
            acento = EXCLUDED.acento, fuente = EXCLUDED.fuente,
            animaciones = EXCLUDED.animaciones, compacto = EXCLUDED.compacto'
    );
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->bindValue(':tema', $p['tema']);
    $st->bindValue(':tam', $p['tamano'], PDO::PARAM_INT);
    $st->bindValue(':ac', $p['acento']);
    $st->bindValue(':fu', $p['fuente']);
    $st->bindValue(':an', $p['animaciones'], PDO::PARAM_BOOL);
    $st->bindValue(':co', $p['compacto'], PDO::PARAM_BOOL);
    $st->execute();
}

/* ---------- Seguir ---------- */

/** Alterna seguir/dejar de seguir. Devuelve ['siguiendo'=>bool,'seguidores'=>int]. */
function alternarSeguir(PDO $pdo, int $yo, int $otro): array
{
    if ($yo === $otro) throw new InvalidArgumentException('No puedes seguirte a ti mismo.');
    $ex = $pdo->prepare('SELECT 1 FROM usuarios WHERE id = :id AND activo = TRUE');
    $ex->execute([':id' => $otro]);
    if (!$ex->fetchColumn()) throw new InvalidArgumentException('El usuario no existe.');
    $del = $pdo->prepare('DELETE FROM seguidores WHERE seguidor_id = :a AND seguido_id = :b');
    $del->execute([':a' => $yo, ':b' => $otro]);
    $siguiendo = false;
    if ($del->rowCount() === 0) {
        $pdo->prepare('INSERT INTO seguidores (seguidor_id, seguido_id) VALUES (:a, :b) ON CONFLICT DO NOTHING')
            ->execute([':a' => $yo, ':b' => $otro]);
        $siguiendo = true;
    }
    $c = $pdo->prepare('SELECT COUNT(*) FROM seguidores WHERE seguido_id = :b');
    $c->execute([':b' => $otro]);
    return ['siguiendo' => $siguiendo, 'seguidores' => (int)$c->fetchColumn()];
}

function sugerenciasSeguir(PDO $pdo, int $yo, int $n = 3): array
{
    $n = max(1, min(10, $n));
    $st = $pdo->prepare(
        "SELECT u.id, u.nombre, u.usuario, u.color_avatar, u.demo
           FROM usuarios u
          WHERE u.activo = TRUE AND u.id <> :yo
            AND NOT EXISTS (SELECT 1 FROM seguidores s WHERE s.seguidor_id = :yo2 AND s.seguido_id = u.id)
          ORDER BY (SELECT COUNT(*) FROM seguidores s2 WHERE s2.seguido_id = u.id) DESC, u.id DESC
          LIMIT $n"
    );
    $st->execute([':yo' => $yo, ':yo2' => $yo]);
    return $st->fetchAll();
}

function buscarUsuarios(PDO $pdo, string $q, int $yo): array
{
    $q = ltrim(trim($q), '@');
    if ($q === '' || mb_strlen($q) > 40) return [];
    $patron = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $st = $pdo->prepare(
        "SELECT u.id, u.nombre, u.usuario, u.color_avatar, u.demo, u.bio,
                EXISTS (SELECT 1 FROM seguidores s WHERE s.seguidor_id = :yo AND s.seguido_id = u.id) AS lo_sigo
           FROM usuarios u
          WHERE u.activo = TRUE AND (u.usuario ILIKE :p1 ESCAPE '!' OR u.nombre ILIKE :p2 ESCAPE '!')
          ORDER BY u.usuario LIMIT 10"
    );
    $st->execute([':yo' => $yo, ':p1' => $patron, ':p2' => $patron]);
    return $st->fetchAll();
}
