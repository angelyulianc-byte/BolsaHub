<?php
// Prueba sin internet: el lector de RSS con un ejemplo y con XML malicioso (XXE).
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/noticias.php';
$ok = '<?xml version="1.0"?><rss><channel><item><title>Bolsa sube - Diario X</title><link>https://example.com/a</link><pubDate>Mon, 07 Dec 2026 10:00:00 GMT</pubDate><source>Diario X</source></item><item><title>Malo</title><link>javascript:alert(1)</link></item></channel></rss>';
$r = parsearRss($ok);
echo count($r) === 1 && $r[0]['enlace'] === 'https://example.com/a' ? "OK rss valido\n" : "FALLA rss\n";
$xxe = '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&x;</title><link>https://e.com/</link></item></channel></rss>';
$r = parsearRss($xxe);
echo (!$r || strpos(json_encode($r), 'root:') === false) ? "OK sin XXE\n" : "FALLA XXE\n";
