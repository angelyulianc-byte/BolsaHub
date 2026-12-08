<?php
declare(strict_types=1);

const SENTIMIENTOS = ['alcista', 'bajista', 'neutral'];

/** @return array{contenido:string,sentimiento:string,error:?string} */
function validarPublicacion(array $in): array
{
    $c = is_string($in['contenido'] ?? null) ? trim($in['contenido']) : '';
    $c = preg_replace("/\r\n?/", "\n", $c) ?? $c;
    $c = preg_replace("/\n{3,}/", "\n\n", $c) ?? $c;
    $s = is_string($in['sentimiento'] ?? null) ? $in['sentimiento'] : 'neutral';
    $error = null;
    if ($c === '') {
        $error = 'Escribe algo antes de publicar.';
    } elseif (mb_strlen($c) > MAX_PUBLICACION) {
        $error = 'Máximo ' . MAX_PUBLICACION . ' caracteres.';
    } elseif (!preg_match('//u', $c) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $c)) {
        $error = 'El texto contiene caracteres no permitidos.';
    } elseif (!in_array($s, SENTIMIENTOS, true)) {
        $error = 'Sentimiento no válido.';
    }
    return ['contenido' => $c, 'sentimiento' => $s, 'error' => $error];
}

/**
 * Crea una publicación (o una respuesta si $padreId no es null). Devuelve el id.
 * Lanza InvalidArgumentException con un mensaje seguro de mostrar.
 */
function crearPublicacion(PDO $pdo, int $usuarioId, string $contenido, string $sentimiento, ?int $padreId): int
{
    $lim = $pdo->prepare("SELECT COUNT(*) FROM publicaciones WHERE usuario_id = :u AND creado_en > now() - interval '1 minute'");
    $lim->execute([':u' => $usuarioId]);
    if ((int)$lim->fetchColumn() >= 8) {
        throw new InvalidArgumentException('Vas muy rápido. Espera un momento antes de publicar de nuevo.');
    }
    $dup = $pdo->prepare("SELECT 1 FROM publicaciones WHERE usuario_id = :u AND contenido = :c AND NOT eliminado AND creado_en > now() - interval '5 minutes'");
    $dup->execute([':u' => $usuarioId, ':c' => $contenido]);
    if ($dup->fetchColumn()) {
        throw new InvalidArgumentException('Ya publicaste exactamente eso hace unos minutos.');
    }
    $pdo->beginTransaction();
    try {
        if ($padreId !== null) {
            $p = $pdo->prepare('SELECT id, padre_id FROM publicaciones WHERE id = :id AND NOT eliminado');
            $p->execute([':id' => $padreId]);
            $fila = $p->fetch();
            if (!$fila) throw new InvalidArgumentException('La publicación original ya no existe.');
            // Las respuestas siempre cuelgan de la publicación raíz (un solo nivel).
            $padreId = $fila['padre_id'] !== null ? (int)$fila['padre_id'] : (int)$fila['id'];
        }
        $st = $pdo->prepare(
            'INSERT INTO publicaciones (usuario_id, padre_id, contenido, sentimiento)
             VALUES (:u, :p, :c, :s) RETURNING id'
        );
        $st->bindValue(':u', $usuarioId, PDO::PARAM_INT);
        $st->bindValue(':p', $padreId, $padreId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $st->bindValue(':c', $contenido);
        $st->bindValue(':s', $sentimiento);
        $st->execute();
        $id = (int)$st->fetchColumn();
        $et = $pdo->prepare('INSERT INTO etiquetas (publicacion_id, etiqueta) VALUES (:p, :e) ON CONFLICT DO NOTHING');
        foreach (extraerEtiquetas($contenido) as $e) {
            $et->execute([':p' => $id, ':e' => $e]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

const SQL_PUBLICACION =
    "SELECT p.id, p.contenido, p.sentimiento, p.creado_en, p.padre_id,
            u.id AS uid, u.nombre, u.usuario, u.color_avatar, u.demo,
            (SELECT COUNT(*) FROM me_gusta g WHERE g.publicacion_id = p.id) AS likes,
            (SELECT COUNT(*) FROM publicaciones r WHERE r.padre_id = p.id AND NOT r.eliminado) AS respuestas,
            EXISTS (SELECT 1 FROM me_gusta g WHERE g.publicacion_id = p.id AND g.usuario_id = :yo) AS mi_like,
            pu.usuario AS padre_usuario
       FROM publicaciones p
       JOIN usuarios u ON u.id = p.usuario_id
       LEFT JOIN publicaciones pp ON pp.id = p.padre_id
       LEFT JOIN usuarios pu ON pu.id = pp.usuario_id";

/**
 * Consulta de publicaciones con filtros fijos. Los valores siempre viajan como parámetros.
 * Filtros: modo = global|siguiendo|usuario|respuestas|likes|hilo|buscar, antes (cursor), uid, padre, q.
 *
 * @return array{filas:array,siguiente:?int}
 */
function consultarPublicaciones(PDO $pdo, int $yo, array $f, int $limite = 15): array
{
    $where = ['NOT p.eliminado', 'u.activo = TRUE'];
    $params = [':yo' => $yo];
    $orden = 'DESC';
    switch ($f['modo'] ?? 'global') {
        case 'siguiendo':
            $where[] = 'p.padre_id IS NULL';
            $where[] = '(p.usuario_id = :yo_a OR p.usuario_id IN (SELECT seguido_id FROM seguidores WHERE seguidor_id = :yo_b))';
            $params[':yo_a'] = $yo;
            $params[':yo_b'] = $yo;
            break;
        case 'usuario':
            $where[] = 'p.padre_id IS NULL AND p.usuario_id = :uid';
            $params[':uid'] = (int)$f['uid'];
            break;
        case 'respuestas':
            $where[] = 'p.padre_id IS NOT NULL AND p.usuario_id = :uid';
            $params[':uid'] = (int)$f['uid'];
            break;
        case 'likes':
            $where[] = 'p.id IN (SELECT publicacion_id FROM me_gusta WHERE usuario_id = :uid)';
            $params[':uid'] = (int)$f['uid'];
            break;
        case 'hilo':
            $where[] = 'p.padre_id = :padre';
            $params[':padre'] = (int)$f['padre'];
            $orden = 'ASC';
            $limite = 100;
            break;
        case 'buscar':
            $q = trim((string)($f['q'] ?? ''));
            if ($q === '' || mb_strlen($q) > 60) return ['filas' => [], 'siguiente' => null];
            $where[] = 'p.padre_id IS NULL';
            if ($q[0] === '$' || $q[0] === '#') {
                $where[] = 'EXISTS (SELECT 1 FROM etiquetas e WHERE e.publicacion_id = p.id AND e.etiqueta = :tag)';
                $params[':tag'] = $q[0] === '$' ? '$' . strtoupper(substr($q, 1)) : '#' . mb_strtolower(mb_substr($q, 1));
            } else {
                $where[] = "p.contenido ILIKE :patron ESCAPE '!'";
                $params[':patron'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            }
            break;
        default:
            $where[] = 'p.padre_id IS NULL';
    }
    $antes = (int)($f['antes'] ?? 0);
    if ($antes > 0 && $orden === 'DESC') {
        $where[] = 'p.id < :antes';
        $params[':antes'] = $antes;
    }
    $limite = max(1, min(50, $limite));
    $sql = SQL_PUBLICACION . ' WHERE ' . implode(' AND ', $where)
        . " ORDER BY p.id $orden LIMIT " . ($limite + 1);
    $st = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->execute();
    $filas = $st->fetchAll();
    $siguiente = null;
    if (count($filas) > $limite) {
        array_pop($filas);
        $siguiente = $orden === 'DESC' ? (int)$filas[count($filas) - 1]['id'] : null;
    }
    return ['filas' => $filas, 'siguiente' => $siguiente];
}

function obtenerPublicacion(PDO $pdo, int $id, int $yo): ?array
{
    $st = $pdo->prepare(SQL_PUBLICACION . ' WHERE p.id = :id AND NOT p.eliminado AND u.activo = TRUE');
    $st->bindValue(':yo', $yo, PDO::PARAM_INT);
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $f = $st->fetch();
    return $f ?: null;
}

/** Alterna el "me gusta". Devuelve ['activo'=>bool,'total'=>int]. */
function alternarLike(PDO $pdo, int $yo, int $publicacionId): array
{
    $ex = $pdo->prepare('SELECT 1 FROM publicaciones WHERE id = :id AND NOT eliminado');
    $ex->execute([':id' => $publicacionId]);
    if (!$ex->fetchColumn()) throw new InvalidArgumentException('La publicación ya no existe.');
    $del = $pdo->prepare('DELETE FROM me_gusta WHERE usuario_id = :u AND publicacion_id = :p');
    $del->execute([':u' => $yo, ':p' => $publicacionId]);
    $activo = false;
    if ($del->rowCount() === 0) {
        $pdo->prepare('INSERT INTO me_gusta (usuario_id, publicacion_id) VALUES (:u, :p) ON CONFLICT DO NOTHING')
            ->execute([':u' => $yo, ':p' => $publicacionId]);
        $activo = true;
    }
    $c = $pdo->prepare('SELECT COUNT(*) FROM me_gusta WHERE publicacion_id = :p');
    $c->execute([':p' => $publicacionId]);
    return ['activo' => $activo, 'total' => (int)$c->fetchColumn()];
}

/** Solo el autor puede eliminar; la fila se conserva (eliminado = true). */
function eliminarPublicacion(PDO $pdo, int $yo, int $id): bool
{
    $st = $pdo->prepare('UPDATE publicaciones SET eliminado = TRUE WHERE id = :id AND usuario_id = :u AND NOT eliminado');
    $st->execute([':id' => $id, ':u' => $yo]);
    return $st->rowCount() > 0;
}

/** Etiquetas más usadas en los últimos 3 días. */
function tendencias(PDO $pdo, int $n = 6): array
{
    $n = max(1, min(20, $n));
    $st = $pdo->query(
        "SELECT e.etiqueta, COUNT(*) AS total
           FROM etiquetas e JOIN publicaciones p ON p.id = e.publicacion_id
          WHERE NOT p.eliminado AND p.creado_en > now() - interval '3 days'
          GROUP BY e.etiqueta ORDER BY total DESC, e.etiqueta LIMIT $n"
    );
    return $st->fetchAll();
}

function estadisticasGlobales(PDO $pdo): array
{
    $f = $pdo->query(
        "SELECT (SELECT COUNT(*) FROM usuarios WHERE activo) AS usuarios,
                (SELECT COUNT(*) FROM publicaciones WHERE NOT eliminado) AS publicaciones"
    )->fetch();
    return ['usuarios' => (int)$f['usuarios'], 'publicaciones' => (int)$f['publicaciones']];
}
