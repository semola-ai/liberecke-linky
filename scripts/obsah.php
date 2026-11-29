<?php
/**
 * Obsah linek ze souborů obsah/linky/<slug>.md (dřív MySQL tabulky texty a typy_linek).
 *
 * Formát souboru: hlavička mezi řádky „---“ (linka, typ, trasa), pak sekce „## <pole>“
 * s HTML obsahem záložek. Pole s příponou _en jsou anglické verze; prázdné = použije se česká.
 * Typy linek (kód, názvy, řazení) jsou v obsah/typy-linek.json.
 */

const OBSAH_POLE = ['zastavky', 'funkce', 'funkce_en', 'historie', 'historie_en', 'pohledridice',
    'pohledridice_en', 'mistopis', 'mistopis_en', 'fotogalerie', 'fotogalerie_en'];

/** Slug linky pro název souboru a URL: „11“ → „11“, „A“ → „a“, „♿BUS“ → „bezbarierovy-bus“. */
function obsah_slug(string $linka): string {
    return strtolower(str_replace('♿', 'bezbarierovy-', $linka));
}

/** Načte jeden soubor linky. Vrací pole se stejnými klíči jako dřív řádek z DB (+ 'kod'). */
function obsah_nacti_soubor(string $file): array {
    $raw = str_replace("\r\n", "\n", (string)file_get_contents($file));
    if (!preg_match('/\A---\n(.*?)\n---\n/s', $raw, $m)) {
        throw new RuntimeException("Chybí hlavička v $file");
    }
    $row = ['linka' => '', 'kod' => '', 'trasa' => ''];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^(\w+):\s?(.*)$/u', $line, $kv)) {
            $key = $kv[1] === 'typ' ? 'kod' : $kv[1];
            $row[$key] = $kv[2];
        }
    }
    foreach (OBSAH_POLE as $p) $row[$p] = '';
    $body = substr($raw, strlen($m[0]));
    $parts = preg_split('/^## (\w+)\n/m', $body, -1, PREG_SPLIT_DELIM_CAPTURE);
    for ($i = 1; $i + 1 < count($parts); $i += 2) {
        $key = $parts[$i];
        if (!in_array($key, OBSAH_POLE, true)) {
            throw new RuntimeException("Neznámá sekce „$key“ v $file");
        }
        $row[$key] = rtrim($parts[$i + 1], "\n");
    }
    return $row;
}

/** Všechny linky: linka => řádek. */
function obsah_linky(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    foreach (glob(__DIR__ . '/../obsah/linky/*.md') as $file) {
        $row = obsah_nacti_soubor($file);
        $cache[(string)$row['linka']] = $row;
    }
    return $cache;
}

function obsah_linka(string $linka): ?array {
    return obsah_linky()[$linka] ?? null;
}

/** Text pole v daném jazyce; u EN prázdný překlad → česká verze (dřív COALESCE(NULLIF(x_en,''), x)). */
function obsah_text(array $row, string $pole, string $l): string {
    if ($l === 'en' && trim((string)($row[$pole . '_en'] ?? '')) !== '') return (string)$row[$pole . '_en'];
    return (string)($row[$pole] ?? '');
}
