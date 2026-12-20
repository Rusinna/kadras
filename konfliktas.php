<?php
// Konflikto sprendimas: rezervacijoms, kurių įrangos negalima išduoti, pasiūlyti alternatyvą arba jas atšaukti
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $id = (int)($_POST['id'] ?? 0);
    $r = gauti_rezervacija($id);
    $pdo = db();
    try {
        if (!$r || (int)$r['savininko_ID'] !== $mano || (int)$r['busenos_ID'] !== B_SPRENDIMAS) throw new RuntimeException('Ši rezervacija jau išspręsta.');
        if (($_POST['veiksmas'] ?? '') === 'pasiulyti') {
            $alt = (int)($_POST['alternatyva'] ?? 0);
            if (!in_array($alt, array_map(fn($a) => (int)$a['iranga_ID'], alternatyvos($r)), true)) throw new RuntimeException('Pasirinkite laisvą alternatyvią įrangą.');
            if ($alt === (int)$r['siulomos_irangos_ID']) throw new RuntimeException('Ši alternatyva jau pasiūlyta #' . rez_kodas($id) . '.');
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE Rezervacijos SET siulomos_irangos_ID = ? WHERE rezervacijos_ID = ?')->execute([$alt, $id]);
            laiskas((int)$r['nuomininko_ID'], $id, 11);
            $pdo->commit();
            flash(($r['siulomos_irangos_ID'] ? 'Alternatyva pakeista #' : 'Alternatyva pasiūlyta #') . rez_kodas($id) . '. Nuomininkas gavo el. laišką ir galės sutikti arba atsisakyti.');
        } elseif (($_POST['veiksmas'] ?? '') === 'atsaukti') {
            atsaukti_rezervacija($id, $mano, 'Savininkas atšaukė: ' . mb_strtolower($r['atsaukimo_priezastis'] ?: 'įrangos išduoti negalima'));
            flash('Rezervacija #' . rez_kodas($id) . ' atšaukta. Nuomininkui grąžinti pinigai' . ($r['suma'] ? ' (' . eur($r['suma']) . ')' : '') . '.');
        }
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException) throw $e; // DB klaidų naudotojui nerodome
        flash($e->getMessage(), 'warn');
    }
    nukreipti('konfliktas.php');
}

$rez = savininko_rezervacijos($mano, 'r.busenos_ID = ' . B_SPRENDIMAS, 'r.siulomos_irangos_ID IS NOT NULL, r.data_nuo');
$pavadinimas = 'Rezervacijų konfliktas';
$aktyvus = 'rezervacijos';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="rezervacijos.php">Rezervacijos</a> / <b>Konflikto sprendimas</b></div>
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><div><h1 class="h1">Rezervacijų konfliktas</h1><p>Rezervacijos, kurių įrangos negalima išduoti (pvz., įranga pažymėta pažeista).</p></div><?php if ($rez): ?><span class="pill decide">Reikia sprendimo</span><?php endif; ?></div>
  <?php if (!$rez): ?>
    <div class="note ok" style="margin-bottom:20px">Neišspręstų konfliktų nėra.</div>
    <a class="btn ghost" href="rezervacijos.php">Visos rezervacijos</a>
  <?php else: ?>
  <div class="note warn" style="margin-bottom:24px">Kiekvienai rezervacijai pasiūlykite analogišką alternatyvą arba ją atšaukite. Atšaukus nuomininkui automatiškai grąžinami pinigai. Dienos nebus atblokuotos, kol neišspręsite rezervacijos.</div>
  <div class="table cardtable">
    <div class="tr th"><div class="c4">Nr.</div><div class="c1">Įranga / nuomininkas</div><div class="c2">Nuomos dienos</div><div class="c3">Alternatyva</div><div class="c5">Veiksmas</div></div>
    <?php foreach ($rez as $x): $rid = (int)$x['rezervacijos_ID']; $alts = alternatyvos($x); $siul = (int)$x['siulomos_irangos_ID']; ?>
    <div class="tr has-thumb">
      <div class="c4 mono"<?= td('meta', 'Nr.') ?>><a href="valdyti.php?id=<?= $rid ?>">#<?= rez_kodas($rid) ?></a></div>
      <div class="c1 row" style="gap:12px"<?= td('title') ?>><?= miniatiura($x['nuotrauka'], 44) ?><div><b style="font-weight:500"><?= h($x['pavadinimas']) ?></b><div class="muted" style="font-size:12px"><?= h($x['vardas'] . ' ' . mb_substr($x['pavarde'], 0, 1) . '.') ?> · <?= h(tel_rodymas($x['telefonas'])) ?></div></div></div>
      <div class="c2 muted"<?= td('meta', 'Nuomos dienos') ?>><?= h(datos_trumpai($x['data_nuo'], $x['data_iki'])) ?></div>
        <form method="post" id="kf<?= $rid ?>" class="c3"<?= td('meta', 'Alternatyva') ?>><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $rid ?>">
          <?php if ($alts): ?>
            <select class="input" name="alternatyva" aria-label="Alternatyvi įranga rezervacijai #<?= rez_kodas($rid) ?>"><?php foreach ($alts as $a): ?><option value="<?= $a['iranga_ID'] ?>"<?= (int)$a['iranga_ID'] === $siul ? ' selected' : '' ?>><?= h($a['pavadinimas']) ?> · <?= eur($a['dienos_kaina']) ?></option><?php endforeach; ?></select>
            <?php if ($siul): ?><div class="hint" style="margin-top:4px">Pasiūlyta: <?= h(objektas($siul, null)['pavadinimas']) ?> · laukiama atsakymo</div><?php endif; ?>
          <?php else: ?><span class="muted"><?= $x['komplekto_ID'] ? 'Komplektui alternatyvos pasiūlyti negalima' : 'Laisvos analogiškos įrangos nėra' ?></span><?php endif; ?>
        </form>
        <div class="c5 kfacts"<?= td('action') ?>>
          <?php if ($alts): ?><button class="btn sm" form="kf<?= $rid ?>" name="veiksmas" value="pasiulyti"><?= $siul ? 'Pakeisti alternatyvą' : 'Pasiūlyti alternatyvą' ?></button><?php endif; ?>
          <button class="btn sm ghost" form="kf<?= $rid ?>" name="veiksmas" value="atsaukti" data-confirm="Atšaukti rezervaciją #<?= rez_kodas($rid) ?>? Nuomininkui bus grąžinti pinigai.">Atšaukti rezervaciją</button>
        </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="hint" style="margin-top:12px">Nuomininkas gaus el. laišką su pasiūlymu ir galės sutikti arba atsisakyti (rezervacija tada atšaukiama, pinigai grąžinami). Kai nuomininkas renkasi alternatyvą, mokama mažesnė iš dviejų kainų.</div>
  <?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
