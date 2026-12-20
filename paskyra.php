<?php
// Mano paskyra: nuomininkui – rezervacijų istorija, atsiliepimai, profilis; savininkui – profilis.
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti();
$mano = (int)$v['vartotojo_ID'];
$savininkas = (int)$v['roles_ID'] === ROLE_SAVININKAS;

$skiltys = $savininkas ? ['profilis' => 'Profilis'] : ['rezervacijos' => 'Rezervacijų istorija', 'atsiliepimai' => 'Mano atsiliepimai', 'profilis' => 'Profilis'];
$sk = array_key_exists($_GET['skiltis'] ?? '', $skiltys) ? $_GET['skiltis'] : array_key_first($skiltys);

$st = db()->prepare('SELECT vardas, pavarde, el_pastas, telefonas, adresas, slaptazodzio_hash FROM Vartotojai WHERE vartotojo_ID = ?');
$st->execute([$mano]);
$p = $st->fetch();
$kl = []; $kl2 = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $sk = 'profilis';
    if (($_POST['veiksmas'] ?? '') === 'profilis') {
        foreach (['vardas', 'pavarde', 'el_pastas', 'telefonas', 'adresas'] as $k) $p[$k] = trim((string)($_POST[$k] ?? ($p[$k] ?? '')));
        if ($p['vardas'] === '' || mb_strlen($p['vardas']) > 50) $kl['vardas'] = 'Įveskite vardą (iki 50 simbolių).';
        if ($p['pavarde'] === '' || mb_strlen($p['pavarde']) > 50) $kl['pavarde'] = 'Įveskite pavardę (iki 50 simbolių).';
        if (!filter_var($p['el_pastas'], FILTER_VALIDATE_EMAIL) || mb_strlen($p['el_pastas']) > 100) $kl['el_pastas'] = 'Įveskite teisingą el. pašto adresą.';
        else {
            $st = db()->prepare('SELECT 1 FROM Vartotojai WHERE el_pastas = ? AND vartotojo_ID <> ?');
            $st->execute([$p['el_pastas'], $mano]);
            if ($st->fetch()) $kl['el_pastas'] = 'Šis el. paštas jau naudojamas kitoje paskyroje.';
        }
        $tel = preg_replace('/[\s\-()]/', '', $p['telefonas']);
        if (preg_match('/^8(\d{8})$/', $tel, $m)) $tel = '+370' . $m[1];
        if (!preg_match('/^\+370\d{8}$/', $tel)) $kl['telefonas'] = 'Įveskite Lietuvos mobiliojo telefono numerį, pvz., +370 612 34567.';
        if ($savininkas && ($p['adresas'] === '' || mb_strlen($p['adresas']) > 150)) $kl['adresas'] = 'Įveskite adresą, kuriame atsiimama įranga (iki 150 simbolių).';
        if (!$kl) {
            db()->prepare('UPDATE Vartotojai SET vardas = ?, pavarde = ?, el_pastas = ?, telefonas = ?, adresas = ? WHERE vartotojo_ID = ?')
                ->execute([$p['vardas'], $p['pavarde'], $p['el_pastas'], $tel, $savininkas ? $p['adresas'] : null, $mano]);
            flash('Pakeitimai išsaugoti.');
            nukreipti('paskyra.php?skiltis=profilis');
        }
    } elseif ($savininkas && ($_POST['veiksmas'] ?? '') === 'spintele_prideti') {
        $nr = trim((string)($_POST['numeris'] ?? ''));
        if (!preg_match('/^[\p{L}\d-]{1,10}$/u', $nr)) flash('Spintelės numeris – iki 10 raidžių ar skaitmenų, pvz., 5 arba A-2.', 'warn');
        else {
            try {
                db()->prepare('INSERT INTO Spinteles (savininko_ID, numeris) VALUES (?, ?)')->execute([$mano, $nr]);
                flash("Spintelė Nr. $nr pridėta.");
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;
                flash("Spintelę Nr. $nr jau turite.", 'warn');
            }
        }
        nukreipti('paskyra.php?skiltis=profilis#spinteles');
    } elseif ($savininkas && ($_POST['veiksmas'] ?? '') === 'spintele_salinti') {
        $st = db()->prepare('DELETE FROM Spinteles WHERE spinteles_ID = ? AND savininko_ID = ? AND rezervacijos_ID IS NULL');
        $st->execute([(int)($_POST['spintele'] ?? 0), $mano]);
        flash($st->rowCount() ? 'Spintelė pašalinta.' : 'Užimtos spintelės pašalinti negalima.', $st->rowCount() ? 'ok' : 'warn');
        nukreipti('paskyra.php?skiltis=profilis#spinteles');
    } elseif (($_POST['veiksmas'] ?? '') === 'slaptazodis') {
        $dab = (string)($_POST['dabartinis'] ?? ''); $nauj = (string)($_POST['naujas'] ?? ''); $pak = (string)($_POST['pakartotas'] ?? '');
        if (!password_verify($dab, $p['slaptazodzio_hash'])) $kl2['dabartinis'] = 'Neteisingas dabartinis slaptažodis.';
        if (mb_strlen($nauj) < 8) $kl2['naujas'] = 'Naujas slaptažodis turi būti bent 8 simbolių.';
        elseif ($nauj !== $pak) $kl2['pakartotas'] = 'Slaptažodžiai nesutampa.';
        if (!$kl2) {
            db()->prepare('UPDATE Vartotojai SET slaptazodzio_hash = ? WHERE vartotojo_ID = ?')->execute([password_hash($nauj, PASSWORD_DEFAULT), $mano]);
            ivykis('INFO', 'Vartotojas #' . $mano . ' pakeitė slaptažodį');
            flash('Slaptažodis atnaujintas.');
            nukreipti('paskyra.php?skiltis=profilis');
        }
    }
}

if ($sk === 'rezervacijos') {
    $st = db()->prepare("SELECT r.rezervacijos_ID, r.data_nuo, r.data_iki, r.atsiemimo_budo_ID, r.busenos_ID, COALESCE(i.pavadinimas, k.pavadinimas) AS pavadinimas,
          COALESCE((SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = r.iranga_ID ORDER BY n.eiles_nr LIMIT 1), k.nuotrauka) AS nuotrauka,
          EXISTS(SELECT 1 FROM Atsiliepimai a WHERE a.rezervacijos_ID = r.rezervacijos_ID) AS turi_atsil
        FROM Rezervacijos r LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        WHERE r.nuomininko_ID = ?
        -- Aktyvios – pagal datą nuo artimiausios (didėjimo tvarka), užbaigtos (grąžintos, atšauktos) – apačioje, naujausios viršuje
        ORDER BY r.busenos_ID IN (" . B_GRAZINTA . ',' . B_ATSAUKTA . "), CASE WHEN r.busenos_ID IN (" . B_GRAZINTA . ',' . B_ATSAUKTA . ") THEN NULL ELSE r.data_nuo END, r.data_nuo DESC, r.rezervacijos_ID DESC");
    $st->execute([$mano]);
    $visosRez = $st->fetchAll();
    // Filtras: būsena ir paieška pagal įrangos / komplekto pavadinimą
    $rFiltrai = ['' => ['Visos', null], 'aktyvios' => ['Aktyvios', [B_APMOKEJIMAS, B_LAUKIA, B_PARUOSTA, B_ATSIIMTA, B_SPRENDIMAS]],
        'sprendimas' => ['Reikia jūsų sprendimo', [B_SPRENDIMAS, B_APMOKEJIMAS]], 'laukia' => ['Laukia paruošimo', [B_LAUKIA]], 'paruosta' => ['Paruošta atsiimti', [B_PARUOSTA]],
        'atsiimta' => ['Atsiimta', [B_ATSIIMTA]], 'grazinta' => ['Grąžinta', [B_GRAZINTA]], 'atsauktos' => ['Atšauktos', [B_ATSAUKTA]]];
    $rfb = array_key_exists($_GET['busena'] ?? '', $rFiltrai) ? (string)$_GET['busena'] : '';
    $rq = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
    $rKiek = array_map(fn($fl) => $fl[1] ? count(array_filter($visosRez, fn($x) => in_array((int)$x['busenos_ID'], $fl[1], true))) : count($visosRez), $rFiltrai);
    $rezervacijos = array_values(array_filter($visosRez, fn($x) =>
        (!$rFiltrai[$rfb][1] || in_array((int)$x['busenos_ID'], $rFiltrai[$rfb][1], true))
        && ($rq === '' || mb_stripos($x['pavadinimas'], $rq) !== false || stripos('#' . rez_kodas((int)$x['rezervacijos_ID']), $rq) !== false)));
}
if ($sk === 'atsiliepimai') {
    $st = db()->prepare("SELECT a.ivertinimas, a.komentaras, a.atsiliepimo_data, COALESCE(i.pavadinimas, k.pavadinimas) AS pavadinimas,
          COALESCE((SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = r.iranga_ID ORDER BY n.eiles_nr LIMIT 1), k.nuotrauka) AS nuotrauka
        FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID
        LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        WHERE r.nuomininko_ID = ? ORDER BY a.atsiliepimo_data DESC");
    $st->execute([$mano]);
    $atsiliepimai = $st->fetchAll();
    $st = db()->prepare("SELECT r.rezervacijos_ID, COALESCE(i.pavadinimas, k.pavadinimas) AS pavadinimas FROM Rezervacijos r
        LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        WHERE r.nuomininko_ID = ? AND r.busenos_ID = " . B_GRAZINTA . " AND NOT EXISTS (SELECT 1 FROM Atsiliepimai a WHERE a.rezervacijos_ID = r.rezervacijos_ID)
        ORDER BY r.grazinimo_data DESC");
    $st->execute([$mano]);
    $laukia = $st->fetchAll();
}

$pavadinimas = 'Mano paskyra';
$aktyvus = 'paskyra';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div><h1 class="h1">Mano paskyra</h1><p><?= h(trumpas_vardas($v)) ?> · <?= h($v['el_pastas']) ?></p></div>
    <form method="post" action="atsijungti.php" class="inline"><?= csrf_laukas() ?><button class="btn ghost" type="submit">Atsijungti</button></form>
  </div>
  <?php if (count($skiltys) > 1): ?>
    <nav class="tabs" aria-label="Paskyros skiltys"><?php foreach ($skiltys as $k => $t): ?><a class="tab<?= $k === $sk ? ' on' : '' ?>" href="paskyra.php?skiltis=<?= $k ?>"<?= $k === $sk ? ' aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav>
  <?php endif; ?>

<?php if ($sk === 'rezervacijos'): ?>
  <?php if (!$visosRez): ?>
    <div class="panel" style="text-align:center;padding:40px 24px"><h2 class="h3">Rezervacijų dar nėra</h2><p class="muted" style="margin-bottom:18px">Raskite įrangą kataloge ir pasirinkite nuomos dienas.</p><a class="btn" href="katalogas.php">Peržiūrėti katalogą</a></div>
  <?php else: ?>
  <form method="get" class="row rfilter" style="gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px" role="search"><input type="hidden" name="skiltis" value="rezervacijos">
    <div class="field" style="margin:0;flex:1 1 220px"><label for="rq">Paieška</label><input class="input" type="search" id="rq" name="q" value="<?= h($rq) ?>" placeholder="Įrangos pavadinimas arba užsakymo nr."></div>
    <div class="field" style="margin:0;flex:0 1 240px"><label for="rb">Būsena</label><select class="input" id="rb" name="busena"><?php foreach ($rFiltrai as $k => [$t]): ?><option value="<?= $k ?>"<?= $k === $rfb ? ' selected' : '' ?>><?= h($t) ?> (<?= $rKiek[$k] ?>)</option><?php endforeach; ?></select></div>
    <button class="btn">Rodyti</button>
    <?php if ($rfb !== '' || $rq !== ''): ?><a class="btn ghost" href="paskyra.php?skiltis=rezervacijos">Išvalyti</a><?php endif; ?>
  </form>
  <div class="muted" role="status" style="margin-bottom:12px">Rodoma rezervacijų: <?= count($rezervacijos) ?> iš <?= count($visosRez) ?></div>
  <?php endif; ?>
  <?php if ($visosRez && !$rezervacijos): ?>
    <div class="panel muted">Pagal pasirinktus filtrus rezervacijų nerasta.</div>
  <?php elseif ($rezervacijos): ?>
  <div class="table cardtable">
    <div class="tr th"><div class="c1">Įranga</div><div class="c2">Nuomos dienos</div><div class="c3">Atsiėmimas</div><div class="c4 cbus">Būsena</div><div class="c5">Veiksmas</div></div>
    <?php foreach ($rezervacijos as $x): $rb = (int)$x['busenos_ID']; [$zk, $zt] = busenos_zyme($rb); $url = 'rezervacija.php?id=' . $x['rezervacijos_ID']; ?>
      <div class="tr has-thumb">
        <div class="row c1"<?= td('title') ?>><?= miniatiura($x['nuotrauka'], 44) ?><a href="<?= $url ?>"><b style="font-weight:500"><?= h($x['pavadinimas']) ?></b></a></div>
        <div class="c2 muted"<?= td('meta', 'Nuomos dienos') ?>><?= h(datos_trumpai($x['data_nuo'], $x['data_iki'])) ?></div>
        <div class="c3 muted"<?= td('meta', 'Atsiėmimas') ?>><?= h(budo_pav((int)$x['atsiemimo_budo_ID'])) ?></div>
        <div class="c4 cbus"<?= td('side') ?>><span class="pill <?= $zk ?>"><?= $zt ?></span></div>
        <div class="c5 act"<?= td('action') ?>>
          <?php if ($rb === B_APMOKEJIMAS): ?><a href="mokejimas.php?id=<?= $x['rezervacijos_ID'] ?>">Apmokėti</a> · <a href="<?= $url ?>#atsaukimas">Atšaukti</a>
          <?php elseif ($rb === B_SPRENDIMAS): ?><a href="<?= $url ?>">Peržiūrėti pasiūlymą</a>
          <?php elseif ($rb === B_LAUKIA): ?><a href="<?= $url ?>">Peržiūrėti</a> · <a href="<?= $url ?>#atsaukimas">Atšaukti</a>
          <?php elseif ($rb === B_GRAZINTA && !$x['turi_atsil']): ?><a href="<?= $url ?>#atsiliepimas">Palikti atsiliepimą</a>
          <?php else: ?><a href="<?= $url ?>">Peržiūrėti</a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

<?php elseif ($sk === 'atsiliepimai'): ?>
  <?php if ($laukia): ?>
    <div class="note" style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><b><?= count($laukia) ?> <?= count($laukia) === 1 ? 'nuoma laukia' : 'nuomos laukia' ?> atsiliepimo.</b> <?= h($laukia[0]['pavadinimas']) ?> · #<?= rez_kodas((int)$laukia[0]['rezervacijos_ID']) ?> jau grąžinta.</span><a class="btn sm" href="rezervacija.php?id=<?= (int)$laukia[0]['rezervacijos_ID'] ?>#atsiliepimas">Palikti atsiliepimą</a></div>
  <?php endif; ?>
  <h2 class="h3">Mano paliktų atsiliepimų: <?= count($atsiliepimai) ?></h2>
  <div>
    <?php $perPsl = 10; $p = psl_nr('psl', max(1, (int)ceil(count($atsiliepimai) / $perPsl)));
      foreach (array_slice($atsiliepimai, ($p - 1) * $perPsl, $perPsl) as $a): ?>
      <div class="panel" style="padding:20px 24px;margin-bottom:16px"><div class="row" style="align-items:flex-start;gap:16px"><?= miniatiura($a['nuotrauka'], 56) ?>
        <div style="flex:1"><div class="row" style="justify-content:space-between;gap:8px;flex-wrap:wrap"><b><?= h($a['pavadinimas']) ?></b><span class="muted" style="font-size:13px"><?= substr($a['atsiliepimo_data'], 0, 10) ?></span></div>
          <div class="star" style="font-size:16px;margin:2px 0 4px" aria-label="Įvertinimas <?= (int)$a['ivertinimas'] ?> iš 5"><?= zvaigzdes($a['ivertinimas']) ?></div><p class="muted"><?= h($a['komentaras']) ?></p></div></div></div>
    <?php endforeach; ?>
    <?= puslapiavimas(count($atsiliepimai), $perPsl, 'psl') ?>
  </div>

<?php else: ?>
  <div class="grid2" style="align-items:start">
    <form class="panel" method="post" novalidate><?= csrf_laukas() ?><input type="hidden" name="veiksmas" value="profilis">
      <h3>Asmens duomenys</h3>
      <div class="grid2" style="gap:12px">
        <div class="field<?= err_klase($kl, 'vardas') ?>"><label for="f1">Vardas</label><input class="input" type="text" id="f1" name="vardas" value="<?= h($p['vardas']) ?>" maxlength="50" autocomplete="given-name"<?= err_attr($kl, 'vardas') ?>><?= err_msg($kl, 'vardas') ?></div>
        <div class="field<?= err_klase($kl, 'pavarde') ?>"><label for="f2">Pavardė</label><input class="input" type="text" id="f2" name="pavarde" value="<?= h($p['pavarde']) ?>" maxlength="50" autocomplete="family-name"<?= err_attr($kl, 'pavarde') ?>><?= err_msg($kl, 'pavarde') ?></div>
      </div>
      <div class="field<?= err_klase($kl, 'el_pastas') ?>"><label for="f3">El. paštas</label><input class="input" type="email" id="f3" name="el_pastas" value="<?= h($p['el_pastas']) ?>" maxlength="100" autocomplete="email"<?= err_attr($kl, 'el_pastas') ?>><?= err_msg($kl, 'el_pastas') ?><span class="hint">Į šį adresą siunčiami pranešimai apie rezervacijas.</span></div>
      <div class="field<?= err_klase($kl, 'telefonas') ?>"><label for="f4">Telefono nr.</label><input class="input" type="tel" id="f4" name="telefonas" value="<?= h($p['telefonas']) ?>" autocomplete="tel"<?= err_attr($kl, 'telefonas') ?>><?= err_msg($kl, 'telefonas') ?><span class="hint"><?= $savininkas ? 'Nuomininkas mato jūsų telefono numerį, kai rezervuoja jūsų įrangą.' : 'Savininkas mato jūsų vardą ir telefono numerį, kai rezervuojate jo įrangą.' ?></span></div>
      <?php if ($savininkas): ?>
        <div class="field<?= err_klase($kl, 'adresas') ?>"><label for="f8">Atsiėmimo adresas</label><input class="input" type="text" id="f8" name="adresas" value="<?= h($p['adresas']) ?>" maxlength="150" autocomplete="street-address"<?= err_attr($kl, 'adresas') ?>><?= err_msg($kl, 'adresas') ?><span class="hint">Rodomas įrangos puslapyje ir nuomininkui po rezervacijos.</span></div>
      <?php endif; ?>
      <button class="btn" type="submit" style="margin-top:6px">Išsaugoti pakeitimus</button>
    </form>
    <form class="panel" method="post" novalidate><?= csrf_laukas() ?><input type="hidden" name="veiksmas" value="slaptazodis">
      <h3>Keisti slaptažodį</h3>
      <div class="field<?= err_klase($kl2, 'dabartinis') ?>"><label for="f5">Dabartinis slaptažodis</label><input class="input" type="password" id="f5" name="dabartinis" autocomplete="current-password"<?= err_attr($kl2, 'dabartinis') ?>><?= err_msg($kl2, 'dabartinis') ?></div>
      <div class="field<?= err_klase($kl2, 'naujas') ?>"><label for="f6">Naujas slaptažodis</label><input class="input" type="password" id="f6" name="naujas" placeholder="Bent 8 simboliai" autocomplete="new-password"<?= err_attr($kl2, 'naujas') ?>><?= err_msg($kl2, 'naujas') ?></div>
      <div class="field<?= err_klase($kl2, 'pakartotas') ?>"><label for="f7">Pakartokite naują slaptažodį</label><input class="input" type="password" id="f7" name="pakartotas" placeholder="Pakartokite" autocomplete="new-password"<?= err_attr($kl2, 'pakartotas') ?>><?= err_msg($kl2, 'pakartotas') ?></div>
      <button class="btn ghost" type="submit" style="margin-top:6px">Atnaujinti slaptažodį</button>
    </form>
  </div>
  <?php if ($savininkas):
    $st = db()->prepare("SELECT s.spinteles_ID, s.numeris, s.rezervacijos_ID, r.busenos_ID, v.vardas, v.pavarde
        FROM Spinteles s LEFT JOIN Rezervacijos r ON r.rezervacijos_ID = s.rezervacijos_ID LEFT JOIN Vartotojai v ON v.vartotojo_ID = r.nuomininko_ID
        WHERE s.savininko_ID = ? ORDER BY LENGTH(s.numeris), s.numeris");
    $st->execute([$mano]);
    $spinteles = $st->fetchAll();
    $uzimtu = count(array_filter($spinteles, fn($s) => $s['rezervacijos_ID'])); ?>
  <div class="panel" id="spinteles" style="margin-top:24px">
    <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px"><h3 style="margin:0">Spintelės 24/7</h3><span class="muted">Laisvos: <b><?= count($spinteles) - $uzimtu ?></b> · užimtos: <b><?= $uzimtu ?></b></span></div>
    <p class="muted" style="margin-bottom:16px">Spintelės adresu <?= h($p['adresas'] ?: '–') ?>. Pažymėjus įrangą paruošta, ji užima pasirinktą spintelę, kol nuomininkas atsiims įrangą. Grąžinant įrangą sistema priskiria laisvą spintelę, kuri atlaisvinama jums priėmus grąžinimą.</p>
    <?php if ($spinteles): ?>
    <div class="table">
      <div class="tr th"><div class="c4">Nr.</div><div class="c1">Būsena</div><div class="c5"></div></div>
      <?php foreach ($spinteles as $s): $rid = (int)$s['rezervacijos_ID']; ?>
      <div class="tr">
        <div class="c4 mono"><b><?= h($s['numeris']) ?></b></div>
        <div class="c1"><?php if ($rid): ?><span class="pill out">Užimta</span> <a href="valdyti.php?id=<?= $rid ?>">#<?= rez_kodas($rid) ?></a> <span class="muted">· <?= (int)$s['busenos_ID'] === B_PARUOSTA ? 'laukia atsiėmimo' : 'grąžinimas' ?> · <?= h($s['vardas'] . ' ' . mb_substr($s['pavarde'], 0, 1) . '.') ?></span><?php else: ?><span class="pill ready">Laisva</span><?php endif; ?></div>
        <div class="c5"><?php if (!$rid): ?><form method="post" class="inline" data-confirm="Pašalinti spintelę Nr. <?= h($s['numeris']) ?>?"><?= csrf_laukas() ?><input type="hidden" name="veiksmas" value="spintele_salinti"><input type="hidden" name="spintele" value="<?= $s['spinteles_ID'] ?>"><button class="amber" style="background:none;border:0;cursor:pointer;font:inherit;padding:0" aria-label="Pašalinti spintelę Nr. <?= h($s['numeris']) ?>">Pašalinti</button></form><?php endif; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><div class="note warn">Spintelių dar nepridėjote. Be jų negalėsite paruošti rezervacijų su atsiėmimu iš spintelės.</div><?php endif; ?>
    <form method="post" class="row" style="gap:10px;margin-top:16px;flex-wrap:wrap;align-items:flex-end"><?= csrf_laukas() ?><input type="hidden" name="veiksmas" value="spintele_prideti">
      <div class="field" style="margin:0"><label for="sp1">Naujos spintelės numeris</label><input class="input" type="text" id="sp1" name="numeris" maxlength="10" placeholder="Pvz., 7" style="width:160px" required></div>
      <button class="btn ghost">Pridėti spintelę</button>
    </form>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
