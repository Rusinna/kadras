<?php
// Savininko gautos rezervacijos su būsenų filtrais
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];

$skirtukai = ['visos' => ['Visos', null], 'laukia' => ['Laukia paruošimo', B_LAUKIA], 'sprendimas' => ['Reikia sprendimo', B_SPRENDIMAS],
    'paruosta' => ['Paruošta', B_PARUOSTA], 'atsiimta' => ['Atsiimta', B_ATSIIMTA], 'grazinta' => ['Grąžinta', B_GRAZINTA], 'atsauktos' => ['Atšauktos', B_ATSAUKTA]];
$sk = array_key_exists($_GET['busena'] ?? '', $skirtukai) ? $_GET['busena'] : 'visos';
$b = $skirtukai[$sk][1];

// Neapmokėtų (laukiančių apmokėjimo) savininkas nemato – jos dar nepatvirtintos
$salyga = $b ? 'r.busenos_ID = ' . $b : 'r.busenos_ID <> ' . B_APMOKEJIMAS;
$eile = implode(',', [B_SPRENDIMAS, B_LAUKIA, B_ATSIIMTA, B_PARUOSTA]);
$rez = savininko_rezervacijos($mano, $salyga, "FIELD(r.busenos_ID, $eile) = 0, FIELD(r.busenos_ID, $eile), CASE WHEN r.busenos_ID IN ($eile) THEN r.data_nuo END, r.data_nuo DESC", 300);

$st = db()->prepare('SELECT r.busenos_ID, COUNT(*) FROM Rezervacijos r LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
  WHERE COALESCE(i.savininko_ID, k.savininko_ID) = ? AND r.busenos_ID <> ' . B_APMOKEJIMAS . ' GROUP BY r.busenos_ID');
$st->execute([$mano]);
$kiek = array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));

$pavadinimas = 'Gautos rezervacijos';
$aktyvus = 'rezervacijos';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead"><h1 class="h1">Gautos rezervacijos</h1><p>Visos jūsų įrangos rezervacijos, aktyvios ir buvusios.</p></div>
  <nav class="tabs" aria-label="Rezervacijų filtras" style="flex-wrap:wrap">
    <?php foreach ($skirtukai as $k => [$t, $kb]): $n = $kb ? ($kiek[$kb] ?? 0) : array_sum($kiek); ?>
      <a class="tab<?= $k === $sk ? ' on' : '' ?>" href="rezervacijos.php<?= $k === 'visos' ? '' : '?busena=' . $k ?>"<?= $k === $sk ? ' aria-current="page"' : '' ?>><?= $t ?> (<?= $n ?>)</a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$rez): ?>
    <div class="panel muted" style="margin-top:20px">Šioje skiltyje rezervacijų nėra.</div>
  <?php else: ?>
  <div class="table cardtable" style="margin-top:20px">
    <div class="tr th"><div class="c4">Nr.</div><div class="c1">Įranga / nuomininkas</div><div class="c2">Nuomos dienos</div><div class="c3">Atsiėmimas</div><div class="c3 cbus">Būsena</div><div class="c5">Veiksmas</div></div>
    <?php foreach ($rez as $x): $rb = (int)$x['busenos_ID']; [$zk, $zt] = busenos_zyme($rb, $x); $url = 'valdyti.php?id=' . $x['rezervacijos_ID'];
      if ($rb === B_SPRENDIMAS && $x['siulomos_irangos_ID']) $zt = 'Pasiūlyta alternatyva'; ?>
    <div class="tr has-thumb">
      <div class="c4 mono"<?= td('meta', 'Nr.') ?>>#<?= rez_kodas((int)$x['rezervacijos_ID']) ?></div>
      <div class="c1 row" style="gap:12px"<?= td('title') ?>><?= miniatiura($x['nuotrauka'], 44) ?><div><a href="<?= $url ?>"><b style="font-weight:500"><?= h($x['pavadinimas']) ?></b></a><div class="muted" style="font-size:12px"><?= h($x['vardas'] . ' ' . mb_substr($x['pavarde'], 0, 1) . '.') ?> · <?= h(tel_rodymas($x['telefonas'])) ?></div></div></div>
      <div class="c2 muted"<?= td('meta', 'Nuomos dienos') ?>><?= h(datos_trumpai($x['data_nuo'], $x['data_iki'])) ?></div>
      <div class="c3 muted"<?= td('meta', 'Atsiėmimas') ?>><?= h(budo_pav((int)$x['atsiemimo_budo_ID'])) ?></div>
      <div class="c3 cbus"<?= td('side') ?>><span class="pill <?= $zk ?>"><?= $zt ?></span></div>
      <div class="c5 act"<?= td('action') ?>><a href="<?= $url ?>"><?= match ($rb) {
          B_LAUKIA => 'Paruošti', B_SPRENDIMAS => $x['siulomos_irangos_ID'] ? 'Keisti alternatyvą' : 'Spręsti konfliktą', B_ATSIIMTA => $x['grazinimo_budo_ID'] ? 'Patvirtinti grąžinimą' : 'Priimti grąžinimą', default => 'Peržiūrėti' } ?></a></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
