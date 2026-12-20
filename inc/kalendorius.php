<?php
// Užimtumo kalendorius + rezervavimo skydelis. Kintamieji: $o (objektas()), $kaina, $tipas ('iranga'|'komplektas'), $skydelioVirsus (HTML)
$minD = rez_nuo($o)->format('Y-m-d');
$maxD = rez_iki($o)->format('Y-m-d');
$uzimta = uzimtos_dienos($o['irangos'], (new DateTimeImmutable('today'))->format('Y-m-d'), max_pabaiga()->format('Y-m-d'));
$pradNuo = data_ok((string)($_GET['nuo'] ?? '')) ? $_GET['nuo'] : '';
$pradIki = data_ok((string)($_GET['iki'] ?? '')) ? $_GET['iki'] : '';
$v = vartotojas();
$galiRezervuoti = !$v || (int)$v['roles_ID'] === ROLE_NUOMININKAS;
?>
<div class="sec" style="margin-top:36px">
  <h2 class="h2">Užimtumo kalendorius</h2>
  <div style="display:grid;grid-template-columns:520px 1fr;gap:48px" class="calwrap">
    <div class="cal" data-busy="<?= h(json_encode($uzimta)) ?>" data-min="<?= $minD ?>" data-max="<?= $maxD ?>" data-price="<?= h((string)$kaina) ?>" data-form="rezforma">
      <div class="calhead"><button type="button" data-prev aria-label="Ankstesnis mėnuo">‹</button><b class="display caltitle" style="font-size:18px" aria-live="polite"></b><button type="button" data-next aria-label="Kitas mėnuo">›</button></div>
      <div class="calgrid"></div>
      <div class="legend"><span><i style="background:var(--sage-dim)"></i>Laisva</span><span><i class="lg-busy"></i>Užimta</span><span><i class="lg-sel"></i>Jūsų pasirinkta</span><span><i class="lg-past"></i>Negalima rezervuoti</span></div>
      <div class="note warn calmsg" role="status" hidden></div>
      <noscript><div class="note warn calmsg">Kalendoriui reikia įjungti JavaScript.</div></noscript>
    </div>
    <form class="panel" id="rezforma" method="get" action="rezervuoti.php" style="align-self:start">
      <input type="hidden" name="<?= $tipas ?>" value="<?= (int)($o['iranga_ID'] ?? $o['komplekto_ID']) ?>">
      <input type="hidden" name="nuo" value="<?= h($pradNuo) ?>"><input type="hidden" name="iki" value="<?= h($pradIki) ?>">
      <?= $skydelioVirsus ?? '' ?>
      <div class="muted" style="font-size:13px">Jūsų pasirinkimas</div>
      <div class="display" data-sel-txt style="font-size:22px;margin:4px 0 16px">Pasirinkite dienas kalendoriuje</div>
      <div class="kv"><span>Kaina už dieną</span><span><?= eur($kaina) ?></span></div>
      <div class="kv"><span>Iš viso</span><span data-sel-sum>–</span></div>
      <?php if ($galiRezervuoti): ?>
        <button class="btn block" type="submit" data-sel-btn disabled style="margin-top:20px">Rezervuoti</button>
        <div class="hint" style="margin-top:10px;text-align:center"><?= $v ? '' : 'Rezervacijai reikia paskyros. ' ?>Rezervuoti galima likus ne mažiau kaip 24 val. iki nuomos pradžios, apmokėsite internetu.</div>
      <?php else: ?>
        <div class="note" style="margin-top:20px">Rezervuoti gali tik nuomininko paskyros.</div>
      <?php endif; ?>
    </form>
  </div>
</div>
<?php if ($galiRezervuoti): ?>
<div id="k-cta"><div><b data-sel-sum>–</b> <span data-sel-txt>Pasirinkite dienas</span></div><button class="btn" type="submit" form="rezforma" data-sel-btn disabled>Rezervuoti</button></div>
<?php endif; ?>
