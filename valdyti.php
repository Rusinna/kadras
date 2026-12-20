<?php
// Savininko rezervacijos valdymas: paruošimas, grąžinimo priėmimas, pažeista įranga, atšaukimas
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$r = gauti_rezervacija($id);
if (!$r || (int)$r['savininko_ID'] !== $mano || (int)$r['busenos_ID'] === B_APMOKEJIMAS) { http_response_code(404); exit('Rezervacija nerasta.'); }
$b = (int)$r['busenos_ID'];
$o = $r['obj'];

const SAV_PRIEZASTYS = ['Įranga sugedo arba pažeista', 'Įranga neprieinama šiomis dienomis', 'Nuomininkas paprašė atšaukti', 'Kita priežastis'];

/** Paruošimo blokas: diena po nuomos rodoma užimta, kol savininkas patikrina įrangą (jei paruošimo trukmė > 0) */
function paruosimo_blokas(array $r): array
{
    $diena = (new DateTimeImmutable($r['data_iki']))->modify('+1 day')->format('Y-m-d');
    $vietos = implode(',', array_fill(0, count($r['obj']['irangos']), '?'));
    $st = db()->prepare("SELECT iranga_ID FROM Uzimtos_dienos WHERE diena = ? AND rezervacijos_ID IS NULL AND priezastis = 'Paruošimas' AND iranga_ID IN ($vietos)");
    $st->execute([$diena, ...$r['obj']['irangos']]);
    return [$diena, $st->fetchAll(PDO::FETCH_COLUMN)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');
    $pdo = db();
    try {
        switch ($veiksmas) {
            case 'paruosta':
                if ($b !== B_LAUKIA) throw new RuntimeException('Paruoštą galima pažymėti tik rezervaciją, kuri laukia paruošimo.');
                if (!liko_iki_pradzios($r['data_nuo'])) throw new RuntimeException('Paruošimo terminas (' . $r['data_nuo'] . ' 00:00) jau praėjo.');
                $pin = (int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE ? pin_kodas() : null;
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, paruosimo_data = NOW(), atsiemimo_pin = ? WHERE rezervacijos_ID = ? AND busenos_ID = ?')
                    ->execute([B_PARUOSTA, $pin, $id, B_LAUKIA]);
                if ($pin) uzimti_spintele($id, $mano, 'atsiemimas', isset($_POST['spintele']) ? (int)$_POST['spintele'] : null);
                laiskas((int)$r['nuomininko_ID'], $id, 5);
                $pdo->commit();
                // Atskiro pranešimo nerodome – puslapyje jau matyti „Įranga pažymėta kaip paruošta“ su spintele ir PIN kodu
                break;

            case 'grazinta':
            case 'patikrinta':
                if ($b !== B_ATSIIMTA) throw new RuntimeException('Grąžinimą galima priimti tik atsiimtai įrangai.');
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, grazinimo_data = NOW(), grazinimo_budo_ID = COALESCE(grazinimo_budo_ID, atsiemimo_budo_ID) WHERE rezervacijos_ID = ?')
                    ->execute([B_GRAZINTA, $id]);
                atlaisvinti_spintele($id);
                $diena = (new DateTimeImmutable($r['data_iki']))->modify('+1 day');
                if ($veiksmas === 'grazinta' && $diena >= new DateTimeImmutable('tomorrow')) {
                    $vietos = implode(',', array_fill(0, count($o['irangos']), '?'));
                    $st = $pdo->prepare("INSERT IGNORE INTO Uzimtos_dienos (iranga_ID, diena, rezervacijos_ID, priezastis)
                        SELECT iranga_ID, ?, NULL, 'Paruošimas' FROM Iranga WHERE paruosimo_trukme_val > 0 AND iranga_ID IN ($vietos)");
                    $st->execute([$diena->format('Y-m-d'), ...$o['irangos']]);
                }
                $pdo->commit();
                // Puslapyje matyti „Įranga grąžinta“ ir, jei reikia, „Paruošimas po grąžinimo“ – atskiro pranešimo nerodome
                break;

            case 'paruosimas_baigtas':
                [$diena, $iranga] = paruosimo_blokas($r);
                if ($iranga) {
                    $vietos = implode(',', array_fill(0, count($iranga), '?'));
                    $pdo->prepare("DELETE FROM Uzimtos_dienos WHERE diena = ? AND rezervacijos_ID IS NULL AND priezastis = 'Paruošimas' AND iranga_ID IN ($vietos)")->execute([$diena, ...$iranga]);
                }
                flash('Įranga patikrinta. Diena ' . $diena . ' vėl laisva.');
                break;

            case 'pazeista':
                if ($b !== B_ATSIIMTA) throw new RuntimeException('Pažeistą įrangą galima pažymėti priimant grąžinimą.');
                $iid = count($o['irangos']) === 1 ? $o['irangos'][0] : (int)($_POST['iranga'] ?? 0);
                if (!in_array($iid, $o['irangos'], true)) throw new RuntimeException('Pasirinkite, kuri įranga pažeista.');
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, grazinimo_data = NOW(), grazinimo_budo_ID = COALESCE(grazinimo_budo_ID, atsiemimo_budo_ID) WHERE rezervacijos_ID = ?')
                    ->execute([B_GRAZINTA, $id]);
                atlaisvinti_spintele($id);
                $n = pazymeti_pazeista($iid, $mano);
                $pdo->commit();
                flash('Grąžinimas priimtas, įranga pažymėta pažeista ir paslėpta kataloge (kartu su komplektais, kuriuose ji yra).' . ($n ? " $n " . ($n === 1 ? 'būsima rezervacija perkelta' : 'būsimos rezervacijos perkeltos') . ' į „Reikia sprendimo“.' : ''), $n ? 'warn' : 'ok');
                if ($n) nukreipti('konfliktas.php');
                break;

            case 'pasiulyti':
                if ($b !== B_SPRENDIMAS) throw new RuntimeException('Ši rezervacija jau išspręsta.');
                $alt = (int)($_POST['alternatyva'] ?? 0);
                if (!in_array($alt, array_map(fn($a) => (int)$a['iranga_ID'], alternatyvos($r)), true)) throw new RuntimeException('Pasirinkite laisvą alternatyvią įrangą.');
                if ($alt === (int)$r['siulomos_irangos_ID']) throw new RuntimeException('Ši alternatyva jau pasiūlyta.');
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE Rezervacijos SET siulomos_irangos_ID = ? WHERE rezervacijos_ID = ?')->execute([$alt, $id]);
                laiskas((int)$r['nuomininko_ID'], $id, 11);
                $pdo->commit();
                // Puslapyje matyti „Nuomininkui pasiūlyta alternatyva …“ – atskiro pranešimo nerodome
                break;

            case 'atsaukti':
                if (!in_array($b, [B_LAUKIA, B_SPRENDIMAS], true)) throw new RuntimeException($b === B_ATSAUKTA ? 'Ši rezervacija jau atšaukta.' : 'Atšaukti galima tik kol nepažymėjote, kad įranga paruošta.');
                $pr = (string)($_POST['priezastis'] ?? '');
                $sugedo = $pr === SAV_PRIEZASTYS[0];
                $iid = count($o['irangos']) === 1 ? $o['irangos'][0] : (int)($_POST['iranga'] ?? 0);
                if ($sugedo && !in_array($iid, $o['irangos'], true)) throw new RuntimeException('Pasirinkite, kuri įranga sugedo.');
                $pdo->beginTransaction();
                atsaukti_rezervacija($id, $mano, 'Savininkas atšaukė' . (in_array($pr, SAV_PRIEZASTYS, true) ? ': ' . $pr : ''));
                // Sugedusi įranga pažymima pažeista: paslepiama kataloge, kitų rezervuoti nebegalima
                $n = $sugedo ? pazymeti_pazeista($iid, $mano) : 0;
                $pdo->commit();
                if ($n) {
                    flash('Rezervacija atšaukta, įranga pažymėta pažeista. ' . $n . ' ' . ($n === 1 ? 'kita jos rezervacija perkelta' : 'kitos jos rezervacijos perkeltos') . ' į „Reikia sprendimo“.', 'warn');
                    nukreipti('konfliktas.php');
                }
                // Kitu atveju puslapyje matyti „Rezervacija atšaukta …“ – atskiro pranešimo nerodome
                break;
        }
        nukreipti('valdyti.php?id=' . $id);
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException) throw $e; // DB klaidų naudotojui nerodome
        flash($e->getMessage(), 'warn');
        nukreipti('valdyti.php?id=' . $id);
    }
}

$nuom = db()->prepare('SELECT vardas, pavarde, telefonas, el_pastas FROM Vartotojai WHERE vartotojo_ID = ?');
$nuom->execute([$r['nuomininko_ID']]);
$n = $nuom->fetch();
$nuomininkas = $n['vardas'] . ' ' . mb_substr($n['pavarde'], 0, 1) . '.';
[$zk, $zt] = busenos_zyme($b, $r);
$liko = liko_iki_pradzios($r['data_nuo']);
$rodytiAtsaukima = isset($_GET['atsaukti']) && in_array($b, [B_LAUKIA, B_SPRENDIMAS], true);

$pavadinimas = 'Rezervacija #' . rez_kodas($id);
$aktyvus = 'rezervacijos';
require __DIR__ . '/inc/antraste.php';

/** Dešinės pusės informacinis skydelis */
$info = function () use ($r, $o, $n, $nuomininkas, $id) { ?>
  <div class="panel" style="margin-bottom:24px"><h3>Rezervacija #<?= rez_kodas($id) ?></h3>
    <div class="row" style="margin-bottom:14px;gap:12px"><?= miniatiura($o['nuotrauka'], 52) ?><div><a href="<?= h($o['url']) ?>"><b><?= h($o['pavadinimas']) ?></b></a><div class="muted" style="font-size:13px">Nuomininkas: <?= h($nuomininkas) ?></div></div></div>
    <div class="kv"><span>Nuomininko tel. nr.</span><span><a href="tel:<?= h($n['telefonas']) ?>"><?= h(tel_rodymas($n['telefonas'])) ?></a></span></div>
    <div class="kv"><span>El. paštas</span><span><?= h($n['el_pastas']) ?></span></div>
    <div class="kv"><span>Dienos</span><span><?= h(datos_tekstas($r['data_nuo'], $r['data_iki'])) ?></span></div>
    <div class="kv"><span>Atsiėmimo būdas</span><span><?= h(budo_pav((int)$r['atsiemimo_budo_ID'])) ?></span></div>
    <div class="kv"><span>Grąžinimo būdas</span><span><?= h(budo_pav((int)($r['grazinimo_budo_ID'] ?: $r['atsiemimo_budo_ID']))) ?></span></div>
    <?php if ($spA = spinteles_nr($r['atsiemimo_spinteles_ID'])): ?><div class="kv"><span>Atsiėmimo spintelė</span><span>Nr. <?= h($spA) ?></span></div><?php endif; ?>
    <?php if ($spG = spinteles_nr($r['grazinimo_spinteles_ID'])): ?><div class="kv"><span>Grąžinimo spintelė</span><span>Nr. <?= h($spG) ?></span></div><?php endif; ?>
    <div class="kv"><span>Mokėjimas</span><span><?= h(mokejimo_tekstas((int)$r['mok_busena'], $r['suma'])) ?></span></div>
    <div class="kv"><span>Suma</span><span><b><?= eur($r['suma'] ?? 0) ?></b></span></div>
  </div>
<?php };
$atsaukimoSkydelis = function (bool $galima, string $tekstas) use ($id) { ?>
  <div class="panel"><h3>Atšaukti rezervaciją</h3><p class="muted" style="margin-bottom:16px"><?= h($tekstas) ?></p>
    <?php if ($galima): ?><a class="btn danger block" href="valdyti.php?id=<?= $id ?>&amp;atsaukti=1">Atšaukti rezervaciją</a>
    <?php else: ?><button class="btn off block" type="button" disabled>Atšaukti rezervaciją</button><?php endif; ?>
  </div>
<?php };
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="rezervacijos.php">Rezervacijos</a> / <b>#<?= rez_kodas($id) ?></b></div>

<?php if ($rodytiAtsaukima): ?>
  <form class="panel" method="post" style="max-width:640px;margin:16px auto 0"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
    <h1 class="h2">Atšaukti rezervaciją?</h1><p class="muted" style="margin-bottom:20px">Dienos bus atlaisvintos, o nuomininkas gaus el. laišką. Atšaukimas negrįžtamas.</p>
    <div class="panel" style="margin-bottom:20px"><div class="row" style="gap:12px;flex-wrap:wrap"><?= miniatiura($o['nuotrauka'], 52) ?><div style="flex:1"><b><?= h($o['pavadinimas']) ?> · #<?= rez_kodas($id) ?></b><div class="muted"><?= h($nuomininkas) ?> · <?= h(datos_tekstas($r['data_nuo'], $r['data_iki'], false)) ?></div></div><span class="pill <?= $zk ?>"><?= $zt ?></span></div></div>
    <div class="field"><label for="f1">Priežastis (nebūtina)</label><select class="input" id="f1" name="priezastis"><option value="">Pasirinkite priežastį</option><?php foreach (SAV_PRIEZASTYS as $p): ?><option><?= h($p) ?></option><?php endforeach; ?></select><div class="hint">Pasirinkus „<?= h(SAV_PRIEZASTYS[0]) ?>“, įranga bus pažymėta pažeista ir paslėpta kataloge, kol pažymėsite „Sutvarkyta“.</div></div>
    <?php if (count($o['irangos']) > 1): ?>
      <div class="field"><label for="f5">Jei įranga sugedo – kuri?</label><select class="input" id="f5" name="iranga"><?php $st = db()->prepare('SELECT iranga_ID, pavadinimas FROM Iranga WHERE iranga_ID IN (' . implode(',', array_map('intval', $o['irangos'])) . ')'); $st->execute(); foreach ($st->fetchAll() as $x): ?><option value="<?= $x['iranga_ID'] ?>"><?= h($x['pavadinimas']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="note warn" style="margin-bottom:20px">Atšaukti galima tik kol nepažymėjote, kad įranga paruošta.<?= (int)$r['mok_busena'] === 2 ? ' Nuomininkui bus automatiškai grąžinti pinigai (' . eur($r['suma']) . ').' : '' ?></div>
    <div class="row" style="flex-wrap:wrap"><a class="btn ghost" href="valdyti.php?id=<?= $id ?>">Palikti rezervaciją</a><button class="btn danger" name="veiksmas" value="atsaukti">Patvirtinti atšaukimą</button></div>
  </form>

<?php else: ?>
  <div class="pagehead row" style="justify-content:space-between;flex-wrap:wrap;gap:12px"><h1 class="h1"><?= match ($b) {
      B_LAUKIA => 'Paruoškite įrangą', B_PARUOSTA => 'Įranga paruošta', B_ATSIIMTA => 'Priimkite grąžintą įrangą', B_GRAZINTA => 'Nuoma užbaigta',
      B_ATSAUKTA => 'Rezervacija atšaukta', default => 'Reikia sprendimo' } ?></h1><span class="pill <?= $zk ?>"><?= $zt ?></span></div>
  <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start" class="ordergrid">
    <div>
    <?php if ($b === B_LAUKIA): ?>
      <div class="note<?= $liko ? '' : ' warn' ?>" style="margin-bottom:24px"><?= $liko ? 'Liko <b>' . h($liko) . '</b> paruošti įrangą. Pažymėkite „Paruošta“ iki <b>' . h($r['data_nuo']) . ' 00:00</b>, kitaip rezervacija bus atšaukta automatiškai, o nuomininkui grąžinti pinigai.' : 'Paruošimo terminas (' . h($r['data_nuo']) . ' 00:00) praėjo. Rezervacija bus atšaukta automatiškai.' ?></div>
      <form class="panel" method="post"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
        <h3>Paruošimo sąrašas</h3>
        <ul style="list-style:none;margin-bottom:18px">
          <?php foreach (komplekto_turinys($r) as $k => $t): ?><li><label class="check"><input type="checkbox" class="sr-only"><span class="box" aria-hidden="true"></span><?= h($t) ?></label></li><?php endforeach; ?>
          <li><label class="check"><input type="checkbox" class="sr-only"><span class="box" aria-hidden="true"></span>Patikrinta būklė, baterijos įkrautos</label></li>
          <?php if ((int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE): ?><li><label class="check"><input type="checkbox" class="sr-only"><span class="box" aria-hidden="true"></span>Įranga įdėta į spintelę</label></li><?php endif; ?>
        </ul>
        <?php $spLaisvos = (int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE ? laisvos_spinteles($mano) : null; ?>
        <?php if ($spLaisvos): ?>
          <div class="field" style="max-width:280px"><label for="f4">Į kurią spintelę įdėsite?</label><select class="input" id="f4" name="spintele"><?php foreach ($spLaisvos as $sid => $nr): ?><option value="<?= $sid ?>">Spintelė Nr. <?= h($nr) ?></option><?php endforeach; ?></select><div class="hint">Rodomos tik laisvos spintelės (<?= count($spLaisvos) ?>).</div></div>
        <?php elseif ($spLaisvos !== null): ?>
          <div class="note warn" style="margin-bottom:16px">Visos jūsų spintelės užimtos arba jų nepridėta. <a class="amber" href="paskyra.php#spinteles">Tvarkyti spinteles</a></div>
        <?php endif; ?>
        <button class="btn" name="veiksmas" value="paruosta"<?= $liko && $spLaisvos !== [] ? '' : ' disabled' ?>>Pažymėti kaip paruoštą</button>
        <div class="hint" style="margin-top:10px"><?= (int)$r['atsiemimo_budo_ID'] === BUDAS_SPINTELE ? 'Pažymėjus sistema sugeneruos spintelės PIN kodą ir išsiųs jį nuomininkui el. paštu.' : 'Pažymėjus nuomininkas gaus el. laišką, kad įrangą galima atsiimti gyvai.' ?> Po to rezervacijos atšaukti nebebus galima.</div>
      </form>

    <?php elseif ($b === B_PARUOSTA): ?>
      <div class="note ok" style="margin-bottom:24px">Įranga pažymėta kaip paruošta <?= laikas($r['paruosimo_data']) ?>. Nuomininkas gavo el. laišką.</div>
      <?php if ($r['atsiemimo_pin']): ?><div class="panel" style="margin-bottom:24px"><h3><?= ($spA = spinteles_nr($r['atsiemimo_spinteles_ID'])) ? 'Spintelė Nr. ' . h($spA) . ' · PIN kodas atsiėmimui' : 'Spintelės PIN kodas atsiėmimui' ?></h3><div class="pin" aria-label="PIN kodas <?= h(pin_rodymas($r['atsiemimo_pin'])) ?>"><?= h(pin_rodymas($r['atsiemimo_pin'])) ?></div><div class="hint" style="margin-top:10px">Nustatykite šį kodą spintelėje. Nuomininkas jį gavo el. paštu.</div></div><?php endif; ?>
      <div class="panel"><h3>Kas toliau?</h3><p class="muted">Nuomininkas atsiims įrangą nuo <?= h($r['data_nuo']) ?> ir patvirtins atsiėmimą. Grąžinti reikia iki <?= h($r['data_iki']) ?> 18:00, tada čia galėsite priimti grąžinimą.</p></div>

    <?php elseif ($b === B_ATSIIMTA): ?>
      <div class="note" style="margin-bottom:24px">Įranga atsiimta <?= laikas($r['atsiemimo_data']) ?>. Grąžinimo terminas – <b><?= h($r['data_iki']) ?> 18:00</b><?= $r['grazinimo_budo_ID'] ? ', būdas – ' . h(mb_strtolower(budo_pav((int)$r['grazinimo_budo_ID']))) . (($spG = spinteles_nr($r['grazinimo_spinteles_ID'])) ? ', spintelė Nr. ' . h($spG) : '') : '' ?>.</div>
      <form class="panel" method="post"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
        <h3>Grąžinimo patikra</h3>
        <ul style="list-style:none;margin-bottom:18px">
          <?php foreach (komplekto_turinys($r) as $t): ?><li><label class="check"><input type="checkbox" class="sr-only"><span class="box" aria-hidden="true"></span><?= h($t) ?></label></li><?php endforeach; ?>
          <li><label class="check"><input type="checkbox" class="sr-only" id="be_pazeidimu"><span class="box" aria-hidden="true"></span>Nėra matomų pažeidimų</label></li>
        </ul>
        <?php if (count($o['irangos']) > 1): ?>
          <div class="field"><label for="f2">Jei įranga pažeista, kuri?</label><select class="input" id="f2" name="iranga"><?php $st = db()->prepare('SELECT iranga_ID, pavadinimas FROM Iranga WHERE iranga_ID IN (' . implode(',', array_map('intval', $o['irangos'])) . ')'); $st->execute(); foreach ($st->fetchAll() as $x): ?><option value="<?= $x['iranga_ID'] ?>"><?= h($x['pavadinimas']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="row" style="flex-wrap:wrap;gap:10px">
          <button class="btn" name="veiksmas" value="grazinta">Pažymėti kaip grąžintą</button>
          <button class="btn ghost" name="veiksmas" value="patikrinta">Patikrinta, paruošta</button>
          <button class="btn danger" name="veiksmas" value="pazeista" data-confirm="Pažymėti įrangą pažeista? Ji bus paslėpta kataloge, o būsimos jos rezervacijos pereis į „Reikia sprendimo“." data-confirm-jei="#be_pazeidimu" data-confirm-jei-tekstas="Pažymėjote „Nėra matomų pažeidimų“. Ar tikrai įranga pažeista? Ji bus paslėpta kataloge, o būsimos jos rezervacijos pereis į „Reikia sprendimo“.">Pažymėti įrangą pažeista</button>
        </div>
        <div class="hint" style="margin-top:12px">„Pažymėti kaip grąžintą“ – kita diena laikinai rodoma užimta („Paruošimas“), jei įrangai nurodyta paruošimo trukmė. „Patikrinta, paruošta“ – įranga iš karto vėl laisva. Pažymėjus pažeistą, būsimos šios įrangos rezervacijos pereina į „Reikia sprendimo“.</div>
      </form>

    <?php elseif ($b === B_GRAZINTA): [$pDiena, $pIranga] = paruosimo_blokas($r); ?>
      <div class="note ok" style="margin-bottom:24px">Įranga grąžinta <?= laikas($r['grazinimo_data']) ?>. Nuoma užbaigta.</div>
      <?php if ($pIranga): ?>
        <form class="panel" method="post" style="margin-bottom:24px"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
          <h3>Paruošimas po grąžinimo</h3><p class="muted" style="margin-bottom:16px"><?= h($pDiena) ?> kalendoriuje rodoma kaip užimta („Paruošimas“). Patikrinę įrangą atlaisvinkite dieną.</p>
          <button class="btn" name="veiksmas" value="paruosimas_baigtas">Patikrinta, paruošta</button></form>
      <?php endif; ?>
      <div class="panel"><h3>Kita nuoma</h3><p class="muted" style="margin-bottom:16px">Peržiūrėkite kitas rezervacijas, kurias reikia paruošti.</p><a class="btn ghost" href="rezervacijos.php">Visos rezervacijos</a></div>

    <?php elseif ($b === B_ATSAUKTA): ?>
      <div class="note warn" style="margin-bottom:24px"><b>Rezervacija atšaukta <?= laikas($r['atsaukimo_data']) ?>.</b> <?= h($r['atsaukimo_priezastis'] ? $r['atsaukimo_priezastis'] . '.' : '') ?> Dienos atlaisvintos, nuomininkas gavo el. laišką.<?= str_ends_with((string)$r['atsaukimo_priezastis'], SAV_PRIEZASTYS[0]) ? ' Įranga pažymėta pažeista ir paslėpta kataloge – sutvarkę pažymėkite „Sutvarkyta“ skiltyje <a class="amber" href="mano_iranga.php?rodyti=pazeista">Mano įranga</a>.' : '' ?></div>
      <div class="panel"><h3>Kas toliau?</h3><p class="muted" style="margin-bottom:16px">Atšauktos rezervacijos atkurti negalima. Įranga vėl laisva šioms dienoms.<?= (int)$r['mok_busena'] === 4 ? ' Nuomininkui grąžinti pinigai (' . eur($r['suma']) . ').' : '' ?></p><a class="btn ghost" href="rezervacijos.php">Visos rezervacijos</a></div>

    <?php else: /* B_SPRENDIMAS */ $alt = $r['siulomos_irangos_ID'] ? objektas((int)$r['siulomos_irangos_ID'], null) : null; $alts = alternatyvos($r); ?>
      <?php if ($alt): ?>
        <div class="note" style="margin-bottom:24px">Nuomininkui pasiūlyta alternatyva <b><?= h($alt['pavadinimas']) ?></b> (<?= eur($alt['dienos_kaina']) ?> / d.<?= (float)$alt['dienos_kaina'] > (float)$r['dienos_kaina'] ? '; nuomininkas mokės savo kainą – ' . eur($r['dienos_kaina']) . ' / d.' : '' ?>). Laukiama jo atsakymo: sutikus rezervacija vėl lauks paruošimo (su nauja įranga), atsisakius – bus atšaukta, o pinigai grąžinti. Jei atsakymo nebus iki <b><?= h($r['data_nuo']) ?> 00:00</b>, rezervacija bus atšaukta automatiškai.</div>
      <?php else: ?>
        <div class="note warn" style="margin-bottom:24px"><b>Įrangos išduoti negalima<?= $r['atsaukimo_priezastis'] ? ' (' . h(mb_strtolower($r['atsaukimo_priezastis'])) . ')' : '' ?>.</b> Pasiūlykite analogišką alternatyvą arba atšaukite rezervaciją. Neišsprendus iki <b><?= h($r['data_nuo']) ?> 00:00</b>, rezervacija bus atšaukta automatiškai.</div>
      <?php endif; ?>
      <form class="panel" method="post"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
        <h3><?= $alt ? 'Keisti alternatyvą' : 'Pasiūlyti alternatyvą' ?></h3>
        <?php if ($alts): ?>
          <div class="field"><label for="f3">Alternatyvi įranga (laisva <?= h(datos_tekstas($r['data_nuo'], $r['data_iki'], false)) ?>)</label>
            <select class="input" id="f3" name="alternatyva"><?php foreach ($alts as $a): ?><option value="<?= $a['iranga_ID'] ?>"<?= (int)$a['iranga_ID'] === (int)$r['siulomos_irangos_ID'] ? ' selected' : '' ?>><?= h($a['pavadinimas']) ?> · <?= eur($a['dienos_kaina']) ?> / d.</option><?php endforeach; ?></select></div>
          <button class="btn" name="veiksmas" value="pasiulyti"><?= $alt ? 'Pakeisti alternatyvą' : 'Pasiūlyti alternatyvą' ?></button>
          <div class="hint" style="margin-top:10px">Nuomininkas gaus el. laišką ir galės sutikti arba atsisakyti. Sutikus mokama mažesnė iš dviejų kainų.</div>
        <?php else: ?>
          <p class="muted"><?= $r['komplekto_ID'] ? 'Komplektui alternatyvos pasiūlyti negalima.' : 'Šiomis dienomis nėra laisvos, kataloge skelbiamos tos pačios kategorijos jūsų įrangos su atsiėmimo būdu „' . h(budo_pav((int)$r['atsiemimo_budo_ID'])) . '“.' ?> Galite atšaukti rezervaciją.</p>
        <?php endif; ?>
      </form>
    <?php endif; ?>
    </div>

    <div>
      <?php $info(); ?>
      <?php if ($b === B_LAUKIA): $atsaukimoSkydelis(true, 'Galite atšaukti, kol nepažymėjote, kad įranga paruošta. Nuomininkui pinigai grąžinami automatiškai.');
      elseif ($b === B_SPRENDIMAS): $atsaukimoSkydelis(true, 'Jei alternatyvos pasiūlyti negalite, atšaukite rezervaciją. Nuomininkui pinigai grąžinami automatiškai.');
      elseif ($b === B_PARUOSTA): $atsaukimoSkydelis(false, 'Pažymėjus, kad įranga paruošta, rezervacijos atšaukti nebegalima.');
      elseif ($b === B_GRAZINTA): ?>
        <div class="panel"><h3>Nuomos suvestinė</h3>
          <div class="kv"><span>Atsiimta</span><span><?= laikas($r['atsiemimo_data']) ?: '–' ?></span></div>
          <div class="kv"><span>Grąžinta</span><span><?= laikas($r['grazinimo_data']) ?></span></div>
          <div class="kv"><span>Nuomos dienos</span><span><?= dienu_sk($r['data_nuo'], $r['data_iki']) ?></span></div>
          <div class="kv"><span>Pajamos</span><span><?= eur($r['suma'] ?? 0) ?></span></div>
          <?php $st = db()->prepare('SELECT ivertinimas FROM Atsiliepimai WHERE rezervacijos_ID = ?'); $st->execute([$id]); $iv = $st->fetchColumn(); ?>
          <div class="kv"><span>Atsiliepimas</span><span><?= $iv ? '<span class="star">' . zvaigzdes($iv) . '</span>' : 'dar nepaliktas' ?></span></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
