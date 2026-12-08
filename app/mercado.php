<?php
declare(strict_types=1);

/**
 * Precios de mercado con caché en la base de datos.
 * Criptomonedas: API pública de CoinGecko. Acciones e índices: CSV público de Stooq.
 * Son datos con posible retraso: sirven para informarse, no para operar.
 */

const SEGUNDOS_CACHE_CRIPTO = 120;
const SEGUNDOS_CACHE_ACCIONES = 300;

const ACCIONES_SEGUIDAS = [
    '^spx' => 'S&P 500', '^ndq' => 'Nasdaq 100', '^dji' => 'Dow Jones',
    'aapl.us' => 'Apple', 'msft.us' => 'Microsoft', 'nvda.us' => 'NVIDIA',
    'tsla.us' => 'Tesla', 'amzn.us' => 'Amazon', 'googl.us' => 'Alphabet', 'meta.us' => 'Meta',
];

function leerCacheMercado(PDO $pdo, string $clave): ?array
{
    $st = $pdo->prepare('SELECT datos, actualizado_en FROM mercado_cache WHERE clave = :c');
    $st->execute([':c' => $clave]);
    $f = $st->fetch();
    if (!$f) return null;
    $datos = json_decode((string)$f['datos'], true);
    return is_array($datos) ? ['datos' => $datos, 'edad' => time() - strtotime((string)$f['actualizado_en']), 'fecha' => (string)$f['actualizado_en']] : null;
}

function guardarCacheMercado(PDO $pdo, string $clave, array $datos): void
{
    $pdo->prepare(
        'INSERT INTO mercado_cache (clave, datos, actualizado_en) VALUES (:c, :d, now())
         ON CONFLICT (clave) DO UPDATE SET datos = EXCLUDED.datos, actualizado_en = now()'
    )->execute([':c' => $clave, ':d' => json_encode($datos, JSON_UNESCAPED_UNICODE)]);
}

function descargarCripto(): ?array
{
    $url = 'https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&order=market_cap_desc'
        . '&per_page=20&page=1&sparkline=false&price_change_percentage=24h,7d';
    $json = httpGet($url, 6);
    $lista = $json !== null ? json_decode($json, true) : null;
    if (!is_array($lista) || !$lista) return null;
    $salida = [];
    foreach ($lista as $c) {
        if (!is_array($c) || !isset($c['symbol'], $c['name'], $c['current_price'])) continue;
        $salida[] = [
            'simbolo' => strtoupper((string)$c['symbol']),
            'nombre' => (string)$c['name'],
            'precio' => (float)$c['current_price'],
            'cambio24' => isset($c['price_change_percentage_24h_in_currency']) ? round((float)$c['price_change_percentage_24h_in_currency'], 2) : null,
            'cambio7d' => isset($c['price_change_percentage_7d_in_currency']) ? round((float)$c['price_change_percentage_7d_in_currency'], 2) : null,
            'capital' => isset($c['market_cap']) ? (float)$c['market_cap'] : null,
        ];
    }
    return $salida ?: null;
}

function descargarAcciones(): ?array
{
    $simbolos = implode('+', array_map('rawurlencode', array_keys(ACCIONES_SEGUIDAS)));
    $csv = httpGet('https://stooq.com/q/l/?s=' . $simbolos . '&f=sd2t2ohlcv&h&e=csv', 6);
    if ($csv === null) return null;
    $salida = [];
    $lineas = preg_split('/\R/', trim($csv)) ?: [];
    array_shift($lineas); // encabezado
    foreach ($lineas as $linea) {
        $c = str_getcsv($linea, ',', '"', '');
        if (count($c) < 7) continue;
        $sim = strtolower($c[0]);
        if (!isset(ACCIONES_SEGUIDAS[$sim]) || !is_numeric($c[3]) || !is_numeric($c[6]) || (float)$c[3] <= 0) continue;
        $abre = (float)$c[3];
        $cierra = (float)$c[6];
        $salida[] = [
            'simbolo' => str_starts_with($sim, '^') ? strtoupper(substr($sim, 1)) : strtoupper(explode('.', $sim)[0]),
            'nombre' => ACCIONES_SEGUIDAS[$sim],
            'precio' => $cierra,
            'cambio' => round(($cierra - $abre) / $abre * 100, 2),
            'indice' => str_starts_with($sim, '^'),
        ];
    }
    return $salida ?: null;
}

/**
 * @return array{cripto:array,acciones:array,actualizado:?string,parcial:bool}
 */
function obtenerMercado(PDO $pdo): array
{
    $resultado = ['cripto' => [], 'acciones' => [], 'actualizado' => null, 'parcial' => false];
    $fuentes = [
        'cripto' => [SEGUNDOS_CACHE_CRIPTO, 'descargarCripto'],
        'acciones' => [SEGUNDOS_CACHE_ACCIONES, 'descargarAcciones'],
    ];
    foreach ($fuentes as $clave => [$ttl, $descargar]) {
        $cache = leerCacheMercado($pdo, $clave);
        if ($cache === null || $cache['edad'] > $ttl) {
            $nuevo = $descargar();
            if ($nuevo !== null) {
                guardarCacheMercado($pdo, $clave, $nuevo);
                $cache = ['datos' => $nuevo, 'edad' => 0, 'fecha' => date('c')];
            } elseif ($cache === null) {
                $resultado['parcial'] = true;
                continue;
            } else {
                $resultado['parcial'] = true; // se muestra lo último guardado
            }
        }
        $resultado[$clave] = $cache['datos'];
        if ($resultado['actualizado'] === null || $cache['fecha'] < $resultado['actualizado']) {
            $resultado['actualizado'] = $cache['fecha'];
        }
    }
    return $resultado;
}
