<?php
// Konfigurace statického webu (tools/build_static.py ji při sestavení zkopíruje do config.php,
// pokud config.php neexistuje). Žádná hesla: obsah je v obsah/, ne v databázi.

/** Veřejná cesta k aplikaci (bez koncového lomítka). */
$appBasePath = '/liberecke-linky';

// Výchozí jazyk: cz | en
$l = 'cz';

/** GA4 Measurement ID (prázdné = Google Analytics se nevloží). Stejné jako na původním hostingu. */
$googleAnalyticsMeasurementId = 'G-317900697';
