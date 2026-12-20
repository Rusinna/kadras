<?php
// Savininko įrangos sąrašas: skelbiama / paslėpta / pažeista, paieška
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];

$skirtukai = ['visa' => 'Visa įranga', 'skelbiama' => 'Skelbiama', 'paslepta' => 'Paslėpta', 'pazeista' => 'Pažeista'];
$sk = array_key_exists($_GET['rodyti'] ?? '', $skirtukai) ? $_GET['rodyti'] : 'visa';
$q = trim((string)($_GET['q'] ?? ''));
$kat = (int)($_GET['kat'] ?? 0);

$st = db()->prepare("SELECT i.iranga_ID, i.kat_ID, i.pavadinimas, i.dienos_kaina, i.matoma, i.pazeista, g.pavadinimas AS gamintojas, k.pavadinimas AS kategorija,
      (SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = i.iranga_ID ORDER BY n.eiles_nr LIMIT 1) AS nuotrauka,
      (SELECT COUNT(*) FROM Rezervacijos r WHERE r.iranga_ID = i.iranga_ID AND r.busenos_ID = " . B_SPRENDIMAS . ") AS konfliktai
    FROM Iranga i JOIN Gamintojai g ON g.gam_ID = i.gam_ID JOIN Kategorijos k ON k.kat_ID = i.kat_ID
    WHERE i.savininko_ID = ? AND i.pasalinta = 0 ORDER BY i.pazeista DESC, i.kat_ID, i.iranga_ID");
$st->execute([$mano]);
$visa = $st->fetchAll();
$tinka = fn($x, $s) => match ($s) { 'skelbiama' => (bool)$x['matoma'], 'paslepta' => !$x['matoma'] && !$x['pazeista'], 'pazeista' => (bool)$x['pazeista'], default => true };
$kiek = array_map(fn($s) => count(array_filter($visa, fn($x) => $tinka($x, $s))), array_combine(array_keys($skirtukai), array_keys($skirtukai)));
$katSarasas = array_column($visa, 'kategorija', 'kat_ID');   // tik tos kategorijos, kuriose savininkas turi įrangos
ksort($katSarasas);
if (!isset($katSarasas[$kat])) $kat = 0;
$rodoma = array_filter($visa, fn($x) => $tinka($x, $sk) && (!$kat || (int)$x['kat_ID'] === $kat)
    && ($q === '' || mb_stripos($x['pavadinimas'] . ' ' . $x['gamintojas'] . ' ' . $x['kategorija'], $q) !== false));
$filtras = fn(array $keisti) => '?' . h(http_build_query(array_filter(array_merge(['rodyti' => $sk, 'kat' => $kat ?: null, 'q' => $q !== '' ? $q : null], $keisti), fn($x) => $x !== null)));

$pavadinimas = 'Mano įranga';
$aktyvus = 'mano_iranga';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><div><h1 class="h1">Mano įranga</h1><p>Visa jūsų įkelta įranga. Atidarykite kortelę, kad pakeistumėte aprašymą, kainą ar paslėptumėte skelbimą.</p></div><a class="btn" href="irangos_forma.php">Pridėti įrangą</a></div>
  <?php if ($kiek['pazeista'] && $sk !== 'pazeista'): ?>
    <div class="note warn" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><b>Pažeistos įrangos: <?= $kiek['pazeista'] ?>.</b> Ji paslėpta kataloge. Sutvarkę pažymėkite „Sutvarkyta“, o jei taisyti neverta – pašalinkite.</span><a class="btn sm" href="?rodyti=pazeista">Peržiūrėti</a></div>
  <?php endif; ?>
  <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <nav class="tabs" aria-label="Įrangos filtras" style="margin-bottom:0;flex-wrap:wrap"><?php foreach ($skirtukai as $k => $t): if ($k === 'pazeista' && !$kiek[$k]) continue; ?><a class="tab<?= $k === $sk ? ' on' : '' ?>" href="<?= $filtras(['rodyti' => $k]) ?>"<?= $k === $sk ? ' aria-current="page"' : '' ?>><?= $t ?> (<?= $kiek[$k] ?>)</a><?php endforeach; ?></nav>
    <form method="get" role="search" class="row" style="gap:8px;flex-wrap:wrap"><input type="hidden" name="rodyti" value="<?= $sk ?>">
      <select class="input" name="kat" aria-label="Kategorija" style="width:auto;min-width:180px" data-auto-submit><option value="">Visos kategorijos</option><?php foreach ($katSarasas as $kid => $kpav): ?><option value="<?= (int)$kid ?>"<?= (int)$kid === $kat ? ' selected' : '' ?>><?= h($kpav) ?></option><?php endforeach; ?></select>
      <input class="input" type="search" name="q" value="<?= h($q) ?>" placeholder="Ieškoti savo įrangoje" aria-label="Ieškoti savo įrangoje" style="width:240px">
      <?php if ($kat || $q !== ''): ?><a class="btn ghost sm" href="<?= $filtras(['kat' => null, 'q' => null]) ?>">Išvalyti</a><?php endif; ?>
    </form>
  </div>
  <?php if (!$rodoma): ?>
    <div class="panel" style="text-align:center;padding:40px 24px"><h2 class="h3"><?= $visa ? 'Nieko nerasta' : 'Įrangos dar neįkėlėte' ?></h2><p class="muted" style="margin-bottom:18px"><?= $visa ? 'Pakeiskite paieškos žodį arba filtrą.' : 'Pridėkite pirmą įrangą, kad nuomininkai galėtų ją rezervuoti.' ?></p><?php if (!$visa): ?><a class="btn" href="irangos_forma.php">Pridėti įrangą</a><?php endif; ?></div>
  <?php else: ?>
  <div class="grid3">
    <?php foreach ($rodoma as $x): $iid = (int)$x['iranga_ID']; ?>
    <div class="card">
      <div class="thumb<?= $x['nuotrauka'] ? ' has-ph' : '' ?>"<?= $x['pazeista'] ? ' style="opacity:.55"' : '' ?>><?php if ($x['nuotrauka']): ?><img class="ph" src="<?= h($x['nuotrauka']) ?>" alt=""><?php endif; ?></div>
      <div class="cbody">
        <div class="row" style="justify-content:space-between;gap:8px"><div class="cbrand"><?= h($x['gamintojas']) ?> · <?= h($x['kategorija']) ?></div>
          <?php if ($x['pazeista']): ?><span class="pill decide">Pažeista</span><?php else: ?><span class="pill <?= $x['matoma'] ? 'ready' : 'done' ?>"><?= $x['matoma'] ? 'Skelbiama' : 'Paslėpta' ?></span><?php endif; ?></div>
        <div class="cname"><a href="<?= $x['matoma'] ? 'iranga.php' : 'irangos_forma.php' ?>?id=<?= $iid ?>"><?= h($x['pavadinimas']) ?></a></div>
        <?php if ($x['pazeista']): ?>
          <?php if ($x['konfliktai']): ?><div class="hint" style="margin-bottom:8px"><a class="amber" href="rezervacijos.php?busena=sprendimas">Rezervacijų, laukiančių sprendimo: <?= (int)$x['konfliktai'] ?></a></div><?php endif; ?>
          <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:auto">
            <form method="post" action="irangos_forma.php" class="inline"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $iid ?>"><input type="hidden" name="is_saraso" value="1"><button class="btn sm" name="veiksmas" value="sutvarkyta">Sutvarkyta – skelbti</button></form>
            <a class="btn ghost sm" href="irangos_forma.php?id=<?= $iid ?>&amp;salinti=1">Pašalinti</a>
            <a class="btn ghost sm" href="irangos_forma.php?id=<?= $iid ?>" aria-label="Redaguoti: <?= h($x['pavadinimas']) ?>">Redaguoti</a>
          </div>
        <?php else: ?>
        <div class="cfoot"><div class="price"><?= eur($x['dienos_kaina']) ?><small> / diena</small></div><a class="btn ghost sm" href="irangos_forma.php?id=<?= $iid ?>" aria-label="Redaguoti: <?= h($x['pavadinimas']) ?>">Redaguoti</a></div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
