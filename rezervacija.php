<?php
// Nuomininko užsakymo puslapis: būsenos eiga, PIN kodai, atšaukimas, atsiėmimas, grąžinimo būdas, atsiliepimas, alternatyvos sprendimas.
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_NUOMININKAS);
$mano = (int)$v['vartotojo_ID'];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$r = gauti_rezervacija($id);
if (!$r || (int)$r['nuomininko_ID'] !== $mano) { http_response_code(404); exit('Rezervacija nerasta.'); }
$b = (int)$r['busenos_ID'];
$kl = [];
$atsil = ['ivertinimas' => 0, 'komentaras' => ''];

function siulomas(array $r): ?array
{
    return $r['siulomos_irangos_ID'] && $r['iranga_ID'] ? objektas((int)$r['siulomos_irangos_ID'], null) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');
    $pdo = db();
    try {
        switch ($veiksmas) {
            case 'atsaukti':
                if (!in_array($b, [B_APMOKEJIMAS, B_LAUKIA, B_SPRENDIMAS], true)) throw new RuntimeException(match ($b) {
                    B_ATSAUKTA => 'Ši rezervacija jau atšaukta.',
                    B_PARUOSTA => 'Savininkas jau pažymėjo, kad įranga paruošta, todėl rezervacijos atšaukti nebegalima.',
                    default => 'Įranga jau atsiimta, todėl rezervacijos atšaukti nebegalima.',
                });
                atsaukti_rezervacija($id, $mano, $b === B_SPRENDIMAS ? 'Nuomininkas atsisakė siūlomos alternatyvos' : 'Atšaukė nuomininkas');
                // Puslapyje matyti „Rezervacija atšaukta …“ ir kas bus su pinigais – atskiro pranešimo nerodome
                break;

            case 'atsiimta':
                if ($b !== B_PARUOSTA) throw new RuntimeException('Atsiėmimą galima patvirtinti tik paruoštai įrangai.');
                if ($r['data_nuo'] > date('Y-m-d')) throw new RuntimeException('Įrangą atsiimti galima nuo pirmosios nuomos dienos (' . $r['data_nuo'] . ').');
                $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, atsiemimo_data = NOW() WHERE rezervacijos_ID = ? AND busenos_ID = ?')->execute([B_ATSIIMTA, $id, B_PARUOSTA]);
                atlaisvinti_spintele($id);   // įranga paimta – spintelė vėl laisva
                break;

            case 'grazinti':
            case 'grazinimo_budas':
                // Grąžinama tuo pačiu būdu, kaip įranga buvo atsiimta
                $gb = (int)$r['atsiemimo_budo_ID'];
                if ($b !== B_ATSIIMTA || $r['grazinimo_budo_ID']) throw new RuntimeException('Grąžinimo dabar pradėti negalima.');
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE Rezervacijos SET grazinimo_budo_ID = ?, grazinimo_pin = ? WHERE rezervacijos_ID = ?')
                    ->execute([$gb, $gb === BUDAS_SPINTELE ? pin_kodas() : null, $id]);
                if ($gb === BUDAS_SPINTELE) uzimti_spintele($id, (int)$r['savininko_ID'], 'grazinimas');
                $pdo->commit();
                break;

            case 'keisti_grazinima':
                if ($b !== B_ATSIIMTA) throw new RuntimeException('Grąžinimo būdo pakeisti nebegalima.');
                $pdo->prepare('UPDATE Rezervacijos SET grazinimo_budo_ID = NULL, grazinimo_pin = NULL WHERE rezervacijos_ID = ?')->execute([$id]);
                break;

            case 'atsiliepimas':
                if ($b !== B_GRAZINTA) throw new RuntimeException('Atsiliepimą galima palikti tik grąžinus įrangą.');
                $atsil = ['ivertinimas' => (int)($_POST['ivertinimas'] ?? 0), 'komentaras' => trim((string)($_POST['komentaras'] ?? ''))];
                if ($atsil['ivertinimas'] < 1 || $atsil['ivertinimas'] > 5) $kl['ivertinimas'] = 'Pasirinkite įvertinimą nuo 1 iki 5 žvaigždučių.';
                if (mb_strlen($atsil['komentaras']) < 5) $kl['komentaras'] = 'Parašykite bent trumpą atsiliepimą (ne mažiau kaip 5 simboliai).';
                elseif (mb_strlen($atsil['komentaras']) > 2000) $kl['komentaras'] = 'Atsiliepimas per ilgas (iki 2000 simbolių).';
                if ($kl) break 1;
                try {
                    $pdo->prepare('INSERT INTO Atsiliepimai (rezervacijos_ID, ivertinimas, komentaras) VALUES (?, ?, ?)')->execute([$id, $atsil['ivertinimas'], $atsil['komentaras']]);
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    throw new RuntimeException('Atsiliepimą šiai nuomai jau palikote.');
                }
                flash('Ačiū! Atsiliepimas išsaugotas ir matomas įrangos puslapyje.');
                break;

            case 'sutinku':
                $alt = siulomas($r);
                if ($b !== B_SPRENDIMAS || !$alt || !$alt['matoma']) throw new RuntimeException('Siūlomos alternatyvos nebėra. Palaukite naujo savininko pasiūlymo arba atšaukite rezervaciją.');
                $pdo->beginTransaction();
                $pdo->prepare('SELECT iranga_ID FROM Iranga WHERE iranga_ID IN (?, ?) FOR UPDATE')->execute([$r['iranga_ID'], $alt['iranga_ID']]);
                atlaisvinti_dienas($id);
                if (uzimtos_dienos($alt['irangos'], $r['data_nuo'], $r['data_iki'])) { $pdo->rollBack(); throw new RuntimeException('Siūloma įranga šioms dienoms jau užimta. Galite atsisakyti ir atšaukti rezervaciją.'); }
                uzimti_dienas($id, $alt['irangos'], $r['data_nuo'], $r['data_iki']);
                $naujaKaina = min((float)$r['dienos_kaina'], (float)$alt['dienos_kaina']);
                $pdo->prepare('UPDATE Rezervacijos SET iranga_ID = ?, siulomos_irangos_ID = NULL, busenos_ID = ?, dienos_kaina = ?, atsaukimo_priezastis = NULL WHERE rezervacijos_ID = ?')
                    ->execute([$alt['iranga_ID'], B_LAUKIA, $naujaKaina, $id]);
                // Jei alternatyva pigesnė – skirtumas grąžinamas, o mokėjimo suma sumažinama
                $nauja = round($naujaKaina * dienu_sk($r['data_nuo'], $r['data_iki']), 2);
                $skirtumas = round((float)$r['suma'] - $nauja, 2);
                if ($skirtumas > 0) {
                    $pdo->prepare('UPDATE Mokejimai SET suma = ? WHERE rezervacijos_ID = ?')->execute([$nauja, $id]);
                    laiskas($mano, $id, 13);   // grąžintas kainų skirtumas
                }
                laiskas((int)$r['savininko_ID'], $id, 1);
                laiskas($mano, $id, 1);
                ivykis('INFO', 'Rezervacija #' . rez_kodas($id) . ': nuomininkas sutiko su alternatyva');
                $pdo->commit();
                flash('Sutikote su alternatyva „' . $alt['pavadinimas'] . '“. Rezervacija vėl laukia savininko paruošimo.' . ($skirtumas > 0 ? ' Kainų skirtumas (' . eur($skirtumas) . ') grąžintas.' : ''));
                break;
        }
        if (!$kl) nukreipti('rezervacija.php?id=' . $id);
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException) throw $e; // DB klaidų naudotojui nerodome
        flash($e->getMessage(), 'warn');
        nukreipti('rezervacija.php?id=' . $id);
    }
}

$o = $r['obj'];
[$zk, $zt] = busenos_zyme($b);
$st = db()->prepare('SELECT ivertinimas, komentaras, atsiliepimo_data FROM Atsiliepimai WHERE rezervacijos_ID = ?');
$st->execute([$id]);
$manoAtsil = $st->fetch();
$vieta = $o['adresas'] ?: '–';

/** Žingsnių juosta */
function zingsniai(int $b): string
{
    $z = [[B_LAUKIA, 'Laukiama paruošimo', 'iki nuomos pradžios'], [B_PARUOSTA, 'Paruošta', 'atsiimkite'], [B_ATSIIMTA, 'Atsiimta', 'naudojama'], [B_GRAZINTA, 'Grąžinta', 'nuoma baigta']];
    $eile = [B_APMOKEJIMAS => 0, B_LAUKIA => 1, B_PARUOSTA => 2, B_ATSIIMTA => 3, B_GRAZINTA => 4];
    if ($b === B_APMOKEJIMAS) array_unshift($z, [B_APMOKEJIMAS, 'Laukiama apmokėjimo', 'iki ' . APMOKEJIMO_LAIKAS_MIN . ' min.']);
    $dab = $eile[$b] ?? 0;
    $h = '<div class="panel" style="margin-bottom:28px"><ol class="steps" style="list-style:none">';
    foreach ($z as [$zb, $pav, $apr]) {
        $n = $eile[$zb];
        $kl = $b === B_APMOKEJIMAS ? ($zb === B_APMOKEJIMAS ? 'cur' : 'off') : ($n <= $dab ? 'on' : 'off');
        $h .= '<li class="step ' . $kl . '"' . ($n === $dab ? ' aria-current="step"' : '') . '><div class="bar"></div><b>' . $pav . '</b><span>' . $apr . '</span></li>';
    }
    return $h . '</ol></div>';
}

$pavadinimas = 'Užsakymas #' . rez_kodas($id);
require __DIR__ . '/inc/antraste.php';
$infoPapildomai = ['Vieta' => $vieta, 'Mokėjimas' => mokejimo_tekstas((int)$r['mok_busena'], $r['suma'])];
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="paskyra.php">Mano paskyra</a> / <a class="crumb" href="paskyra.php">Rezervacijos</a> / <b>#<?= rez_kodas($id) ?></b></div>
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><h1 class="h1">Užsakymas <span class="nn">#<?= rez_kodas($id) ?></span></h1><span class="pill <?= $zk ?>"><?= $zt ?></span></div>

<?php if ($b === B_SPRENDIMAS): $alt = siulomas($r); ?>
  <div class="note warn" style="margin-bottom:28px"><b>Savininkas negali išduoti rezervuotos įrangos<?= $r['atsaukimo_priezastis'] ? ' (' . h(mb_strtolower($r['atsaukimo_priezastis'])) . ')' : '' ?>.</b>
    <?= $alt
      ? 'Jis siūlo analogišką įrangą tomis pačiomis dienomis ir tuo pačiu atsiėmimo būdu, už tą pačią arba mažesnę kainą. Sutikus nuoma vyks įprastai, tik su siūloma įranga; atsisakius rezervacija atšaukiama, o pinigai grąžinami visi.'
      : 'Savininkas ieško analogiškos alternatyvos – kai ją pasiūlys, gausite el. laišką. Taip pat galite atšaukti rezervaciją dabar, pinigai bus grąžinti visi.' ?>
    Jei sprendimo nebus iki <b><?= h($r['data_nuo']) ?> 00:00</b>, rezervacija bus atšaukta automatiškai, o pinigai grąžinti.</div>
  <div class="grid2" style="margin-bottom:28px">
    <?php $nuo = $r['data_nuo']; $iki = $r['data_iki']; $kaina = $r['dienos_kaina']; $budas = null; $papildomai = []; $antraste = 'Jūsų rezervacija (nebeprieinama)'; require __DIR__ . '/inc/santrauka.php'; ?>
    <?php if ($alt): $o2 = $o; $o = $alt; $kaina = min((float)$r['dienos_kaina'], (float)$alt['dienos_kaina']); $kainaKataloge = $alt['dienos_kaina']; $antraste = 'Siūloma alternatyva'; require __DIR__ . '/inc/santrauka.php'; $o = $o2; endif; ?>
  </div>
  <div class="row" style="margin-bottom:12px;flex-wrap:wrap">
    <?php if ($alt): ?><form method="post" class="inline"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn" name="veiksmas" value="sutinku">Sutinku su alternatyva</button></form><?php endif; ?>
    <form method="post" class="inline" data-confirm="Ar tikrai atsisakyti ir atšaukti rezervaciją?"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn danger" name="veiksmas" value="atsaukti"><?= $alt ? 'Atsisakau ir atšaukiu rezervaciją' : 'Atšaukti rezervaciją' ?></button></form>
  </div>
  <div class="hint">Atsisakius rezervacija atšaukiama, o sumokėta suma (<?= eur($r['suma']) ?>) grąžinama visa. Apie sprendimą gausite el. laišką.</div>

<?php elseif ($b === B_ATSAUKTA): ?>
  <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start" class="ordergrid">
    <div>
      <?php // Nuomininkui priežastis rašoma antruoju asmeniu („Atšaukėte …“), ne kaip savininkui
        $prz = (string)$r['atsaukimo_priezastis'];
        if ((int)$r['atsaukusio_ID'] === $mano) $prz = ['Atšaukė nuomininkas prieš apmokėdamas' => 'Atšaukėte prieš apmokėdami', 'Atšaukė nuomininkas' => 'Atšaukėte jūs',
            'Nuomininkas atsisakė siūlomos alternatyvos' => 'Atsisakėte siūlomos alternatyvos'][$prz] ?? $prz; ?>
      <div class="note warn" style="margin-bottom:24px"><b>Rezervacija atšaukta <?= laikas($r['atsaukimo_data']) ?>.</b> <?= h($prz !== '' ? $prz . '.' : '') ?> Dienos atlaisvintos<?= (int)$r['mok_busena'] === 4 ? ', o savininkas gavo el. laišką' : '' ?>.</div>
      <div class="panel"><h3>Kas toliau?</h3><p class="muted" style="margin-bottom:16px"><?= (int)$r['mok_busena'] === 4 ? 'Pinigai (' . eur($r['suma']) . ') grąžinti visa suma, patvirtinimą gavote el. paštu.' : 'Pinigai nebuvo nuskaityti.' ?> Atšauktos rezervacijos atkurti negalima, bet įrangą galite rezervuoti iš naujo kitoms dienoms.</p><a class="btn ghost" href="katalogas.php">Grįžti į katalogą</a></div>
    </div>
    <div>
      <?php $nuo = $r['data_nuo']; $iki = $r['data_iki']; $kaina = $r['dienos_kaina']; $budas = $r['atsiemimo_budo_ID']; $papildomai = $infoPapildomai; $antraste = 'Užsakymo informacija'; require __DIR__ . '/inc/santrauka.php'; ?>
      <div class="panel"><h3>Norite nuomoti dar kartą?</h3><p class="muted" style="margin-bottom:16px">Pasirinkite naujas dienas įrangos puslapyje.</p><a class="btn block" href="<?= h($o['url']) ?>">Rezervuoti iš naujo</a></div>
    </div>
  </div>

<?php else: ?>
  <?= zingsniai($b) ?>
  <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start" class="ordergrid">
    <div>
    <?php if ($b === B_APMOKEJIMAS): ?>
      <div class="note" style="margin-bottom:24px">Dienos jums laikomos dar <b data-liko="<?= liko_sekundziu($r) ?>"><?= gmdate('i:s', liko_sekundziu($r)) ?></b>. Jei neapmokėsite, rezervacija bus atšaukta automatiškai, o dienos atlaisvintos.</div>
      <div class="row" style="flex-wrap:wrap"><a class="btn" href="mokejimas.php?id=<?= $id ?>">Apmokėti <?= eur($r['suma']) ?></a></div>

    <?php elseif ($b === B_LAUKIA): ?>
      <div class="note">Savininkas turi paruošti įrangą iki pirmosios nuomos dienos pradžios (<b><?= h($r['data_nuo']) ?> 00:00</b>). Jei nepažymės, rezervacija bus atšaukta automatiškai, dienos atlaisvintos, o sumokėti pinigai grąžinti visa suma. Apie bet kokį pasikeitimą gausite el. laišką.</div>

    <?php elseif ($b === B_PARUOSTA): ?>
      <?php if ((int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE): ?>
        <?php $spA = spinteles_nr($r['atsiemimo_spinteles_ID']); ?>
        <div class="note ok" style="margin-bottom:24px">Įranga paruošta. Atsiimkite iš spintelės<?= $spA ? ' <b>Nr. ' . h($spA) . '</b>' : '' ?> nuo <?= h($r['data_nuo']) ?> 8:00.</div>
        <div class="panel" style="margin-bottom:24px"><h3><?= $spA ? 'Spintelė Nr. ' . h($spA) . ' · PIN kodas atsiėmimui' : 'Spintelės PIN kodas atsiėmimui' ?></h3><div class="pin" aria-label="PIN kodas <?= h(pin_rodymas($r['atsiemimo_pin'])) ?>"><?= h(pin_rodymas($r['atsiemimo_pin'])) ?></div><div class="hint" style="margin-top:10px">Kodas taip pat išsiųstas el. paštu. Spintelė – <?= h($vieta) ?>.</div></div>
      <?php else: ?>
        <div class="note ok" style="margin-bottom:24px">Įranga paruošta. Atsiimkite gyvai adresu <?= h($vieta) ?> nuo <?= h($r['data_nuo']) ?>. Laiką suderinkite su savininku el. paštu.</div>
      <?php endif; ?>
      <?php $galimaAtsiimti = $r['data_nuo'] <= date('Y-m-d'); ?>
      <div class="panel"><h3>Atsiėmėte įrangą?</h3><p class="muted" style="margin-bottom:16px">Patikrinkite, ar komplektas pilnas, ir patvirtinkite atsiėmimą. Nuo to momento prasideda nuoma.</p>
        <form method="post" class="inline"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn" name="veiksmas" value="atsiimta"<?= $galimaAtsiimti ? '' : ' disabled' ?>>Patvirtinti atsiėmimą</button></form>
        <?php if (!$galimaAtsiimti): ?><div class="hint" style="margin-top:10px">Atsiimti ir patvirtinti galėsite nuo pirmosios nuomos dienos – <b><?= h($r['data_nuo']) ?></b>.</div><?php endif; ?></div>

    <?php elseif ($b === B_ATSIIMTA): ?>
      <?php if (!$r['grazinimo_budo_ID']): ?>
        <div class="note" style="margin-bottom:24px"><b>Įranga atsiimta <?= laikas($r['atsiemimo_data']) ?>.</b> Grąžinkite ją iki <b><?= h($r['data_iki']) ?> 18:00</b>.</div>
        <div class="panel" style="margin-bottom:24px"><h3>Komplekte turite</h3><ul style="list-style:none"><?php foreach (komplekto_turinys($r) as $t): ?><li class="check"><span class="box on" aria-hidden="true"></span><?= h($t) ?></li><?php endforeach; ?></ul></div>
        <form class="panel" method="post"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
          <h3>Grąžinimas</h3>
          <p class="muted" style="margin-bottom:16px">Įrangą grąžinsite tuo pačiu būdu, kaip atsiėmėte: <b><?= h(mb_strtolower(budo_pav((int)$r['atsiemimo_budo_ID']))) ?></b>. <?= (int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE ? 'Paspaudę gausite spintelės PIN kodą.' : 'Susitikimo laiką sutarsite su savininku.' ?></p>
          <button class="btn" name="veiksmas" value="grazinti">Noriu grąžinti įrangą</button>
          <div class="hint" style="margin-top:10px">Po grąžinimo savininkas patikrins įrangą ir pažymės, kad ji grąžinta.</div>
        </form>
      <?php else: ?>
        <div class="note ok" style="margin-bottom:24px"><b>Grąžinimo būdas patvirtintas: <?= h(mb_strtolower(budo_pav((int)$r['grazinimo_budo_ID']))) ?>.</b> <?= (int)$r['grazinimo_budo_ID'] === BUDAS_SPINTELE ? 'Įrangą palikite spintelėje' . (($spGn = spinteles_nr($r['grazinimo_spinteles_ID'])) ? ' Nr. ' . h($spGn) : '') : 'Įrangą grąžinkite gyvai' ?> iki <b><?= h($r['data_iki']) ?> 18:00</b>.</div>
        <?php if ((int)$r['grazinimo_budo_ID'] === BUDAS_SPINTELE): ?>
          <?php $spG = spinteles_nr($r['grazinimo_spinteles_ID']); ?>
          <div class="panel" style="margin-bottom:24px"><h3><?= $spG ? 'Spintelė Nr. ' . h($spG) . ' · PIN kodas grąžinimui' : 'Spintelės PIN kodas grąžinimui' ?></h3><div class="pin"><?= h(pin_rodymas($r['grazinimo_pin'])) ?></div><div class="hint" style="margin-top:10px">Kodas taip pat išsiųstas el. paštu. Spintelė – <?= h($vieta) ?>.</div></div>
        <?php endif; ?>
        <div class="panel"><h3>Kas toliau?</h3><p class="muted" style="margin-bottom:16px"><?= (int)$r['grazinimo_budo_ID'] === BUDAS_SPINTELE ? 'Įrangą palikę spintelėje, nieko daugiau daryti nereikia.' : 'Perdavę įrangą savininkui, nieko daugiau daryti nereikia.' ?> Savininkas patikrins ją ir pažymės, kad grąžinta, o jūs gausite el. laišką.</p></div>
      <?php endif; ?>

    <?php elseif ($b === B_GRAZINTA): ?>
      <div class="note ok" style="margin-bottom:24px">Savininkas patvirtino, kad įranga grąžinta <?= laikas($r['grazinimo_data']) ?>. Ačiū, kad nuomojotės!</div>
      <?php if ($manoAtsil): ?>
        <div class="panel"><h3>Jūsų atsiliepimas</h3><div class="star" style="font-size:18px;margin-bottom:6px" aria-label="Įvertinimas <?= (int)$manoAtsil['ivertinimas'] ?> iš 5"><?= zvaigzdes($manoAtsil['ivertinimas']) ?></div><p class="muted"><?= h($manoAtsil['komentaras']) ?></p><div class="hint" style="margin-top:8px"><?= substr($manoAtsil['atsiliepimo_data'], 0, 10) ?></div></div>
      <?php else: ?>
        <form class="panel" method="post" id="atsiliepimas" novalidate><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
          <h3>Kaip sekėsi nuoma?</h3><p class="muted" style="margin:-8px 0 22px">Jūsų atsiliepimas bus matomas kitiems nuomininkams įrangos puslapyje.</p>
          <fieldset class="field<?= err_klase($kl, 'ivertinimas') ?>" style="border:0"><legend style="font-size:13px;font-weight:500;margin-bottom:6px">Įvertinimas</legend>
            <div class="rate"><?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" id="z<?= $s ?>" name="ivertinimas" value="<?= $s ?>"<?= $atsil['ivertinimas'] === $s ? ' checked' : '' ?><?= $s === 5 ? err_attr($kl, 'ivertinimas') : '' ?>><label for="z<?= $s ?>" aria-label="<?= $s ?> iš 5">★</label><?php endfor; ?></div>
            <?= err_msg($kl, 'ivertinimas') ?>
          </fieldset>
          <div class="field<?= err_klase($kl, 'komentaras') ?>"><label for="f1">Jūsų atsiliepimas</label><textarea class="input area" id="f1" name="komentaras" rows="4" maxlength="2000" placeholder="Aprašykite įrangos būklę, savininko komunikaciją ir atsiėmimą"<?= err_attr($kl, 'komentaras') ?>><?= h($atsil['komentaras']) ?></textarea><?= err_msg($kl, 'komentaras') ?></div>
          <div class="row" style="margin-top:8px;flex-wrap:wrap"><button class="btn" name="veiksmas" value="atsiliepimas">Išsaugoti atsiliepimą</button><a class="btn ghost" href="paskyra.php">Vėliau</a></div>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    </div>

    <div>
      <?php $nuo = $r['data_nuo']; $iki = $r['data_iki']; $kaina = $r['dienos_kaina']; $budas = $r['atsiemimo_budo_ID']; $papildomai = $infoPapildomai; $antraste = 'Užsakymo informacija'; require __DIR__ . '/inc/santrauka.php'; ?>
      <?php if ($b === B_GRAZINTA): ?>
        <div class="panel"><h3>Nuomos suvestinė</h3><div class="kv"><span>Atsiimta</span><span><?= laikas($r['atsiemimo_data']) ?></span></div><div class="kv"><span>Grąžinta</span><span><?= laikas($r['grazinimo_data']) ?></span></div><div class="kv"><span>Nuomos dienos</span><span><?= dienu_sk($r['data_nuo'], $r['data_iki']) ?></span></div><div class="kv"><span>Iš viso</span><span><?= eur($r['suma']) ?></span></div></div>
      <?php else: $galima = in_array($b, [B_APMOKEJIMAS, B_LAUKIA], true); ?>
        <div class="panel" id="atsaukimas"><h3>Atšaukimas</h3>
          <p class="muted" style="margin-bottom:16px"><?= $galima ? 'Galite atšaukti rezervaciją, kol savininkas nepažymėjo, kad įranga paruošta.' . ($b === B_LAUKIA ? ' Sumokėta suma grąžinama automatiškai.' : '') : ($b === B_PARUOSTA ? 'Savininkas pažymėjo, kad įranga paruošta, todėl rezervacijos atšaukti nebegalima.' : 'Įranga jau atsiimta, todėl rezervacijos atšaukti nebegalima.') ?></p>
          <?php if ($galima): ?>
            <form method="post" data-confirm="Ar tikrai atšaukti rezervaciją? Dienos bus atlaisvintos<?= $b === B_LAUKIA ? ', o pinigai grąžinti' : '' ?>."><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn danger block" name="veiksmas" value="atsaukti">Atšaukti rezervaciją</button></form>
          <?php else: ?>
            <button class="btn off block" type="button" disabled>Atšaukti rezervaciją</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
