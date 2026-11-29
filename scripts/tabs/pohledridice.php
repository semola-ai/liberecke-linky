<?php
// INIT
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/../variableCheck.php"; // kvůli $lang
require_once __DIR__ . "/../fce.php";

if (!isset($_GET['linka']) || trim((string)$_GET['linka']) === '') {
    echo $lang['pohledridice_intro'];
    return;
}

// 1) Vstup: linka = písmena/číslice (+ znak ♿), max 6 znaků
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
    echo "<p>" . ($lang['videocakana']) . "</p>";
    return;
}
$row = ['pohledridice' => obsah_text($row, 'pohledridice', $l)];

// 4) Výstup
$pohledHtml = $row['pohledridice'] ?? '';

if ($pohledHtml === '' || trim(strip_tags($pohledHtml)) === '') {
    echo "<p>" . ($lang['videocakana']) . "</p>";
} else {
    // Obsah je HTML (typicky <iframe> YouTube + text) → ponecháme bez escapingu.
    echo "<div style='text-align:left'>{$pohledHtml}</div>";
}
