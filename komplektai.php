<?php
require __DIR__ . '/inc/pradzia.php';
require __DIR__ . '/inc/korteles.php';

$f = filtrai_is_uzklausos();
$rez = komplektu_paieska($f);
$paskirtys = db()->query('SELECT paskirties_ID, pavadinimas FROM Paskirtys ORDER BY paskirties_ID')->fetchAll();
$kategorijos = db()->query('SELECT kat_ID, pavadinimas FROM Kategorijos ORDER BY kat_ID')->fetchAll();
$maxKaina = ceil((float)db()->query('SELECT MAX(dienos_kaina) FROM Komplektai WHERE matomas = 1')->fetchColumn());
$n = count($rez);
// Puslapiais, kad ilgas sąrašas neištemptų puslapio
$perPsl = 6;
$psl = psl_nr('psl', max(1, (int)ceil($n / $perPsl)));
$rodomi = array_slice($rez, ($psl - 1) * $perPsl, $perPsl);

$pavadinimas = 'Komplektai';
$aktyvus = 'komplektai';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="index.php">Pagrindinis</a> / <b>Komplektai</b></div>
  <div class="pagehead"><h1 class="h1">Komplektai</h1><p>Paruošti įrangos rinkiniai vienai fotosesijai ar renginiui. Visa įranga iš vieno savininko, todėl atsiimate vienoje vietoje.</p></div>
  <form method="get" id="filtrai">
    <input type="hidden" name="rik" value="<?= h($f['rik']) ?>">
    <div style="display:grid;grid-template-columns:260px 1fr;gap:32px;align-items:start" class="katgrid">
      <div class="side" id="filters"><h4>Filtrai</h4>
        <fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Paskirtis</legend>
          <?php foreach ($paskirtys as $p) echo filtro_langelis('pask', (int)$p['paskirties_ID'], $p['pavadinimas'], $f['pask']); ?>
        </fieldset>
        <fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Sudėtyje yra</legend>
          <?php foreach ($kategorijos as $k) echo filtro_langelis('kat', (int)$k['kat_ID'], $k['pavadinimas'], $f['kat']); ?>
        </fieldset>
        <?php require __DIR__ . '/inc/filtrai.php'; ?>
      </div>
      <div>
        <div class="searchrow"><input class="input" type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Ieškoti komplektų" aria-label="Paieška tarp komplektų"><button type="button" class="btn ghost filtbtn" id="filtbtn" aria-expanded="false" aria-controls="filters">Filtrai</button></div>
        <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px">
          <span class="muted" role="status" id="rezultatai">Rasta <?= $n ?> <?= daugiskaita($n, ['komplektas', 'komplektai', 'komplektų']) ?></span>
          <div class="row" style="gap:8px;flex-wrap:wrap"><?= rikiavimo_skirtukai($f['rik']) ?></div>
        </div>
        <?php if ($n): ?>
          <div data-grid="1" style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px">
            <?php foreach ($rodomi as $k) echo kortele_html('komplektas.php?id=' . $k['komplekto_ID'], $k['nuotrauka'], $k['pavadinimas'], 'Komplektas', $k['dienos_kaina'], $k['ivertinimas'], (int)$k['uzimta'], $k['sudetis']); ?>
          </div>
          <?= puslapiavimas($n, $perPsl, 'psl', 'rezultatai') ?>
        <?php else: ?>
          <div class="panel" style="text-align:center;padding:40px 24px"><h2 class="h3">Nieko nerasta</h2><p class="muted" style="margin-bottom:18px">Pabandykite pakeisti paieškos žodį arba išvalyti filtrus.</p><a class="btn ghost" href="komplektai.php">Išvalyti filtrus</a></div>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
