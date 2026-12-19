<?php
// Plány sítě a dobové přehledy linek (/plany/). Seznam a popisky: obsah/plany.json.
// Soubory i náhledy leží v R2 pod /liberecke-linky/jr/ (obsluhuje Worker blogu), ne v gitu.
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/scripts/variableCheck.php"; // nastaví $l, $lang, $jazyky
require_once __DIR__ . "/scripts/fce.php";

$__appBase = isset($appBasePath) ? rtrim((string)$appBasePath, '/') : '';
$faviconHref = '/favicon.png';   // ikona blogu tomaskrupicka.cz, jehož jsou liberecké linky součástí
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
// Soubor v jr/ → URL (mezery, diakritika a závorky zakódované po částech cesty).
$jr = static function (string $rel) use ($asset): string {
    return $asset('jr/' . implode('/', array_map('rawurlencode', explode('/', $rel))));
};
// Datum „1972“ nebo „1996-01-01“ → text pro kartu.
$datumText = static function (string $d) use ($l): string {
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) {
        if ($l === 'en') {
            $mon = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return (int)$m[3] . ' ' . $mon[(int)$m[2]] . ' ' . $m[1];
        }
        return (int)$m[3] . '. ' . (int)$m[2] . '. ' . $m[1];
    }
    return $d;
};

$plany = json_decode((string)file_get_contents(__DIR__ . '/obsah/plany.json'), true) ?: [];
// Skupiny po desetiletích (podle roku v poli datum), bez data na konec.
$skupiny = [];
foreach ($plany as $p) {
    $rok = (int)substr((string)($p['datum'] ?? ''), 0, 4);
    $klic = $rok === 0 ? 'bez' : ($rok < 1970 ? 'pred1970' : (string)(intdiv($rok, 10) * 10));
    $skupiny[$klic][] = $p + ['rok' => $rok];
}
uksort($skupiny, static function ($a, $b) {
    $o = static fn($k) => $k === 'pred1970' ? 0 : ($k === 'bez' ? 9999 : (int)$k);
    return $o($a) <=> $o($b);
});
$nadpisSkupiny = static function (string $k) use ($t, $l): string {
    if ($k === 'pred1970') return $t('plany_pred1970', 'Před rokem 1970');
    if ($k === 'bez') return $t('plany_bez_data', 'Bez data');
    return $l === 'en' ? $k . 's' : sprintf($t('plany_desetileti', '%s–%s'), $k, (string)((int)$k + 9));
};

$__host = $_SERVER['HTTP_HOST'] ?? 'tomaskrupicka.cz';
$__page = 'plany';
$selfUrl = 'https://' . $__host . ll_url($__page, null, $l);
$title = $t('plany_titulek', 'Plány sítě MHD Liberec | Liberecké linky');
$__roky = [];   // první karta daného roku dostane kotvu #r<rok> (odkazy z historických map)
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
  <meta name="description" content="<?= $esc($t('plany_popis')) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="<?= $esc($faviconHref) ?>" type="image/png">
  <link rel="canonical" href="<?= $esc($selfUrl) ?>">
  <link rel="alternate" hreflang="cs" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'cz')) ?>">
  <link rel="alternate" hreflang="en" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'en')) ?>">
  <link rel="alternate" hreflang="x-default" href="<?= $esc('https://' . $__host . ll_url($__page, null, 'cz')) ?>">
  <?php require __DIR__ . '/scripts/presmerovani.php'; ?>
  <link rel="stylesheet" href="<?= $esc($asset('css/css.css')) . av('css/css.css') ?>" type="text/css">
  <link rel="stylesheet" href="<?= $esc($asset('mapa-assets/navigace.css')) . av('mapa-assets/navigace.css') ?>" type="text/css">
  <link rel="stylesheet" href="<?= $esc($asset('mapa-assets/plany.css')) . av('mapa-assets/plany.css') ?>" type="text/css">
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
        <a class="current" href="<?= $esc($href('plany')) ?>"><?= $esc($t('plany_nav', 'Plány sítě')) ?></a>
        <a href="<?= $esc($href('kody')) ?>"><?= $esc($t('kody_nav', 'Kódy Apex')) ?></a>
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

<main class="nav-main plany-main">
  <h2><?= $esc($t('plany_nadpis', 'Plány sítě a dobové přehledy')) ?></h2>
  <p><?= $esc($t('plany_intro')) ?></p>
  <div class="plany-skok" role="navigation" aria-label="<?= $esc($t('plany_skok', 'Období')) ?>">
    <?php foreach (array_keys($skupiny) as $k): ?>
    <a href="#d<?= $esc($k) ?>"><?= $esc($nadpisSkupiny((string)$k)) ?></a>
    <?php endforeach; ?>
  </div>
  <?php foreach ($skupiny as $k => $polozky): ?>
  <h3 id="d<?= $esc($k) ?>"><?= $esc($nadpisSkupiny((string)$k)) ?></h3>
  <ul class="plany-grid">
    <?php foreach ($polozky as $p):
      $nazev = $l === 'en' && !empty($p['nazev_en']) ? $p['nazev_en'] : $p['nazev'];
      $ext = strtoupper(pathinfo($p['soubor'], PATHINFO_EXTENSION));
      $ext = $ext === 'JPEG' ? 'JPG' : ($ext === 'HTM' ? 'HTML' : $ext);
      $kotva = ($p['rok'] && !isset($__roky[$p['rok']])) ? ' id="r' . $p['rok'] . '"' : '';
      if ($p['rok']) $__roky[$p['rok']] = true;
    ?>
    <li<?= $kotva ?>>
      <a href="<?= $esc($jr($p['soubor'])) ?>" target="_blank" rel="noopener">
        <span class="plany-nahled">
          <?php if (!empty($p['nahled'])): ?>
          <img src="<?= $esc($jr($p['nahled'])) ?>" alt="" loading="lazy">
          <?php else: ?>
          <span class="plany-bez"><?= $esc($ext) ?></span>
          <?php endif; ?>
        </span>
        <span class="plany-nazev"><?= $esc($nazev) ?></span>
        <span class="plany-meta"><?= $esc(trim($datumText((string)($p['datum'] ?? '')) . ' · ' . $ext, ' ·')) ?></span>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
</main>

<?php require __DIR__ . '/scripts/paticka.php'; ?>
</body>
</html>
