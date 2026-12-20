<?php
// Bendros filtrų skydelio dalys (kaina, įvertinimas, atsiėmimo būdas).
// Kintamieji: $f (filtrai), $maxKaina
?>
<div style="margin-bottom:22px"><b style="font-size:13px;font-weight:500">Kaina už dieną, €</b>
  <div class="row" style="margin-top:10px;gap:8px">
    <input class="input" type="number" name="nuo" min="0" step="1" style="height:36px;flex:1;min-width:0" value="<?= $f['nuo'] !== null ? h((string)$f['nuo']) : '' ?>" placeholder="0" aria-label="Mažiausia kaina, €">
    <span class="muted">–</span>
    <input class="input" type="number" name="iki" min="0" step="1" style="height:36px;flex:1;min-width:0" value="<?= $f['iki'] !== null ? h((string)$f['iki']) : '' ?>" placeholder="<?= (int)$maxKaina ?>" aria-label="Didžiausia kaina, €">
  </div>
</div>
<fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Įvertinimas</legend>
  <?php foreach (['4.5' => '4,5 ir daugiau', '4.0' => '4,0 ir daugiau', '' => 'Bet koks'] as $v => $t): ?>
    <label class="check"><input type="radio" name="min" value="<?= $v ?>"<?= ($f['min'] === null ? $v === '' : number_format($f['min'], 1, '.', '') === (string)$v) ? ' checked' : '' ?>><span class="box" style="border-radius:50%"></span><?= $t ?></label>
  <?php endforeach; ?>
</fieldset>
<fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Atsiėmimo būdas</legend>
  <?= filtro_langelis('budas', BUDAS_SPINTELE, 'Spintelė 24/7', $f['budas']) ?>
  <?= filtro_langelis('budas', BUDAS_GYVAI, 'Gyvai', $f['budas']) ?>
</fieldset>
<button class="btn block sm js-slepti" type="submit" style="margin-bottom:10px">Rodyti rezultatus</button>
