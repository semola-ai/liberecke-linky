<?php
/**
 * Přesměrování starých adres s parametry na statické cesty (web běží bez PHP, statické
 * soubory parametry v URL nerozlišují):
 *   …/?linka=11&ja=en       → …/en/linka/11/
 *   …/mapa?ja=en&linka=11   → …/en/mapa/?linka=11   (linka/zastavka v mapě čte mapa.js)
 *   …/navigace/11?ja=en     → …/en/navigace/11/
 * Vkládá se do <head> všech stránek. Canonical na stránkách vede na novou adresu.
 */
$__ppBase = rtrim((string)($appBasePath ?? ''), '/');
?>
<script>
(function () {
  var base = <?= json_encode($__ppBase, JSON_UNESCAPED_SLASHES) ?>;
  var q = new URLSearchParams(location.search);
  var ja = q.get('ja'), linka = q.get('linka');
  var path = location.pathname;
  if (path.indexOf(base) !== 0) return;
  var rest = path.slice(base.length) || '/';              // např. /en/mapa/
  var isEn = rest === '/en' || rest.indexOf('/en/') === 0;
  var page = (isEn ? rest.slice(3) : rest) || '/';      // /, /mapa/, /navigace/11/
  var isIndex = page === '/' || page === '/index.php';
  if (!ja && !(isIndex && linka)) return;
  var en = ja ? ja === 'en' : isEn;
  q.delete('ja');
  if (isIndex && linka) {
    q.delete('linka');
    page = '/linka/' + encodeURIComponent(linka.replace('♿', 'bezbarierovy-').toLowerCase()) + '/';
  }
  if (page.slice(-1) !== '/' && !/\.\w+$/.test(page)) page += '/';
  var target = base + (en ? '/en' : '') + page + (q.toString() ? '?' + q.toString() : '') + location.hash;
  if (target !== path + location.search + location.hash) location.replace(target);
})();
</script>
