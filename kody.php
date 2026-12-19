<?php
// Kódy cílů, zastávek a linek pro Apex DPMLJ (/kody/). Dřív samostatná stránka /kody-dpmlj/ s MySQL.
// Cíle a linky se vyplňují ručně: obsah/kody-cile.json, obsah/kody-linky.json.
// Zastávky jsou z GTFS (mapa-assets/data/stops.json, kód stanice = stop_code), aktualizuje je update-data.yml.
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/scripts/variableCheck.php"; // nastaví $l, $lang, $jazyky
require_once __DIR__ . "/scripts/fce.php";

$__appBase = isset($appBasePath) ? rtrim((string)$appBasePath, '/') : '';
$faviconHref = '/favicon.png';
$asset = static function (string $p) use ($__appBase): string {
    return ($__appBase === '' ? '' : $__appBase) . '/' . ltrim($p, '/');
};
$esc = static function ($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$t = static function (string $key, string $fallback = '') use ($lang) {
    return $lang[$key] ?? $fallback;
};
$href = static function (string $path) use ($l): string {
    return ll_url($path, null, $l);
};

$cileData = json_decode((string)file_get_contents(__DIR__ . '/obsah/kody-cile.json'), true) ?: [];
$skupiny = [];
foreach ($cileData['skupiny'] ?? [] as $s) {
    $skupiny[(int)$s['typ']] = ['nazev' => (string)$s['nazev'], 'cile' => []];
}
foreach ($cileData['cile'] ?? [] as $c) {
    $typ = (int)($c['typ'] ?? 0);
    if (!isset($skupiny[$typ])) $skupiny[$typ] = ['nazev' => '', 'cile' => []];
    $skupiny[$typ]['cile'][] = $c;
}
ksort($skupiny);
$skupiny = array_filter($skupiny, static fn($s) => $s['cile']);
foreach ($skupiny as &$s) {
    usort($s['cile'], static fn($a, $b) => (int)$a['kod'] <=> (int)$b['kod']);
}
unset($s);

$linky = (json_decode((string)file_get_contents(__DIR__ . '/obsah/kody-linky.json'), true) ?: [])['linky'] ?? [];

$zastavky = array_values(array_filter(
    json_decode((string)file_get_contents(__DIR__ . '/mapa-assets/data/stops.json'), true) ?: [],
    static fn($z) => trim((string)($z['code'] ?? '')) !== ''
));
if (class_exists('Collator')) {
    $__coll = new Collator('cs_CZ');
    usort($zastavky, static fn($a, $b) => $__coll->compare($a['name'], $b['name']) ?: ((int)$a['code'] <=> (int)$b['code']));
} else {
    usort($zastavky, static fn($a, $b) => strcmp($a['name'], $b['name']) ?: ((int)$a['code'] <=> (int)$b['code']));
}
$meta = json_decode((string)@file_get_contents(__DIR__ . '/mapa-assets/data/meta.json'), true) ?: [];
$platnost = '';
if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', (string)($meta['valid_from'] ?? ''), $m)) {
    $platnost = $l === 'en' ? sprintf('%d/%d/%s', (int)$m[2], (int)$m[3], $m[1]) : sprintf('%d. %d. %s', (int)$m[3], (int)$m[2], $m[1]);
}

$__host = $_SERVER['HTTP_HOST'] ?? 'tomaskrupicka.cz';
$__page = 'kody';
$selfUrl = 'https://' . $__host . ll_url($__page, null, $l);
$title = $t('kody_titulek', 'Kódy cílů, zastávek a linek pro Apex DPMLJ | Liberecké linky');
?>
<!DOCTYPE html>
<html lang="<?= $esc($l === 'cz' ? 'cs' : $l) ?>">
<head>
  <?php if (!empty($googleAnalyticsMeasurementId ?? '')): $gaId = $esc($googleAnalyticsMeasurementId); ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $gaId ?>"></script>
  <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', '<?= $gaId ?>');</script>
  <?php endif; ?>
  <meta charset="UTF-8">
  <title><?= $esc($title) ?></title>
  <meta name="description" content="<?= $esc($t('kody_popis')) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="Tomáš Krupička (https://tomaskrupicka.cz)">
  <link rel="icon" href="<?= $esc($faviconHref) ?>" type="image/png">
  <link rel="canonical" href="<?= $esc($selfUrl) ?>">
  <link rel="alternate" hreflang="cs" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'cz')) ?>">
  <link rel="alternate" hreflang="en" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'en')) ?>">
  <link rel="alternate" hreflang="x-default" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'cz')) ?>">
  <?php require __DIR__ . '/scripts/presmerovani.php'; ?>
  <script>
  // Staré odkazy /kody-dpmlj/?page=stops|lines|destinations (přesměrované sem) → kotva sekce.
  (function () {
    var p = new URLSearchParams(location.search).get('page');
    var k = {destinations: 'cile', stops: 'zastavky', lines: 'linky'}[p];
    if (!k) return;
    history.replaceState(null, '', location.pathname + '#' + k);
    document.addEventListener('DOMContentLoaded', function () { document.getElementById(k).scrollIntoView(); });
  })();
  </script>
  <link rel="stylesheet" href="<?= $esc($asset('css/css.css')) . av('css/css.css') ?>" type="text/css">
  <link rel="stylesheet" href="<?= $esc($asset('mapa-assets/navigace.css')) . av('mapa-assets/navigace.css') ?>" type="text/css">
  <link rel="stylesheet" href="<?= $esc($asset('mapa-assets/plany.css')) . av('mapa-assets/plany.css') ?>" type="text/css">
  <link rel="stylesheet" href="<?= $esc($asset('mapa-assets/kody.css')) . av('mapa-assets/kody.css') ?>" type="text/css">
</head>
<body class="nav-body">

<div class="roztahovak-modry">
  <div class="hlavicka container">
    <div id="nadpis">
      <h1><a class="nadpis-home" href="<?= $esc($href('') . '#prehled') ?>"><?= $esc($lang['hlavninadpis']) ?></a></h1>
      <span class="nadpis-sep">|</span>
      <span class="nadpis-switch">
        <a href="<?= $esc($href('')) ?>"><?= $esc($lang['prehled_nav'] ?? $lang['prehled']) ?></a>
        <a href="<?= $esc($href('mapa')) ?>"><?= $esc($t('mapa_nav', 'Živá mapa')) ?></a>
        <a href="<?= $esc($href('navigace')) ?>"><?= $esc($t('nav_nav', 'Navigace')) ?></a>
        <a href="<?= $esc($href('plany')) ?>"><?= $esc($t('plany_nav', 'Plány sítě')) ?></a>
        <a class="current" href="<?= $esc($href('kody')) ?>"><?= $esc($t('kody_nav', 'Kódy Apex')) ?></a>
      </span>
    </div>
    <div id="menu">
      <nav>
        <ul>
          <li class="lang-switch">
            <?php $__other = $l === 'cz' ? 'en' : 'cz'; ?>
            <a href="<?= $esc(ll_url($__page, null, $__other)) ?>"><?= strtoupper($esc($__other)) ?></a>
          </li>
        </ul>
      </nav>
    </div>
  </div>
</div>

<main class="nav-main kody-main">
  <h2><?= $esc($t('kody_nadpis', 'Kódy cílů, zastávek a linek pro Apex')) ?></h2>
  <p><?= $esc($t('kody_intro')) ?></p>
  <div class="plany-skok" role="navigation" aria-label="<?= $esc($t('kody_skok', 'Sekce')) ?>">
    <a href="#cile"><?= $esc($t('kody_cile', 'Cíle a nápisy')) ?></a>
    <a href="#zastavky"><?= $esc($t('kody_zastavky', 'Zastávky')) ?></a>
    <a href="#linky"><?= $esc($t('kody_linky', 'Linky')) ?></a>
  </div>

  <section id="cile">
    <h3><?= $esc($t('kody_cile', 'Cíle a nápisy')) ?></h3>
    <?php $__first = true; foreach ($skupiny as $typ => $s): ?>
    <details class="kody-skupina"<?= $__first ? ' open' : '' ?>>
      <summary><?= $esc($s['nazev']) ?> <span class="nav-count">(<?= count($s['cile']) ?>)</span></summary>
      <table class="kody-tab">
        <thead><tr><th><?= $esc($t('kody_kod', 'Kód')) ?></th><th><?= $esc($t('kody_cil', 'Cíl')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($s['cile'] as $c): ?>
          <tr><td><?= $esc($c['kod']) ?></td><td><?= $esc($c['cil']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
    <?php $__first = false; endforeach; ?>
  </section>

  <section id="zastavky">
    <h3><?= $esc($t('kody_zastavky', 'Zastávky')) ?></h3>
    <p class="nav-meta"><?= $esc(sprintf($t('kody_zastavky_zdroj', 'Podle jízdních řádů DPMLJ (GTFS) platných od %s.'), $platnost)) ?></p>
    <table class="kody-tab">
      <thead><tr><th><?= $esc($t('kody_kod', 'Kód')) ?></th><th><?= $esc($t('kody_zastavka', 'Zastávka')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($zastavky as $z): ?>
        <tr><td><?= $esc($z['code']) ?></td><td><?= $esc($z['name']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section id="linky">
    <h3><?= $esc($t('kody_linky', 'Linky')) ?></h3>
    <table class="kody-tab">
      <thead><tr><th><?= $esc($t('kody_kod', 'Kód')) ?></th><th><?= $esc($t('kody_linka', 'Linka')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($linky as $li): ?>
        <tr><td><?= $esc($li['kod']) ?></td><td><?= $esc($li['linka']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="nav-meta"><?= $esc($t('kody_linky_pozn', '*Některé cíle neumožňují zobrazení linky')) ?></p>
  </section>
</main>

<?php require __DIR__ . '/scripts/paticka.php'; ?>
</body>
</html>
