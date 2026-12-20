<?php
// Imituotas apmokėjimas: dienos laikomos 15 min.; sėkmė patvirtina rezervaciją, laiko pabaiga ją atšaukia.
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_NUOMININKAS);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$r = gauti_rezervacija($id);
if (!$r || (int)$r['nuomininko_ID'] !== (int)$v['vartotojo_ID']) { http_response_code(404); exit('Rezervacija nerasta.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');
    if ((int)$r['busenos_ID'] !== B_APMOKEJIMAS) nukreipti('mokejimas.php?id=' . $id); // jau apmokėta arba atšaukta (pvz., baigėsi laikas)
    if ($veiksmas === 'apmoketi') {
        $pdo = db();
        $pdo->beginTransaction();
        // Imituojamas mokėjimų teikėjo atsakymas „sėkmingai“ su unikaliu operacijos numeriu
        $pdo->prepare("UPDATE Mokejimai SET busenos_ID = 2, apmokejimo_data = NOW(), teikejo_nuoroda = ? WHERE rezervacijos_ID = ? AND busenos_ID = 1")
            ->execute(['SIM-' . strtoupper(bin2hex(random_bytes(6))), $id]);
        $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ? WHERE rezervacijos_ID = ? AND busenos_ID = ?')->execute([B_LAUKIA, $id, B_APMOKEJIMAS]);
        laiskas((int)$r['nuomininko_ID'], $id, 12);   // apmokėjimo patvirtinimas su kvitu
        laiskas((int)$r['nuomininko_ID'], $id, 1);    // rezervacijos patvirtinimas
        laiskas((int)$r['savininko_ID'], $id, 2);     // nauja rezervacija savininkui
        ivykis('INFO', 'Rezervacija #' . rez_kodas($id) . ' apmokėta');
        $pdo->commit();
        flash('Apmokėta. Rezervacija patvirtinta, patvirtinimą su kvitu išsiuntėme el. paštu.');
        nukreipti('rezervacija.php?id=' . $id);
    }
    if ($veiksmas === 'atsaukti') {
        atsaukti_rezervacija($id, (int)$v['vartotojo_ID'], 'Atšaukė nuomininkas prieš apmokėdamas');
        nukreipti('rezervacija.php?id=' . $id);
    }
    nukreipti('mokejimas.php?id=' . $id);
}

$nepavyko = (int)$r['busenos_ID'] === B_ATSAUKTA && (int)$r['mok_busena'] === 3 && !$r['atsaukusio_ID'];
if ((int)$r['busenos_ID'] !== B_APMOKEJIMAS && !$nepavyko) nukreipti('rezervacija.php?id=' . $id);

$o = $r['obj'];
$suma = (float)$r['suma'];
$pavadinimas = $nepavyko ? 'Apmokėjimas nepavyko' : 'Apmokėjimas';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="paskyra.php">Mano paskyra</a> / <a class="crumb" href="<?= h($o['url']) ?>"><?= h($o['pavadinimas']) ?></a> / <b>Apmokėjimas</b></div>
  <?php if ($nepavyko): ?>
    <div class="pagehead row" style="justify-content:space-between"><h1 class="h1">Apmokėjimas nepavyko</h1><span class="pill cancel">Atšaukta</span></div>
    <div style="display:grid;grid-template-columns:1fr 400px;gap:40px;align-items:start" class="ordergrid">
      <div>
        <div class="note warn" style="margin-bottom:24px" role="alert">Mokėjimas nepavyko arba baigėsi <?= APMOKEJIMO_LAIKAS_MIN ?> min. laikas. Rezervacija atšaukta, dienos <?= h(datos_tekstas($r['data_nuo'], $r['data_iki'], false)) ?> atlaisvintos. Pinigai nenuskaityti.</div>
        <div class="panel"><h3>Ką daryti toliau?</h3><p class="muted" style="margin-bottom:16px">Galite bandyti rezervuoti dar kartą, jei dienos vis dar laisvos.</p>
          <div class="row" style="flex-wrap:wrap"><a class="btn" href="<?= h($o['url'] . '&nuo=' . $r['data_nuo'] . '&iki=' . $r['data_iki']) ?>">Grįžti į įrangos puslapį</a><a class="btn ghost" href="katalogas.php">Grįžti į katalogą</a></div></div>
      </div>
      <div><?php $nuo = $r['data_nuo']; $iki = $r['data_iki']; $kaina = $r['dienos_kaina']; $budas = $r['atsiemimo_budo_ID']; require __DIR__ . '/inc/santrauka.php'; ?></div>
    </div>
  <?php else: ?>
    <div class="pagehead"><h1 class="h1">Apmokėjimas</h1><p>Rezervacija <span class="nn">#<?= rez_kodas($id) ?></span> bus patvirtinta po sėkmingo apmokėjimo.</p></div>
    <div style="display:grid;grid-template-columns:1fr 400px;gap:40px;align-items:start" class="ordergrid">
      <div>
        <div class="panel" style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;gap:12px">
          <div><div class="muted" style="font-size:13px">Dienos jums laikomos dar</div><div class="timer" data-liko="<?= liko_sekundziu($r) ?>" role="timer"><?= gmdate('i:s', liko_sekundziu($r)) ?></div></div>
          <span class="pill pay">Laukiama apmokėjimo</span>
        </div>
        <div class="panel" style="margin-bottom:24px"><h3>Mokėjimas internetu</h3>
          <div class="kv"><span>Mokėtina suma</span><span><b><?= eur($suma) ?></b></span></div>
          <div class="row" style="flex-wrap:wrap;margin-top:18px">
            <form method="post" class="inline"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn" name="veiksmas" value="apmoketi">Apmokėti <?= eur($suma) ?></button></form>
            <form method="post" class="inline" data-confirm="Ar tikrai atšaukti rezervaciją? Dienos bus atlaisvintos."><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn danger" name="veiksmas" value="atsaukti">Atšaukti rezervaciją</button></form>
          </div>
        </div>
        <div class="hint" style="margin-bottom:16px">Apmokėjus gausite patvirtinimą su kvitu el. paštu. Atšaukus ar neapmokėjus per <?= APMOKEJIMO_LAIKAS_MIN ?> min. rezervacija atšaukiama, o dienos atlaisvinamos.</div>
      </div>
      <div><?php $nuo = $r['data_nuo']; $iki = $r['data_iki']; $kaina = $r['dienos_kaina']; $budas = $r['atsiemimo_budo_ID']; require __DIR__ . '/inc/santrauka.php'; ?></div>
    </div>
  <?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
