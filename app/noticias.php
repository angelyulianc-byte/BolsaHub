<?php
declare(strict_types=1);

/** Categorías de noticias: se consultan como RSS públicos (Google Noticias, en español). */
const CATEGORIAS_NOTICIAS = [
    'bolsa' => ['nombre' => 'Bolsa de valores', 'consulta' => 'bolsa de valores acciones inversión'],
    'cripto' => ['nombre' => 'Criptomonedas', 'consulta' => 'criptomonedas bitcoin ethereum'],
    'economia' => ['nombre' => 'Economía', 'consulta' => 'economía inflación tasas de interés dólar'],
    'wallstreet' => ['nombre' => 'Wall Street', 'consulta' => 'Wall Street S&P 500 Nasdaq'],
];
const MINUTOS_CACHE_NOTICIAS = 15;

function urlRssNoticias(string $categoria): string
{
    $q = CATEGORIAS_NOTICIAS[$categoria]['consulta'];
    return 'https://news.google.com/rss/search?q=' . rawurlencode($q . ' when:2d')
        . '&hl=es-419&gl=CO&ceid=CO:es-419';
}

/** Convierte el XML del RSS en una lista de noticias. Sin entidades externas. */
function parsearRss(string $xml): array
{
    $prev = libxml_use_internal_errors(true);
    $doc = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
    libxml_use_internal_errors($prev);
    if ($doc === false || !isset($doc->channel->item)) return [];
    $items = [];
    foreach ($doc->channel->item as $it) {
        $titulo = trim(html_entity_decode(strip_tags((string)$it->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $enlace = trim((string)$it->link);
        $fuente = trim((string)($it->source ?? ''));
        // Google Noticias agrega " - Fuente" al final del titular.
        if ($fuente !== '' && str_ends_with($titulo, ' - ' . $fuente)) {
            $titulo = substr($titulo, 0, -strlen(' - ' . $fuente));
        } elseif ($fuente === '' && ($pos = strrpos($titulo, ' - ')) !== false) {
            $fuente = substr($titulo, $pos + 3);
            $titulo = substr($titulo, 0, $pos);
        }
        $ts = strtotime((string)$it->pubDate);
        if ($titulo === '' || !str_starts_with($enlace, 'https://') || $ts === false) continue;
        $items[] = [
            'titulo' => mb_substr($titulo, 0, 300),
            'enlace' => $enlace,
            'fuente' => mb_substr($fuente, 0, 100),
            'fecha' => gmdate('c', $ts),
        ];
        if (count($items) >= 30) break;
    }
    return $items;
}

/**
 * Devuelve noticias de una categoría. Si el caché tiene más de 15 minutos intenta actualizarlo;
 * si internet falla, muestra lo último guardado.
 *
 * @return array{items:array,actualizado:?string,en_vivo:bool}
 */
function obtenerNoticias(PDO $pdo, string $categoria): array
{
    if (!isset(CATEGORIAS_NOTICIAS[$categoria])) {
        throw new InvalidArgumentException('Categoría no válida.');
    }
    $st = $pdo->prepare('SELECT MAX(obtenido_en) FROM noticias_cache WHERE categoria = :c');
    $st->execute([':c' => $categoria]);
    $ultima = $st->fetchColumn();
    $vencido = !$ultima || (time() - strtotime((string)$ultima)) > MINUTOS_CACHE_NOTICIAS * 60;
    $enVivo = true;
    if ($vencido) {
        $xml = httpGet(urlRssNoticias($categoria), 6);
        $nuevas = $xml !== null ? parsearRss($xml) : [];
        if ($nuevas) {
            $up = $pdo->prepare(
                'INSERT INTO noticias_cache (categoria, titulo, enlace, fuente, publicada_en)
                 VALUES (:c, :t, :e, :f, :p)
                 ON CONFLICT (categoria, enlace) DO UPDATE SET titulo = EXCLUDED.titulo, obtenido_en = now()'
            );
            foreach ($nuevas as $n) {
                $up->execute([':c' => $categoria, ':t' => $n['titulo'], ':e' => $n['enlace'], ':f' => $n['fuente'], ':p' => $n['fecha']]);
            }
            $pdo->exec("DELETE FROM noticias_cache WHERE publicada_en < now() - interval '7 days'");
        } else {
            $enVivo = false;
        }
    }
    $q = $pdo->prepare(
        'SELECT titulo, enlace, fuente, publicada_en FROM noticias_cache
          WHERE categoria = :c ORDER BY publicada_en DESC LIMIT 30'
    );
    $q->execute([':c' => $categoria]);
    $items = array_map(static fn(array $f): array => [
        'titulo' => $f['titulo'], 'enlace' => $f['enlace'], 'fuente' => $f['fuente'],
        'hace' => tiempoRelativo((string)$f['publicada_en']),
    ], $q->fetchAll());
    $st->execute([':c' => $categoria]);
    $act = $st->fetchColumn();
    return ['items' => $items, 'actualizado' => $act ? (string)$act : null, 'en_vivo' => $enVivo];
}
