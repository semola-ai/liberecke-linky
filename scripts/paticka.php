<?php
// Patička všech stránek: vlevo spolupracovníci a odkazy, vpravo „Web vytvořila a spravuje Semola AI“
// (stejné rozložení jako na webu Tridente). Texty: $lang['paticka'], $lang['paticka_semola'].
$__semolaUrl = ($l ?? 'cz') === 'en' ? 'https://semola.ai/en/' : 'https://semola.ai/cs/';
?>
<div class="roztahovak-modry paticka-wrap">
  <div class="paticka container">
    <p class="paticka-text"><?= $lang['paticka'] ?></p>
    <p class="paticka-autor"><?= htmlspecialchars($lang['paticka_semola'] ?? 'Web vytvořila a spravuje', ENT_QUOTES, 'UTF-8') ?>
      <a class="semola" href="<?= $__semolaUrl ?>" target="_blank" rel="noopener" aria-label="Semola AI"><svg viewBox="0 0 32 32" width="22" height="22" aria-hidden="true"><g fill="currentColor"><ellipse cx="5.60" cy="5.60" rx="4.21" ry="2.60" transform="rotate(-89 5.60 5.60)"/><ellipse cx="16.00" cy="5.60" rx="4.21" ry="2.60" transform="rotate(-55 16.00 5.60)"/><ellipse cx="26.40" cy="5.60" rx="4.21" ry="2.60" transform="rotate(-34 26.40 5.60)"/><ellipse cx="5.60" cy="16.00" rx="4.21" ry="2.60" transform="rotate(-21 5.60 16.00)"/><ellipse cx="16.00" cy="16.00" rx="4.21" ry="2.60" transform="rotate(-13 16.00 16.00)"/><ellipse cx="26.40" cy="16.00" rx="4.21" ry="2.60" transform="rotate(-8 26.40 16.00)"/><ellipse cx="5.60" cy="26.40" rx="4.21" ry="2.60" transform="rotate(-5 5.60 26.40)"/><ellipse cx="16.00" cy="26.40" rx="4.21" ry="2.60" transform="rotate(-3 16.00 26.40)"/></g><ellipse cx="26.40" cy="26.40" rx="4.21" ry="2.60" fill="#d4a72c"/></svg><span>Semola <span class="ai">AI</span></span></a>
    </p>
  </div>
</div>
