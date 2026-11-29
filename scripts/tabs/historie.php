<?php
// INIT
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/../variableCheck.php"; // kvůli $lang
require_once __DIR__ . "/../fce.php";

if (!isset($_GET['linka']) || trim((string)$_GET['linka']) === '') {
    echo $lang['historie_intro'];
    return;
}

// 1) Vstup: písmeno A–Z (1 znak) nebo čísla (1–4 číslice)
$linkaRaw = $_GET['linka'] ?? '';
$linkaRaw = trim((string)$linkaRaw);

if (!preg_match('/^[\p{L}\p{N}\x{267F}]{1,6}$/u', $linkaRaw)) {
    echo "<p>" . ($lang['zalozkanedostupna']) . "</p>";
    return;
}
$linka = ctype_alpha($linkaRaw) ? strtoupper($linkaRaw) : $linkaRaw;

// 2) Obsah ze souboru obsah/linky/<linka>.md (dřív tabulka texty v MySQL)
$row = obsah_linka($linka);
if ($row === null) {
    echo "<p>" . ($lang['zalozkanedostupna']) . "</p>";
    return;
}
$row = ['historie' => obsah_text($row, 'historie', $l)];

// 4) Výstup
$historieHtml = $row['historie'] ?? '';

if ($historieHtml === '' || trim(strip_tags($historieHtml)) === '') {
    echo "<p>" . ($lang['historiecekana']) . "</p>";
} else {
    // obsah je HTML – necháváme bez escapingu (předpokládáme důvěryhodný obsah)
    echo "<div style='text-align:left'>{$historieHtml}</div>";
}
