<?php
declare(strict_types=1);

/** Escapa texto para HTML. Todo dato de usuario pasa por aquí antes de mostrarse. */
function escapar(?string $texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** PDO devuelve booleanos de PostgreSQL como true/'t'/1 según la configuración. */
function esVerdadero(mixed $v): bool
{
    return in_array($v, [true, 't', '1', 1, 'true'], true);
}

/** Dibuja un icono del sprite (app/vistas/iconos.php). */
function icono(string $nombre, string $clase = ''): string
{
    return '<svg class="ic ' . escapar($clase) . '" aria-hidden="true" focusable="false"><use href="#i-'
        . escapar($nombre) . '"/></svg>';
}

function iniciales(string $nombre): string
{
    $partes = preg_split('/\s+/u', trim($nombre)) ?: [];
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini !== '' ? $ini : '?';
}

function tiempoRelativo(string $fecha): string
{
    try {
        $t = new DateTimeImmutable($fecha);
    } catch (Throwable) {
        return '';
    }
    $d = time() - $t->getTimestamp();
    if ($d < 45) return 'ahora';
    if ($d < 3600) return intdiv($d, 60) . ' min';
    if ($d < 86400) return intdiv($d, 3600) . ' h';
    if ($d < 7 * 86400) return intdiv($d, 86400) . ' d';
    return fechaCorta($fecha);
}

function fechaCorta(string $fecha): string
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    try {
        $t = (new DateTimeImmutable($fecha))->setTimezone(new DateTimeZone(ZONA_HORARIA));
    } catch (Throwable) {
        return '';
    }
    return $t->format('j') . ' ' . $meses[(int)$t->format('n') - 1]
        . ($t->format('Y') !== date('Y') ? ' ' . $t->format('Y') : '');
}

function fechaLarga(string $fecha): string
{
    try {
        $t = (new DateTimeImmutable($fecha))->setTimezone(new DateTimeZone(ZONA_HORARIA));
    } catch (Throwable) {
        return '';
    }
    return fechaCorta($fecha) . ' ' . $t->format('Y') . ' · ' . $t->format('H:i');
}

/**
 * Convierte el texto de una publicación en HTML seguro: primero se escapa TODO,
 * después se convierten $CASHTAGS, #hashtags y @menciones en enlaces.
 */
function enriquecerTexto(string $texto): string
{
    $s = escapar($texto);
    $s = preg_replace_callback('/(?<![\w&])#(\p{L}[\p{L}\p{N}_]{1,29})/u', static function (array $m): string {
        $t = mb_strtolower($m[1]);
        return '<a class="hashtag" href="/buscar.php?q=' . rawurlencode('#' . $t) . '">#' . $t . '</a>';
    }, $s) ?? $s;
    $s = preg_replace_callback('/(?<![\w&;])\$([A-Za-z]{1,6})(?!\w)/u', static function (array $m): string {
        $t = strtoupper($m[1]);
        return '<a class="cashtag" href="/buscar.php?q=' . rawurlencode('$' . $t) . '">$' . $t . '</a>';
    }, $s) ?? $s;
    $s = preg_replace_callback('/(?<![\w@])@([A-Za-z0-9_]{3,20})(?!\w)/', static function (array $m): string {
        $u = strtolower($m[1]);
        return '<a class="mencion" href="/perfil.php?u=' . $u . '">@' . $u . '</a>';
    }, $s) ?? $s;
    return nl2br($s, false);
}

/** Etiquetas ($BTC, #etf) para guardar en la tabla etiquetas y calcular tendencias. */
function extraerEtiquetas(string $texto): array
{
    $e = [];
    if (preg_match_all('/(?<![\w&])\$([A-Za-z]{1,6})(?!\w)/u', $texto, $m)) {
        foreach ($m[1] as $x) $e['$' . strtoupper($x)] = true;
    }
    if (preg_match_all('/(?<![\w&])#(\p{L}[\p{L}\p{N}_]{1,29})/u', $texto, $m)) {
        foreach ($m[1] as $x) $e['#' . mb_strtolower($x)] = true;
    }
    return array_slice(array_map('strval', array_keys($e)), 0, 10);
}

/** Color de texto legible (blanco o negro) sobre un color de acento. */
function colorSobre(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return '#ffffff';
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return (($r * 299 + $g * 587 + $b * 114) / 1000) > 165 ? '#10131f' : '#ffffff';
}

/** Descarga una URL fija (nunca una dirección escrita por un usuario). */
function httpGet(string $url, int $timeout = 5): ?string
{
    if (!str_starts_with($url, 'https://')) {
        return null;
    }
    $ua = 'Mozilla/5.0 (compatible; BolsaHub/1.0; proyecto educativo)';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_ENCODING => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        $r = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch);
        return ($r !== false && $codigo >= 200 && $codigo < 300) ? (string)$r : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "User-Agent: $ua\r\n"]]);
    $r = @file_get_contents($url, false, $ctx);
    return $r === false ? null : $r;
}

function ipCliente(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return substr($ip, 0, 45);
}
