<?php
// Užsakymo santraukos / informacijos skydelis. Kintamieji: $o (objektas()), $nuo, $iki, $kaina, $budas, $antraste, $papildomai (kv eilutės [k=>v])
$dn = dienu_sk($nuo, $iki);
?>
<div class="panel" style="margin-bottom:24px">
  <h3><?= h($antraste ?? 'Užsakymo santrauka') ?></h3>
  <div class="row" style="margin-bottom:16px">
    <div class="thumb-s<?= $o['nuotrauka'] ? ' has-ph' : '' ?>" style="width:60px;height:60px;position:relative;overflow:hidden"><?php if ($o['nuotrauka']): ?><img class="ph" src="<?= h($o['nuotrauka']) ?>" alt=""><?php endif; ?></div>
    <div><a href="<?= h($o['url']) ?>"><b><?= h($o['pavadinimas']) ?></b></a><div class="muted" style="font-size:13px"><?= h($o['savininkas']) ?></div></div>
  </div>
  <div class="kv"><span>Dienos</span><span><?= h(datos_tekstas($nuo, $iki)) ?></span></div>
  <div class="kv"><span>Kaina už dieną</span><span><?php if (!empty($kainaKataloge) && (float)$kainaKataloge > (float)$kaina): ?><s class="muted"><?= eur($kainaKataloge) ?></s> <?php endif; ?><?= eur($kaina) ?></span></div>
  <?php if (!empty($kainaKataloge) && (float)$kainaKataloge > (float)$kaina): ?><div class="muted" style="font-size:13px;margin:-4px 0 8px">Alternatyva brangesnė, bet mokate savo rezervacijos kainą.</div><?php endif; $kainaKataloge = null; ?>
  <?php if (!empty($budas)): ?><div class="kv"><span>Atsiėmimas</span><span><?= h(budo_pav((int)$budas)) ?></span></div><?php endif; ?>
  <?php foreach ($papildomai ?? [] as $kvRaktas => $kvReiksme): ?><div class="kv"><span><?= h($kvRaktas) ?></span><span><?= h($kvReiksme) ?></span></div><?php endforeach; ?>
  <div class="kv"><span>Iš viso</span><span><b><?= eur($dn * $kaina) ?></b></span></div>
</div>
