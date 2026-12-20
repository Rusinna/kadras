<?php
// Savininko komplektų sąrašas
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];

$skirtukai = ['visi' => 'Visi komplektai', 'skelbiama' => 'Skelbiama', 'paslepta' => 'Paslėpta'];
$sk = array_key_exists($_GET['rodyti'] ?? '', $skirtukai) ? $_GET['rodyti'] : 'visi';
$q = trim((string)($_GET['q'] ?? ''));

$st = db()->prepare('SELECT k.komplekto_ID, k.pavadinimas, k.dienos_kaina, k.matomas, k.nuotrauka, p.pavadinimas AS paskirtis,
      (SELECT SUM(ki.kiekis) FROM Komplekto_iranga ki WHERE ki.komplekto_ID = k.komplekto_ID) AS vnt
    FROM Komplektai k JOIN Paskirtys p ON p.paskirties_ID = k.paskirties_ID WHERE k.savininko_ID = ? ORDER BY k.komplekto_ID');
$st->execute([$mano]);
$visi = $st->fetchAll();
$kiek = ['visi' => count($visi), 'skelbiama' => count(array_filter($visi, fn($x) => $x['matomas'])), 'paslepta' => count(array_filter($visi, fn($x) => !$x['matomas']))];
$rodoma = array_filter($visi, fn($x) => ($sk === 'visi' || ($sk === 'skelbiama') === (bool)$x['matomas'])
    && ($q === '' || mb_stripos($x['pavadinimas'] . ' ' . $x['paskirtis'], $q) !== false));

$pavadinimas = 'Mano komplektai';
$aktyvus = 'mano_komplektai';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><div><h1 class="h1">Mano komplektai</h1><p>Komplektai, sudaryti iš jūsų įrangos. Atidarykite kortelę, kad pakeistumėte sudėtį, kainą ar paslėptumėte komplektą.</p></div><a class="btn" href="komplekto_forma.php">Sukurti komplektą</a></div>
  <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <nav class="tabs" aria-label="Komplektų filtras" style="margin-bottom:0"><?php foreach ($skirtukai as $k => $t): ?><a class="tab<?= $k === $sk ? ' on' : '' ?>" href="?rodyti=<?= $k ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"<?= $k === $sk ? ' aria-current="page"' : '' ?>><?= $t ?> (<?= $kiek[$k] ?>)</a><?php endforeach; ?></nav>
    <form method="get" role="search" style="min-width:240px"><input type="hidden" name="rodyti" value="<?= $sk ?>"><input class="input" type="search" name="q" value="<?= h($q) ?>" placeholder="Ieškoti savo komplektuose" aria-label="Ieškoti savo komplektuose"></form>
  </div>
  <?php if (!$rodoma): ?>
    <div class="panel" style="text-align:center;padding:40px 24px"><h2 class="h3"><?= $visi ? 'Nieko nerasta' : 'Komplektų dar nesukūrėte' ?></h2><p class="muted" style="margin-bottom:18px"><?= $visi ? 'Pakeiskite paieškos žodį arba filtrą.' : 'Sudėkite kelis savo įrangos vienetus į komplektą – nuomininkai galės jį rezervuoti vienu užsakymu.' ?></p><?php if (!$visi): ?><a class="btn" href="komplekto_forma.php">Sukurti komplektą</a><?php endif; ?></div>
  <?php else: ?>
  <div class="grid3">
    <?php foreach ($rodoma as $x): ?>
    <div class="card">
      <div class="thumb<?= $x['nuotrauka'] ? ' has-ph' : '' ?>"><?php if ($x['nuotrauka']): ?><img class="ph" src="<?= h($x['nuotrauka']) ?>" alt=""><?php endif; ?></div>
      <div class="cbody">
        <div class="row" style="justify-content:space-between;gap:8px"><div class="cbrand"><?= h($x['paskirtis']) ?> · <?= (int)$x['vnt'] ?> įrangos vnt.</div><span class="pill <?= $x['matomas'] ? 'ready' : 'done' ?>"><?= $x['matomas'] ? 'Skelbiama' : 'Paslėpta' ?></span></div>
        <div class="cname"><a href="komplektas.php?id=<?= $x['komplekto_ID'] ?>"><?= h($x['pavadinimas']) ?></a></div>
        <div class="cfoot"><div class="price"><?= eur($x['dienos_kaina']) ?><small> / diena</small></div><a class="btn ghost sm" href="komplekto_forma.php?id=<?= $x['komplekto_ID'] ?>" aria-label="Redaguoti: <?= h($x['pavadinimas']) ?>">Redaguoti</a></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
