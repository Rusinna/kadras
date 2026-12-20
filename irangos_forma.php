<?php
// Įrangos pridėjimas / redagavimas / šalinimas, nenuomojamos dienos
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$kategorijos = $pdo->query('SELECT kat_ID, pavadinimas FROM Kategorijos ORDER BY kat_ID')->fetchAll(PDO::FETCH_KEY_PAIR);
$gamintojai = $pdo->query('SELECT pavadinimas FROM Gamintojai ORDER BY pavadinimas')->fetchAll(PDO::FETCH_COLUMN);
const NUOTR_MAX = 5;

$f = ['gamintojas' => '', 'kat_ID' => 0, 'pavadinimas' => '', 'aprasymas' => '', 'specs' => [], 'kaina' => '', 'matoma' => 1,
      'budai' => [], 'paruosimo' => 0, 'nuo' => '', 'iki' => ''];
$nuotraukos = [];
$pazeista = false;
if ($id) {
    $st = $pdo->prepare('SELECT i.*, g.pavadinimas AS gamintojas FROM Iranga i JOIN Gamintojai g ON g.gam_ID = i.gam_ID WHERE i.iranga_ID = ? AND i.savininko_ID = ? AND i.pasalinta = 0');
    $st->execute([$id, $mano]);
    if (!$i = $st->fetch()) { http_response_code(404); exit('Įranga nerasta.'); }
    $pazeista = (bool)$i['pazeista'];
    $st = $pdo->prepare('SELECT budo_ID FROM Irangos_budai WHERE iranga_ID = ?');
    $st->execute([$id]);
    $f = ['gamintojas' => $i['gamintojas'], 'kat_ID' => (int)$i['kat_ID'], 'pavadinimas' => $i['pavadinimas'], 'aprasymas' => $i['aprasymas'],
          'specs' => array_values(array_filter(array_map(fn($e) => array_map('trim', explode(':', $e, 2)), preg_split('/\R/', (string)$i['specifikacijos'])), fn($p) => count($p) === 2)),
          'kaina' => str_replace('.', ',', rtrim(rtrim($i['dienos_kaina'], '0'), '.')), 'matoma' => (int)$i['matoma'],
          'budai' => array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)), 'paruosimo' => (int)$i['paruosimo_trukme_val'],
          'nuo' => (string)$i['prieinama_nuo'], 'iki' => (string)$i['prieinama_iki']];
    $st = $pdo->prepare('SELECT nuotraukos_ID, failo_kelias FROM Irangos_nuotraukos WHERE iranga_ID = ? ORDER BY eiles_nr');
    $st->execute([$id]);
    $nuotraukos = $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Kodėl įrangos negalima pašalinti (null – galima) */
function salinimo_kliutis(int $id): ?string
{
    if ($n = aktyvios_rezervacijos('iranga_ID', $id)) return "Šiai įrangai yra aktyvių rezervacijų ($n), todėl jos pašalinti dar negalima. Pirmiausia jas užbaikite arba atšaukite (rezervacijos, laukiančios sprendimo, – „Rezervacijos“ → „Reikia sprendimo“).";
    $st = db()->prepare('SELECT GROUP_CONCAT(k.pavadinimas SEPARATOR ", ") FROM Komplekto_iranga ki JOIN Komplektai k ON k.komplekto_ID = ki.komplekto_ID WHERE ki.iranga_ID = ?');
    $st->execute([$id]);
    if ($kompl = $st->fetchColumn()) return "Ši įranga yra komplekte ($kompl). Pirmiausia išimkite ją iš komplekto arba pašalinkite komplektą.";
    return null;
}

$kl = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');

    if ($veiksmas === 'issaugoti') {
        $f['gamintojas'] = trim((string)($_POST['gamintojas'] ?? ''));
        $f['kat_ID'] = (int)($_POST['kat_ID'] ?? 0);
        $f['pavadinimas'] = trim((string)($_POST['pavadinimas'] ?? ''));
        $f['aprasymas'] = trim((string)($_POST['aprasymas'] ?? ''));
        $f['kaina'] = trim((string)($_POST['kaina'] ?? ''));
        $f['matoma'] = isset($_POST['matoma']) && !$pazeista ? 1 : 0;   // pažeistos – nerodoma, kol nepažymėta „Sutvarkyta“
        $f['budai'] = array_values(array_intersect([BUDAS_SPINTELE, BUDAS_GYVAI], array_map('intval', (array)($_POST['budai'] ?? []))));
        $f['paruosimo'] = (string)($_POST['paruosimo'] ?? '0');
        $f['nuo'] = trim((string)($_POST['nuo'] ?? ''));
        $f['iki'] = trim((string)($_POST['iki'] ?? ''));
        $f['specs'] = [];
        foreach ((array)($_POST['spec_k'] ?? []) as $n => $k) {
            $k = trim(str_replace(':', '', (string)$k)); $r = trim((string)($_POST['spec_r'][$n] ?? ''));
            if ($k === '' && $r === '') continue;
            $f['specs'][] = [$k, $r];
            if ($k === '' || $r === '') $specKlaida = true;
        }
        // Nenuomojamos dienos iš kalendoriaus (tik nuo šiandien iki rezervavimo horizonto)
        $siandien = (new DateTimeImmutable('today'))->format('Y-m-d'); $horiz = max_pabaiga()->format('Y-m-d');
        $nenuom = isset($_POST['nenuomojamos'])
            ? array_values(array_unique(array_filter(explode(',', (string)$_POST['nenuomojamos']), fn($d) => data_ok($d) && $d >= $siandien && $d <= $horiz)))
            : null;
        $salinti = array_intersect(array_map('intval', (array)($_POST['salinti_nuotr'] ?? [])), array_keys($nuotraukos));
        $naujos = failu_sarasas($_FILES['nuotraukos'] ?? null);

        if ($f['gamintojas'] === '' || mb_strlen($f['gamintojas']) > 50) $kl['gamintojas'] = 'Įveskite gamintoją (iki 50 simbolių).';
        if (!isset($kategorijos[$f['kat_ID']])) $kl['kat_ID'] = 'Pasirinkite kategoriją.';
        if (mb_strlen($f['pavadinimas']) < 2 || mb_strlen($f['pavadinimas']) > 100) $kl['pavadinimas'] = 'Įveskite pavadinimą (2–100 simbolių).';
        if (mb_strlen($f['aprasymas']) < 10 || mb_strlen($f['aprasymas']) > 5000) $kl['aprasymas'] = 'Aprašykite įrangą (10–5000 simbolių).';
        // Klaidos tikrinamos ta tvarka, kuria laukai išdėstyti puslapyje (žymeklis keliamas į pirmą klaidingą lauką)
        if (!empty($specKlaida)) $kl['spec'] = 'Užpildykite abu techninės informacijos eilutės laukus arba palikite abu tuščius.';
        $liks = count($nuotraukos) - count($salinti) + count($naujos);
        if ($liks < 1) $kl['nuotraukos'] = 'Įkelkite bent vieną nuotrauką.';
        elseif ($liks > NUOTR_MAX) $kl['nuotraukos'] = 'Daugiausia ' . NUOTR_MAX . ' nuotraukos (pagrindinė ir 4 papildomos).';
        $kaina = kaina_is_teksto($f['kaina']);
        if ($kaina === null || $kaina <= 0 || $kaina > 9999) $kl['kaina'] = 'Įveskite kainą už dieną, pvz., 29 arba 12,50.';
        if (!$f['budai']) $kl['budai'] = 'Pasirinkite bent vieną atsiėmimo būdą.';
        elseif (in_array(BUDAS_SPINTELE, $f['budai'], true)) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM Spinteles WHERE savininko_ID = ?');
            $st->execute([$mano]);
            if (!$st->fetchColumn()) $kl['budai'] = 'Spintelių dar neturite. Pridėkite bent vieną spintelę paskyroje arba pasirinkite „Gyvai“.';
        }
        // Išjungti būdo negalima, kol juo dar laukia aktyvios rezervacijos (ir šios įrangos komplektų rezervacijos)
        if ($id && !isset($kl['budai'])) {
            foreach (array_diff([BUDAS_SPINTELE, BUDAS_GYVAI], $f['budai']) as $isj) {
                $st = $pdo->prepare('SELECT COUNT(*) FROM Rezervacijos WHERE atsiemimo_budo_ID = ? AND busenos_ID IN (' . implode(',', [B_APMOKEJIMAS, B_LAUKIA, B_PARUOSTA, B_ATSIIMTA, B_SPRENDIMAS]) . ')
                    AND (iranga_ID = ? OR komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?))');
                $st->execute([$isj, $id, $id]);
                if ($n = (int)$st->fetchColumn()) $kl['budai'] = 'Būdu „' . budo_pav($isj) . "“ dar yra aktyvių rezervacijų ($n). Jį išjungti galėsite, kai jos bus įvykdytos.";
            }
        }
        if (!ctype_digit($f['paruosimo']) || (int)$f['paruosimo'] > 24) $kl['paruosimo'] = 'Paruošimo trukmė – nuo 0 iki 24 val.';
        if ($f['nuo'] !== '' && !data_ok($f['nuo'])) $kl['nuo'] = 'Neteisinga data.';
        if ($f['iki'] !== '' && !data_ok($f['iki'])) $kl['iki'] = 'Neteisinga data.';
        elseif ($f['nuo'] !== '' && $f['iki'] !== '' && !isset($kl['nuo']) && $f['nuo'] > $f['iki']) $kl['iki'] = 'Pabaiga negali būti ankstesnė už pradžią.';
        if (!$kl) {
            $st = $pdo->prepare('SELECT 1 FROM Iranga WHERE savininko_ID = ? AND pavadinimas = ? AND iranga_ID <> ? AND pasalinta = 0');
            $st->execute([$mano, $f['pavadinimas'], $id]);
            if ($st->fetch()) $kl['pavadinimas'] = 'Įrangą tokiu pavadinimu jau turite.';
        }

        $ikeltos = [];
        if (!$kl) {
            try { foreach ($naujos as $nf) $ikeltos[] = ikelti_nuotrauka($nf, 'iranga'); }
            catch (RuntimeException $e) { array_map('trinti_nuotrauka', $ikeltos); $ikeltos = []; $kl['nuotraukos'] = $e->getMessage(); }
        }
        if ($kl && $naujos) $kl['nuotraukos'] = ($kl['nuotraukos'] ?? '') . (isset($kl['nuotraukos']) ? ' ' : '') . 'Nuotraukas pasirinkite iš naujo.';

        if (!$kl) {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare('SELECT gam_ID FROM Gamintojai WHERE pavadinimas = ?');
                $st->execute([$f['gamintojas']]);
                if (!$gam = $st->fetchColumn()) {
                    $pdo->prepare('INSERT INTO Gamintojai (pavadinimas) VALUES (?)')->execute([$f['gamintojas']]);
                    $gam = $pdo->lastInsertId();
                }
                $duom = [$f['pavadinimas'], $f['aprasymas'], implode("\n", array_map(fn($p) => "$p[0]: $p[1]", $f['specs'])) ?: null, $kaina,
                         (int)$f['paruosimo'], $f['kat_ID'], $gam, $f['nuo'] ?: null, $f['iki'] ?: null, $f['matoma']];
                $naujas = !$id;
                if ($naujas) {
                    $pdo->prepare('INSERT INTO Iranga (pavadinimas, aprasymas, specifikacijos, dienos_kaina, paruosimo_trukme_val, kat_ID, gam_ID, prieinama_nuo, prieinama_iki, matoma, savininko_ID)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([...$duom, $mano]);
                    $id = (int)$pdo->lastInsertId();
                } else {
                    $pdo->prepare('UPDATE Iranga SET pavadinimas = ?, aprasymas = ?, specifikacijos = ?, dienos_kaina = ?, paruosimo_trukme_val = ?, kat_ID = ?, gam_ID = ?,
                        prieinama_nuo = ?, prieinama_iki = ?, matoma = ? WHERE iranga_ID = ? AND savininko_ID = ?')->execute([...$duom, $id, $mano]);
                }
                $pdo->prepare('DELETE FROM Irangos_budai WHERE iranga_ID = ?')->execute([$id]);
                foreach ($f['budai'] as $b) $pdo->prepare('INSERT INTO Irangos_budai (iranga_ID, budo_ID) VALUES (?, ?)')->execute([$id, $b]);
                if ($nenuom !== null) {
                    $neist = $nenuom ? ' AND diena NOT IN (' . implode(',', array_fill(0, count($nenuom), '?')) . ')' : '';
                    $pdo->prepare("DELETE FROM Uzimtos_dienos WHERE iranga_ID = ? AND rezervacijos_ID IS NULL AND priezastis = 'Nenuomojama' AND diena BETWEEN ? AND ?$neist")
                        ->execute([$id, $siandien, $horiz, ...$nenuom]);
                    $st = $pdo->prepare("INSERT IGNORE INTO Uzimtos_dienos (iranga_ID, diena, rezervacijos_ID, priezastis) VALUES (?, ?, NULL, 'Nenuomojama')");
                    foreach ($nenuom as $d) $st->execute([$id, $d]);
                }
                // Paslėpus įrangą, paslepiami ir komplektai, kuriuose ji yra (kitaip komplektą būtų galima rezervuoti be šios įrangos žinios)
                $kompl = 0;
                if (!$f['matoma']) {
                    $st = $pdo->prepare('UPDATE Komplektai SET matomas = 0 WHERE matomas = 1 AND komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?)');
                    $st->execute([$id]);
                    $kompl = $st->rowCount();
                }
                $aktyvios = $naujas ? 0 : aktyvios_rezervacijos('iranga_ID', $id);
                foreach ($salinti as $nid) $pdo->prepare('DELETE FROM Irangos_nuotraukos WHERE nuotraukos_ID = ? AND iranga_ID = ?')->execute([$nid, $id]);
                foreach ($ikeltos as $kel) $pdo->prepare('INSERT INTO Irangos_nuotraukos (iranga_ID, failo_kelias, eiles_nr) VALUES (?, ?, 99)')->execute([$id, $kel]);
                // Eilės numeriai iš naujo: pirma likusi nuotrauka – pagrindinė
                $st = $pdo->prepare('SELECT nuotraukos_ID FROM Irangos_nuotraukos WHERE iranga_ID = ? ORDER BY eiles_nr, nuotraukos_ID');
                $st->execute([$id]);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $n => $nid) $pdo->prepare('UPDATE Irangos_nuotraukos SET eiles_nr = ? WHERE nuotraukos_ID = ?')->execute([$n + 1, $nid]);
                $pdo->commit();
                foreach ($salinti as $nid) trinti_nuotrauka($nuotraukos[$nid]);
                ivykis('INFO', 'Savininkas #' . $mano . ($naujas ? ' pridėjo' : ' atnaujino') . ' įrangą #' . $id);
                flash(($naujas ? 'Įranga pridėta' . ($f['matoma'] ? ' ir jau matoma kataloge.' : ' (paslėpta kataloge).') : 'Pakeitimai išsaugoti.' . ($f['matoma'] ? '' : ' Įranga paslėpta kataloge.'))
                    . ($kompl ? " Kartu paslėpta komplektų, kuriuose ji yra: $kompl." : '')
                    . ($aktyvios ? " Esamos rezervacijos ($aktyvios) lieka galioti su ankstesne kaina ir sąlygomis." : ''));
                nukreipti('irangos_forma.php?id=' . $id);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                array_map('trinti_nuotrauka', $ikeltos);
                throw $e;
            }
        }
    } elseif ($id && ($veiksmas === 'blokuoti' || $veiksmas === 'atblokuoti')) {
        $nuo = data_ok((string)($_POST['bl_nuo'] ?? '')); $iki = data_ok((string)($_POST['bl_iki'] ?? '')) ?: $nuo;
        if (!$nuo || $iki < $nuo) flash('Pasirinkite teisingą laikotarpį.', 'warn');
        elseif ($veiksmas === 'atblokuoti') {
            $pdo->prepare("DELETE FROM Uzimtos_dienos WHERE iranga_ID = ? AND rezervacijos_ID IS NULL AND priezastis = 'Nenuomojama' AND diena BETWEEN ? AND ?")
                ->execute([$id, $nuo->format('Y-m-d'), $iki->format('Y-m-d')]);
            flash('Dienos vėl laisvos nuomai.');
        } elseif ($nuo < new DateTimeImmutable('today') || $iki > (new DateTimeImmutable('today'))->modify('+365 days')) {
            flash('Nenuomojamas dienas galima žymėti nuo šiandien iki metų į priekį.', 'warn');
        } else {
            $st = $pdo->prepare("INSERT IGNORE INTO Uzimtos_dienos (iranga_ID, diena, rezervacijos_ID, priezastis) VALUES (?, ?, NULL, 'Nenuomojama')");
            $viso = 0; $pazymeta = 0;
            for ($d = $nuo; $d <= $iki; $d = $d->modify('+1 day')) { $st->execute([$id, $d->format('Y-m-d')]); $pazymeta += $st->rowCount(); $viso++; }
            flash($pazymeta === $viso ? 'Pažymėta nenuomojamų dienų: ' . $viso . '.' : "Pažymėta $pazymeta iš $viso d. Kitos dienos jau rezervuotos arba užimtos – jų rezervacijos lieka galioti.", $pazymeta === $viso ? 'ok' : 'warn');
        }
        nukreipti('irangos_forma.php?id=' . $id . '#nenuomojama');
    } elseif ($id && $veiksmas === 'sutvarkyta' && $pazeista) {
        $pdo->beginTransaction();
        [$atk, $kompl] = pazymeti_sutvarkyta($id, $mano);
        $pdo->commit();
        flash('Įranga pažymėta sutvarkyta ir vėl skelbiama kataloge.'
            . ($atk ? " Atkurta rezervacijų: $atk – jos vėl laukia paruošimo, nuomininkai gavo el. laišką." : '')
            . ($kompl ? " Komplektai, kuriuose yra ši įranga ($kompl), liko paslėpti – paskelbkite juos „Mano komplektai“." : ''));
        // Paspaudus sąraše („Mano įranga“) – liekama sąraše, redagavimo forma neatidaroma
        nukreipti(isset($_POST['is_saraso']) ? 'mano_iranga.php' : 'irangos_forma.php?id=' . $id);
    } elseif ($id && $veiksmas === 'salinti') {
        if ($kliutis = salinimo_kliutis($id)) { flash($kliutis, 'warn'); nukreipti('irangos_forma.php?id=' . $id); }
        $st = $pdo->prepare('SELECT COUNT(*) FROM Rezervacijos WHERE iranga_ID = ? OR siulomos_irangos_ID = ?');
        $st->execute([$id, $id]);
        if ($st->fetchColumn()) {
            // Jau nuomota: įrašas paliekamas rezervacijų istorijai, bet įranga dingsta iš katalogo ir savininko sąrašo
            $pdo->prepare('UPDATE Iranga SET pasalinta = 1, matoma = 0 WHERE iranga_ID = ? AND savininko_ID = ?')->execute([$id, $mano]);
            $pdo->prepare("DELETE FROM Uzimtos_dienos WHERE iranga_ID = ? AND rezervacijos_ID IS NULL")->execute([$id]);
        } else {
            $pdo->prepare('DELETE FROM Iranga WHERE iranga_ID = ? AND savininko_ID = ?')->execute([$id, $mano]);
            array_map('trinti_nuotrauka', $nuotraukos);
        }
        ivykis('INFO', 'Savininkas #' . $mano . ' pašalino įrangą #' . $id);
        flash('Įranga „' . $f['pavadinimas'] . '“ pašalinta.');
        nukreipti('mano_iranga.php');
    }
}

$st = $pdo->prepare('SELECT adresas FROM Vartotojai WHERE vartotojo_ID = ?');
$st->execute([$mano]);
$adresas = (string)$st->fetchColumn();
$specEil = $f['specs'] ?: [['', ''], ['', ''], ['', '']];
// Kalendoriui: rezervuotos / paruošimo dienos (keisti negalima) ir nenuomojamos dienos (savininkas žymi pats)
$calNuo = (new DateTimeImmutable('today'))->format('Y-m-d'); $calIki = max_pabaiga()->format('Y-m-d');
$calUzimta = []; $calNenuom = [];
if ($id) {
    $st = $pdo->prepare('SELECT diena, priezastis FROM Uzimtos_dienos WHERE iranga_ID = ? AND diena BETWEEN ? AND ? ORDER BY diena');
    $st->execute([$id, $calNuo, $calIki]);
    foreach ($st->fetchAll() as $u) { if ($u['priezastis'] === 'Nenuomojama') $calNenuom[] = $u['diena']; else $calUzimta[] = $u['diena']; }
}
if (isset($nenuom) && $nenuom !== null) $calNenuom = array_values(array_diff($nenuom, $calUzimta));
$pavyzdziai = [['Jutiklis', 'Pilno kadro, 24,2 MP'], ['Vaizdo įrašymas', '4K 30p'], ['Komplekte', '2 baterijos, kroviklis']];

$pavadinimas = $id ? 'Redaguoti įrangą' : 'Pridėti įrangą';
$aktyvus = 'mano_iranga';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="mano_iranga.php">Mano įranga</a> / <b><?= $id ? h($f['pavadinimas']) : 'Nauja įranga' ?></b></div>

<?php if ($id && isset($_GET['salinti'])): $kliutis = salinimo_kliutis($id); ?>
  <form class="panel" method="post" style="max-width:640px;margin:16px auto 0"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
    <h1 class="h2">Pašalinti įrangą?</h1><p class="muted" style="margin-bottom:20px">Įranga bus pašalinta iš katalogo ir nebebus matoma nuomininkams. Šio veiksmo atšaukti negalima.</p>
    <div class="panel" style="margin-bottom:20px"><div class="row" style="gap:12px"><?= miniatiura(reset($nuotraukos) ?: null, 52) ?><div><b><?= h($f['pavadinimas']) ?></b><div class="muted"><?= h($f['gamintojas']) ?> · <?= h($kategorijos[$f['kat_ID']]) ?> · <?= eur(kaina_is_teksto($f['kaina'])) ?> / diena</div></div></div></div>
    <div class="note <?= $kliutis ? 'warn' : 'ok' ?>" style="margin-bottom:20px"><?= h($kliutis ?? 'Įrangą galima pašalinti. Jei ji jau buvo nuomojama, buvusių rezervacijų istorija liks.') ?></div>
    <div class="row" style="flex-wrap:wrap"><a class="btn ghost" href="irangos_forma.php?id=<?= $id ?>">Palikti įrangą</a><?php if (!$kliutis): ?><button class="btn danger" name="veiksmas" value="salinti">Taip, pašalinti</button><?php endif; ?></div>
  </form>

<?php else: ?>
  <div class="pagehead"><h1 class="h1"><?= $id ? 'Redaguoti įrangą' : 'Pridėti įrangą' ?></h1><p><?= $id ? 'Šie laukai matomi nuomininkams įrangos kataloge ir įrangos puslapyje.' : 'Užpildykite laukus taip, kaip juos matys nuomininkai įrangos kataloge ir įrangos puslapyje.' ?></p></div>
  <?php if ($pazeista): ?>
    <form method="post" class="note warn" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
      <span><b>Įranga pažymėta pažeista</b> ir paslėpta kataloge. Kai ją sutvarkysite, pažymėkite „Sutvarkyta“ – ji vėl bus skelbiama, o būsimos rezervacijos, laukiančios sprendimo, vėl galios. Jei taisyti neverta – pašalinkite įrangą (apačioje).</span>
      <button class="btn sm" name="veiksmas" value="sutvarkyta">Sutvarkyta – vėl skelbti</button></form>
  <?php endif; ?>
  <?php if ($kl): ?><div class="note warn" role="alert" style="margin-bottom:20px">Patikrinkite pažymėtus laukus.</div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" novalidate><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start" class="ordergrid">
    <div>
      <div class="panel" style="margin-bottom:24px"><h3>Pagrindinė informacija</h3>
        <div class="grid2" style="gap:16px">
          <div class="field<?= err_klase($kl, 'gamintojas') ?>"><label for="f1">Gamintojas</label><input class="input" type="text" id="f1" name="gamintojas" list="gamintojai" maxlength="50" placeholder="Pvz., Sony" value="<?= h($f['gamintojas']) ?>"<?= err_attr($kl, 'gamintojas') ?>><datalist id="gamintojai"><?php foreach ($gamintojai as $g): ?><option value="<?= h($g) ?>"><?php endforeach; ?></datalist><?= err_msg($kl, 'gamintojas') ?></div>
          <div class="field<?= err_klase($kl, 'kat_ID') ?>"><label for="f2">Kategorija</label><select class="input" id="f2" name="kat_ID"<?= err_attr($kl, 'kat_ID') ?>><option value="">Pasirinkite kategoriją</option><?php foreach ($kategorijos as $k => $t): ?><option value="<?= $k ?>"<?= $k === $f['kat_ID'] ? ' selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select><?= err_msg($kl, 'kat_ID') ?></div>
        </div>
        <div class="field<?= err_klase($kl, 'pavadinimas') ?>"><label for="f3">Pavadinimas</label><input class="input" type="text" id="f3" name="pavadinimas" maxlength="100" placeholder="Pvz., Sony A7 III" value="<?= h($f['pavadinimas']) ?>"<?= err_attr($kl, 'pavadinimas') ?>><?= err_msg($kl, 'pavadinimas') ?></div>
        <div class="field<?= err_klase($kl, 'aprasymas') ?>"><label for="f4">Aprašymas</label><textarea class="input area" id="f4" name="aprasymas" rows="4" maxlength="5000" placeholder="Kam tinka įranga, kokia jos būklė"<?= err_attr($kl, 'aprasymas') ?>><?= h($f['aprasymas']) ?></textarea><?= err_msg($kl, 'aprasymas') ?></div>
      </div>

      <fieldset class="panel<?= err_klase($kl, 'spec') ?>" style="margin-bottom:24px"><legend class="h3" style="float:left;width:100%">Techninė informacija</legend>
        <div id="spec" style="clear:both">
          <?php foreach ($specEil as $n => [$k, $r]): $pv = $pavyzdziai[$n] ?? ['Savybė', 'Reikšmė']; ?>
          <div class="grid2 spec-row" style="gap:12px"><div class="field"><input class="input" type="text" name="spec_k[]" maxlength="40" value="<?= h($k) ?>" placeholder="Pvz., <?= h($pv[0]) ?>" aria-label="Savybė <?= $n + 1 ?>"<?= $n === 0 ? err_attr($kl, 'spec') : '' ?>></div><div class="field"><input class="input" type="text" name="spec_r[]" maxlength="200" value="<?= h($r) ?>" placeholder="Pvz., <?= h($pv[1]) ?>" aria-label="Reikšmė <?= $n + 1 ?>"></div><button type="button" class="spec-del" aria-label="Ištrinti <?= $n + 1 ?> eilutę" title="Ištrinti eilutę">×</button></div>
          <?php endforeach; ?>
        </div>
        <?= err_msg($kl, 'spec') ?>
        <button type="button" class="amber" data-add-row="#spec" style="background:none;border:0;cursor:pointer;font:inherit;padding:0">+ Pridėti eilutę</button>
      </fieldset>

      <fieldset class="panel<?= err_klase($kl, 'nuotraukos') ?>"><legend class="h3" style="float:left;width:100%">Nuotraukos</legend>
        <div class="photos" data-photos data-max="<?= NUOTR_MAX ?>" data-mb="<?= NUOTR_MAX_MB ?>" style="clear:both">
          <?php $nr = 0; foreach ($nuotraukos as $nid => $kel): $nr++; ?>
            <div class="ptile"><img src="<?= h($kel) ?>" alt=""><span class="ptag"><?= $nr === 1 ? 'Pagrindinė' : '' ?></span>
              <label class="pdel" title="Pašalinti / atkurti"><input type="checkbox" class="sr-only" name="salinti_nuotr[]" value="<?= $nid ?>"><span aria-hidden="true"></span><span class="sr-only">Pašalinti <?= $nr ?> nuotrauką</span></label>
              <span class="pgone">Bus pašalinta</span></div>
          <?php endforeach; ?>
          <label class="padd" for="f5"><b>+</b><span>Pridėti nuotraukų</span><small>galima kelias iš karto</small></label>
        </div>
        <div class="field" style="margin-top:12px"><input class="sr-only" type="file" id="f5" name="nuotraukos[]" multiple accept="image/jpeg,image/png,image/webp"<?= err_attr($kl, 'nuotraukos') ?>>
          <div class="hint">JPG, PNG arba WEBP, iki <?= NUOTR_MAX_MB ?> MB. Iš viso iki <?= NUOTR_MAX ?> nuotraukų, pirmoji – pagrindinė. Nuotraukas galite ir nutempti čia. Pašalinimas įsigalios paspaudus „Išsaugoti“.</div>
          <div class="hint pmsg" role="status" style="color:var(--flame)"></div><?= err_msg($kl, 'nuotraukos') ?></div>
      </fieldset>
    </div>

    <div>
      <div class="panel" style="margin-bottom:24px"><h3>Kaina ir matomumas</h3>
        <div class="field<?= err_klase($kl, 'kaina') ?>"><label for="f6">Kaina už dieną, €</label><input class="input" type="text" id="f6" name="kaina" inputmode="decimal" placeholder="0" value="<?= h($f['kaina']) ?>"<?= err_attr($kl, 'kaina') ?>><?php if ($id): ?><div class="hint">Pakeista kaina galios tik naujoms rezervacijoms.</div><?php endif; ?><?= err_msg($kl, 'kaina') ?></div>
        <label class="check"><input type="checkbox" name="matoma" value="1"<?= $f['matoma'] ? ' checked' : '' ?><?= $pazeista ? ' disabled' : '' ?>><span class="box" aria-hidden="true"></span><span><b style="font-weight:500">Skelbti kataloge</b><span class="hint" style="display:block"><?= $pazeista ? 'Pažeistos įrangos skelbti negalima – pirmiausia pažymėkite „Sutvarkyta“.' : 'Paslėptos įrangos nuomininkai nemato.' ?></span></span></label>
      </div>
      <fieldset class="panel<?= err_klase($kl, 'budai') ?>" style="margin-bottom:24px"><legend class="h3" style="float:left;width:100%">Atsiėmimas ir grąžinimas</legend>
        <div class="kv" style="clear:both"><span>Adresas</span><span><?= $adresas !== '' ? h($adresas) : '<span class="muted">nenurodytas</span>' ?></span></div>
        <div class="hint" style="margin-bottom:12px">Adresas bendras visai jūsų įrangai. <a class="amber" href="paskyra.php">Keisti paskyroje</a></div>
        <label class="check"><input type="checkbox" name="budai[]" value="<?= BUDAS_SPINTELE ?>"<?= in_array(BUDAS_SPINTELE, $f['budai'], true) ? ' checked' : '' ?><?= err_attr($kl, 'budai') ?>><span class="box" aria-hidden="true"></span>Spintelė 24/7 (PIN kodas)</label>
        <label class="check"><input type="checkbox" name="budai[]" value="<?= BUDAS_GYVAI ?>"<?= in_array(BUDAS_GYVAI, $f['budai'], true) ? ' checked' : '' ?>><span class="box" aria-hidden="true"></span>Gyvai pas savininką</label>
        <div class="hint">Grąžinimas vyksta tuo pačiu būdu. Spintelėms reikia bent vienos spintelės <a class="amber" href="paskyra.php#spinteles">paskyroje</a>.</div><?= err_msg($kl, 'budai') ?>
      </fieldset>
      <div class="panel" style="margin-bottom:24px"><h3>Paruošimas po grąžinimo</h3>
        <div class="field<?= err_klase($kl, 'paruosimo') ?>"><label for="f7">Paruošimo trukmė (val.)</label><input class="input" type="number" id="f7" name="paruosimo" min="0" max="24" value="<?= h((string)$f['paruosimo']) ?>"<?= err_attr($kl, 'paruosimo') ?>><div class="hint">Nuo 0 iki 24 val. Jei daugiau nei 0, diena po nuomos laikinai rodoma kaip užimta („Paruošimas“), kol pažymėsite „Patikrinta, paruošta“.</div><?= err_msg($kl, 'paruosimo') ?></div>
      </div>
      <div class="panel" style="margin-bottom:24px" id="nenuomojama"><h3>Prieinamumas</h3>
        <p class="muted" style="margin-bottom:14px">Kalendoriuje pažymėkite dienas, kai nenorite nuomoti (pvz., atostogos, remontas). Spustelėkite dieną arba braukite per kelias. Rezervuotų dienų keisti negalima.</p>
        <input type="hidden" name="nenuomojamos" value="<?= h(implode(',', $calNenuom)) ?>">
        <div class="cal sm" data-owner data-busy="<?= h(json_encode($calUzimta)) ?>" data-min="<?= $calNuo ?>" data-max="<?= $calIki ?>">
          <div class="calhead"><button type="button" data-prev aria-label="Ankstesnis mėnuo">‹</button><b class="display caltitle" style="font-size:16px" aria-live="polite"></b><button type="button" data-next aria-label="Kitas mėnuo">›</button></div>
          <div class="calgrid"></div>
          <div class="legend"><span><i style="background:var(--sage-dim)"></i>Nuomojama</span><span><i class="lg-off"></i>Nenuomojama</span><span><i class="lg-busy"></i>Rezervuota</span></div>
          <div class="hint calmsg" role="status" style="margin-top:10px"></div>
          <noscript><div class="note warn">Kalendoriui reikia įjungti JavaScript.</div></noscript>
        </div>
        <details style="margin-top:16px"<?= isset($kl['nuo']) || isset($kl['iki']) || $f['nuo'] !== '' || $f['iki'] !== '' ? ' open' : '' ?>><summary class="amber" style="cursor:pointer">Nuomoti tik tam tikru laikotarpiu</summary>
          <div class="grid2" style="gap:12px;margin-top:12px">
            <div class="field<?= err_klase($kl, 'nuo') ?>"><label for="f8">Pasiekiama nuo</label><input class="input" type="date" id="f8" name="nuo" value="<?= h($f['nuo']) ?>"<?= err_attr($kl, 'nuo') ?>><?= err_msg($kl, 'nuo') ?></div>
            <div class="field<?= err_klase($kl, 'iki') ?>"><label for="f9">Pasiekiama iki</label><input class="input" type="date" id="f9" name="iki" value="<?= h($f['iki']) ?>"<?= err_attr($kl, 'iki') ?>><?= err_msg($kl, 'iki') ?></div>
          </div>
          <div class="hint">Palikite tuščią, jei be apribojimų.</div>
        </details>
      </div>
      <div class="row" style="flex-wrap:wrap;gap:10px"><button class="btn" name="veiksmas" value="issaugoti"><?= $id ? 'Išsaugoti pakeitimus' : 'Pridėti įrangą' ?></button><a class="btn ghost" href="mano_iranga.php">Atšaukti</a></div>
    </div>
  </div>
  </form>

  <?php if ($id): ?>
  <div class="grid2" style="margin-top:36px;align-items:start">
    <div class="panel"><h3>Įrangos šalinimas</h3><p class="muted" style="margin-bottom:16px">Pašalinta įranga dingsta iš katalogo ir jūsų sąrašo. Pašalinti galima, kai nebėra aktyvių rezervacijų ir įranga nėra komplekte.</p><a class="btn danger" href="irangos_forma.php?id=<?= $id ?>&amp;salinti=1">Pašalinti įrangą</a></div>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
