<?php
require __DIR__ . '/inc/pradzia.php';
require __DIR__ . '/inc/korteles.php';

$f = filtrai_is_uzklausos();
$rez = irangos_paieska($f);
$kategorijos = db()->query('SELECT kat_ID, pavadinimas FROM Kategorijos ORDER BY kat_ID')->fetchAll();
$gamintojai = db()->query('SELECT g.gam_ID, g.pavadinimas FROM Gamintojai g WHERE EXISTS (SELECT 1 FROM Iranga i WHERE i.gam_ID = g.gam_ID AND i.matoma = 1) ORDER BY g.pavadinimas')->fetchAll();
$maxKaina = ceil((float)db()->query('SELECT MAX(dienos_kaina) FROM Iranga WHERE matoma = 1')->fetchColumn());
$n = count($rez);
// Puslapiais, kad ilgas sąrašas neištemptų puslapio
$perPsl = 12;
$psl = psl_nr('psl', max(1, (int)ceil($n / $perPsl)));
$rodomi = array_slice($rez, ($psl - 1) * $perPsl, $perPsl);

$pavadinimas = 'Įrangos katalogas';
$aktyvus = 'katalogas';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="index.php">Pagrindinis</a> / <b>Katalogas</b></div>
  <div class="pagehead"><h1 class="h1">Įrangos katalogas</h1></div>
  <form method="get" id="filtrai">
    <input type="hidden" name="rik" value="<?= h($f['rik']) ?>">
    <div style="display:grid;grid-template-columns:260px 1fr;gap:32px;align-items:start" class="katgrid">
      <div class="side" id="filters"><h4>Filtrai</h4>
        <fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Kategorija</legend>
          <?php foreach ($kategorijos as $k) echo filtro_langelis('kat', (int)$k['kat_ID'], $k['pavadinimas'], $f['kat']); ?>
        </fieldset>
        <fieldset style="margin-bottom:22px;border:0"><legend style="font-size:13px;font-weight:500">Gamintojas</legend>
          <?php foreach ($gamintojai as $g) echo filtro_langelis('gam', (int)$g['gam_ID'], $g['pavadinimas'], $f['gam']); ?>
        </fieldset>
        <?php require __DIR__ . '/inc/filtrai.php'; ?>
      </div>
      <div>
        <div class="searchrow"><input class="input" type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Ieškoti įrangos" aria-label="Paieška kataloge"><button type="button" class="btn ghost filtbtn" id="filtbtn" aria-expanded="false" aria-controls="filters">Filtrai</button></div>
        <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px">
          <span class="muted" role="status" id="rezultatai">Rasta <?= $n ?> <?= daugiskaita($n, ['skelbimas', 'skelbimai', 'skelbimų']) ?></span>
          <div class="row" style="gap:8px;flex-wrap:wrap"><?= rikiavimo_skirtukai($f['rik']) ?></div>
        </div>
        <?php if ($n): ?>
          <div data-grid="1" style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px">
            <?php foreach ($rodomi as $i) echo kortele_html('iranga.php?id=' . $i['iranga_ID'], $i['nuotrauka'], $i['pavadinimas'], $i['gamintojas'], $i['dienos_kaina'], $i['ivertinimas'], (int)$i['uzimta']); ?>
          </div>
          <?= puslapiavimas($n, $perPsl, 'psl', 'rezultatai') ?>
        <?php else: ?>
          <div class="panel" style="text-align:center;padding:40px 24px"><h2 class="h3">Nieko nerasta</h2><p class="muted" style="margin-bottom:18px">Pabandykite pakeisti paieškos žodį arba išvalyti filtrus.</p><a class="btn ghost" href="katalogas.php">Išvalyti filtrus</a></div>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
