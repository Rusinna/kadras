<?php
// Savininko skydelis: ką reikia paruošti, konfliktai, artimiausi grąžinimai, atsiliepimai
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];
$pdo = db();

$savSalyga = 'COALESCE(i.savininko_ID, k.savininko_ID) = ?';
$st = $pdo->prepare("SELECT
    SUM(r.busenos_ID IN (" . B_LAUKIA . ',' . B_PARUOSTA . ',' . B_ATSIIMTA . ',' . B_SPRENDIMAS . ")) AS aktyvios,
    SUM(r.busenos_ID = " . B_LAUKIA . ") AS laukia,
    SUM(r.busenos_ID = " . B_SPRENDIMAS . " AND r.siulomos_irangos_ID IS NULL) AS konfliktai,
    SUM(CASE WHEN m.busenos_ID = 2 AND m.apmokejimo_data >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN m.suma ELSE 0 END) AS pajamos
  FROM Rezervacijos r
  LEFT JOIN Mokejimai m ON m.rezervacijos_ID = r.rezervacijos_ID
  LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID
  LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
  WHERE $savSalyga");
$st->execute([$mano]);
$s = $st->fetch();

// Užimtumas: rezervuotos dienos per artimiausias 30 dienų / (įrangos vienetai × 30)
$st = $pdo->prepare("SELECT COUNT(*) AS vnt,
    (SELECT COUNT(*) FROM Uzimtos_dienos u JOIN Iranga x ON x.iranga_ID = u.iranga_ID
      WHERE x.savininko_ID = ? AND u.rezervacijos_ID IS NOT NULL AND u.diena BETWEEN CURDATE() AND CURDATE() + INTERVAL 29 DAY) AS dienos
  FROM Iranga WHERE savininko_ID = ? AND matoma = 1");
$st->execute([$mano, $mano]);
$u = $st->fetch();
$uzimtumas = $u['vnt'] ? (int)round(100 * $u['dienos'] / ($u['vnt'] * 30)) : 0;

$paruosti = savininko_rezervacijos($mano, 'r.busenos_ID = ' . B_LAUKIA, 'r.data_nuo, r.rezervacijos_ID', 10);
$grazinimai = savininko_rezervacijos($mano, 'r.busenos_ID = ' . B_ATSIIMTA, 'r.data_iki, r.rezervacijos_ID', 5);
$st = $pdo->prepare("SELECT a.ivertinimas, a.komentaras, v.vardas, v.pavarde, COALESCE(i.pavadinimas, k.pavadinimas) AS pavadinimas
  FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID JOIN Vartotojai v ON v.vartotojo_ID = r.nuomininko_ID
  LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
  WHERE $savSalyga ORDER BY a.atsiliepimo_data DESC LIMIT 3");
$st->execute([$mano]);
$atsiliepimai = $st->fetchAll();

$kf = (int)$s['konfliktai'];
$pavadinimas = 'Savininko skydelis';
$aktyvus = 'skydelis';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><div><h1 class="h1">Savininko skydelis</h1><p>Sveiki, <?= h(sauksmininkas($v['vardas'])) ?>. Čia matote, ką reikia paruošti ir kaip sekasi jūsų įrangai.</p></div></div>
  <div class="grid4" style="margin-bottom:36px">
    <div class="stat"><div class="muted" style="font-size:13px">Aktyvios rezervacijos</div><div class="n"><?= (int)$s['aktyvios'] ?></div></div>
    <div class="stat"><div class="muted" style="font-size:13px">Laukia paruošimo</div><div class="n"><?= (int)$s['laukia'] ?></div></div>
    <div class="stat"><div class="muted" style="font-size:13px">Šio mėnesio pajamos</div><div class="n"><?= eur((float)$s['pajamos']) ?></div></div>
    <div class="stat"><div class="muted" style="font-size:13px">Įrangos užimtumas (30 d.)</div><div class="n"><?= $uzimtumas ?> %</div></div>
  </div>

  <?php if ($kf): ?>
  <div class="note warn" style="margin-bottom:28px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><b><?= $kf ?> <?= $kf % 10 === 1 && $kf % 100 !== 11 ? 'rezervacija reikalauja' : 'rezervacijos reikalauja' ?> sprendimo.</b> Įranga negali būti išduota, todėl reikia pasiūlyti alternatyvą arba atšaukti rezervaciją.</span><a class="btn sm" href="konfliktas.php">Spręsti konfliktą</a></div>
  <?php endif; ?>

  <?php $st = $pdo->prepare('SELECT COUNT(*) FROM Iranga WHERE savininko_ID = ? AND pazeista = 1 AND pasalinta = 0'); $st->execute([$mano]); if ($pz = (int)$st->fetchColumn()): ?>
  <div class="note warn" style="margin-bottom:28px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><b>Pažeistos įrangos: <?= $pz ?>.</b> Ji paslėpta kataloge. Sutvarkę pažymėkite „Sutvarkyta“, arba pašalinkite.</span><a class="btn sm" href="mano_iranga.php?rodyti=pazeista">Pažeista įranga</a></div>
  <?php endif; ?>

  <div class="row" style="justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:8px"><h2 class="h2" style="margin-bottom:0">Reikia paruošti iki nuomos pradžios</h2><a class="amber" href="rezervacijos.php">Visos rezervacijos</a></div>
  <?php if (!$paruosti): ?>
    <div class="panel muted">Šiuo metu paruošti nieko nereikia.</div>
  <?php else: ?>
  <div class="table cardtable">
    <div class="tr th"><div class="c1">Įranga</div><div class="c2">Nuomininkas</div><div class="c3">Atsiėmimas</div><div class="c4">Terminas</div><div class="c5"></div></div>
    <?php foreach ($paruosti as $x): $url = 'valdyti.php?id=' . $x['rezervacijos_ID']; $liko = liko_iki_pradzios($x['data_nuo']); ?>
    <div class="tr has-thumb">
      <div class="row c1"<?= td('title') ?>><?= miniatiura($x['nuotrauka'], 44) ?><a href="<?= $url ?>"><b style="font-weight:500"><?= h($x['pavadinimas']) ?></b></a></div>
      <div class="c2"<?= td('meta', 'Nuomininkas') ?>><div style="color:var(--text)"><?= h($x['vardas'] . ' ' . mb_substr($x['pavarde'], 0, 1) . '.') ?></div><div class="muted" style="font-size:12px"><?= h(tel_rodymas($x['telefonas'])) ?></div></div>
      <div class="c3 muted"<?= td('meta', 'Atsiėmimas') ?>><?= h(budo_pav((int)$x['atsiemimo_budo_ID'])) ?></div>
      <div class="c4"<?= td('side') ?>><span class="pill <?= $liko ? 'wait' : 'cancel' ?>"><?= $liko ? 'Liko ' . h($liko) : 'Terminas praėjo' ?></span></div>
      <div class="c5"<?= td('action') ?>><a class="btn ghost sm" href="<?= $url ?>">Paruošti</a></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="grid2" style="margin-top:36px">
    <div class="panel"><h3>Artimiausi grąžinimai</h3>
      <?php if (!$grazinimai): ?><p class="muted">Šiuo metu išnuomotos įrangos nėra.</p><?php endif; ?>
      <?php foreach ($grazinimai as $x): ?><div class="kv"><span><a href="valdyti.php?id=<?= $x['rezervacijos_ID'] ?>"><?= h($x['pavadinimas']) ?></a> · <?= h($x['vardas'] . ' ' . mb_substr($x['pavarde'], 0, 1) . '.') ?></span><span><?= h($x['data_iki']) ?></span></div><?php endforeach; ?>
    </div>
    <div class="panel"><h3>Naujausi atsiliepimai</h3>
      <?php if (!$atsiliepimai): ?><p class="muted">Atsiliepimų dar nėra.</p><?php endif; ?>
      <?php foreach ($atsiliepimai as $a): ?>
        <div class="star" style="font-size:15px" aria-label="Įvertinimas <?= (int)$a['ivertinimas'] ?> iš 5"><?= zvaigzdes($a['ivertinimas']) ?></div>
        <p class="muted" style="margin:4px 0 14px">„<?= h(mb_strimwidth($a['komentaras'], 0, 140, '…')) ?>“ <span style="color:var(--text)"><?= h($a['vardas'] . ' ' . mb_substr($a['pavarde'], 0, 1) . '.') ?></span> · <?= h($a['pavadinimas']) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/poraste.php';
