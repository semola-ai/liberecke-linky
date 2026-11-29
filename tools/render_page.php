<?php
// Vyrenderuje jednu stránku aplikace do stdout (volá tools/build_static.py).
// php tools/render_page.php <skript.php> <URI> [<GET jako JSON>]
[$_, $script, $uri] = $argv;
$_GET = json_decode($argv[3] ?? '{}', true) ?: [];
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['HTTP_HOST'] = 'tomaskrupicka.cz';
$root = dirname(__DIR__);
chdir($root);
require $root . '/' . $script;
