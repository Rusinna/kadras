<?php
// Komplekto kūrimas / redagavimas / šalinimas
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_SAVININKAS);
$mano = (int)$v['vartotojo_ID'];
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$paskirtys = $pdo->query('SELECT paskirties_ID, pavadinimas FROM Paskirtys ORDER BY paskirties_ID')->fetchAll(PDO::FETCH_KEY_PAIR);
$st = $pdo->prepare('SELECT i.iranga_ID, i.pavadinimas, i.dienos_kaina, i.matoma FROM Iranga i WHERE i.savininko_ID = ? AND i.pasalinta = 0 ORDER BY i.kat_ID, i.iranga_ID');
$st->execute([$mano]);
$manoIranga = array_column($st->fetchAll(), null, 'iranga_ID');

$f = ['pavadinimas' => '', 'paskirties_ID' => 0, 'aprasymas' => '', 'iranga' => [], 'kaina' => '', 'matomas' => 1, 'nuotrauka' => null];
$kiekiai = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM Komplektai WHERE komplekto_ID = ? AND savininko_ID = ?');
    $st->execute([$id, $mano]);
    if (!$k = $st->fetch()) { http_response_code(404); exit('Komplektas nerastas.'); }
    $st = $pdo->prepare('SELECT iranga_ID, kiekis FROM Komplekto_iranga WHERE komplekto_ID = ?');
    $st->execute([$id]);
    $kiekiai = array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
    $f = ['pavadinimas' => $k['pavadinimas'], 'paskirties_ID' => (int)$k['paskirties_ID'], 'aprasymas' => $k['aprasymas'], 'iranga' => array_keys($kiekiai),
          'kaina' => str_replace('.', ',', rtrim(rtrim($k['dienos_kaina'], '0'), '.')), 'matomas' => (int)$k['matomas'], 'nuotrauka' => $k['nuotrauka']];
}
// Kol yra aktyvių rezervacijų, sudėties keisti negalima: jų užimtos dienos įrašytos konkrečiai įrangai
$aktyvios = $id ? aktyvios_rezervacijos('komplekto_ID', $id) : 0;

function komplekto_kliutis(int $id): ?string
{
    if (aktyvios_rezervacijos('komplekto_ID', $id)) return 'Šiam komplektui yra aktyvių rezervacijų, todėl jo pašalinti negalima. Galite jį paslėpti kataloge.';
    $st = db()->prepare('SELECT COUNT(*) FROM Rezervacijos WHERE komplekto_ID = ?');
    $st->execute([$id]);
    if ($st->fetchColumn()) return 'Šis komplektas jau buvo nuomojamas, todėl, kad liktų rezervacijų istorija, jo pašalinti negalima. Galite jį paslėpti kataloge.';
    return null;
}

$kl = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');
    if ($veiksmas === 'issaugoti') {
        $f['pavadinimas'] = trim((string)($_POST['pavadinimas'] ?? ''));
        $f['paskirties_ID'] = (int)($_POST['paskirties_ID'] ?? 0);
        $f['aprasymas'] = trim((string)($_POST['aprasymas'] ?? ''));
        $f['kaina'] = trim((string)($_POST['kaina'] ?? ''));
        $f['matomas'] = isset($_POST['matomas']) ? 1 : 0;
        if (!$aktyvios) $f['iranga'] = array_values(array_intersect(array_keys($manoIranga), array_map('intval', (array)($_POST['iranga'] ?? []))));
        $nf = failu_sarasas($_FILES['nuotrauka'] ?? null);
        $salintiNuotr = isset($_POST['salinti_nuotr']);

        if (mb_strlen($f['pavadinimas']) < 2 || mb_strlen($f['pavadinimas']) > 100) $kl['pavadinimas'] = 'Įveskite pavadinimą (2–100 simbolių).';
        if (!isset($paskirtys[$f['paskirties_ID']])) $kl['paskirties_ID'] = 'Pasirinkite paskirtį.';
        if (mb_strlen($f['aprasymas']) < 10 || mb_strlen($f['aprasymas']) > 5000) $kl['aprasymas'] = 'Aprašykite komplektą (10–5000 simbolių).';
        if (count($f['iranga']) < 2) $kl['iranga'] = 'Pasirinkite bent 2 savo įrangos vienetus.';
        else {
            // Komplektas atsiimamas tik tuo būdu, kurį palaiko visa jo įranga
            $vietos = implode(',', array_fill(0, count($f['iranga']), '?'));
            $st = $pdo->prepare("SELECT b.budo_ID FROM Perdavimo_budai b WHERE (SELECT COUNT(*) FROM Irangos_budai ib WHERE ib.budo_ID = b.budo_ID AND ib.iranga_ID IN ($vietos)) = ?");
            $st->execute([...$f['iranga'], count($f['iranga'])]);
            if (!$st->fetchColumn()) $kl['iranga'] = 'Pasirinktos įrangos negalima atsiimti tuo pačiu būdu (vienai – tik spintelė, kitai – tik gyvai). Pakeiskite sudėtį arba įrangos atsiėmimo būdus.';
            $pasl = array_filter($f['iranga'], fn($iid) => !$manoIranga[$iid]['matoma']);
            if ($f['matomas'] && $pasl) $kl['iranga'] = 'Komplekte yra kataloge paslėpta įranga (' . implode(', ', array_map(fn($iid) => $manoIranga[$iid]['pavadinimas'], $pasl)) . '). Paskelbkite ją, išimkite iš komplekto arba nežymėkite „Skelbti kataloge“.';
        }
        $kaina = kaina_is_teksto($f['kaina']);
        if ($kaina === null || $kaina <= 0 || $kaina > 9999) $kl['kaina'] = 'Įveskite komplekto kainą už dieną, pvz., 36.';
        if (!$kl) {
            $st = $pdo->prepare('SELECT 1 FROM Komplektai WHERE savininko_ID = ? AND pavadinimas = ? AND komplekto_ID <> ?');
            $st->execute([$mano, $f['pavadinimas'], $id]);
            if ($st->fetch()) $kl['pavadinimas'] = 'Komplektą tokiu pavadinimu jau turite.';
        }
        $nauja = null;
        if (!$kl && $nf) {
            try { $nauja = ikelti_nuotrauka($nf[0], 'komplektai'); } catch (RuntimeException $e) { $kl['nuotrauka'] = $e->getMessage(); }
        }
        if ($kl && $nf && !isset($kl['nuotrauka'])) $kl['nuotrauka'] = 'Nuotrauką pasirinkite iš naujo.';

        if (!$kl) {
            try {
                $pdo->beginTransaction();
                $nuotr = $nauja ?? ($salintiNuotr ? null : $f['nuotrauka']);
                if (!$nuotr) { // be nuotraukos – naudojama pirmos įrangos nuotrauka
                    $st = $pdo->prepare('SELECT failo_kelias FROM Irangos_nuotraukos WHERE iranga_ID = ? ORDER BY eiles_nr LIMIT 1');
                    $st->execute([$f['iranga'][0]]);
                    $nuotr = $st->fetchColumn() ?: null;
                }
                $duom = [$f['pavadinimas'], $f['aprasymas'], $kaina, $f['paskirties_ID'], $nuotr, $f['matomas']];
                $naujas = !$id;
                if ($naujas) {
                    $pdo->prepare('INSERT INTO Komplektai (pavadinimas, aprasymas, dienos_kaina, paskirties_ID, nuotrauka, matomas, savininko_ID) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([...$duom, $mano]);
                    $id = (int)$pdo->lastInsertId();
                } else {
                    $pdo->prepare('UPDATE Komplektai SET pavadinimas = ?, aprasymas = ?, dienos_kaina = ?, paskirties_ID = ?, nuotrauka = ?, matomas = ? WHERE komplekto_ID = ? AND savininko_ID = ?')->execute([...$duom, $id, $mano]);
                }
                if (!$aktyvios) {
                    $pdo->prepare('DELETE FROM Komplekto_iranga WHERE komplekto_ID = ?')->execute([$id]);
                    foreach ($f['iranga'] as $iid) $pdo->prepare('INSERT INTO Komplekto_iranga (komplekto_ID, iranga_ID, kiekis) VALUES (?, ?, ?)')->execute([$id, $iid, $kiekiai[$iid] ?? 1]);
                }
                $pdo->commit();
                if ($f['nuotrauka'] !== $nuotr) trinti_nuotrauka($f['nuotrauka']);
                ivykis('INFO', 'Savininkas #' . $mano . ($naujas ? ' sukūrė' : ' atnaujino') . ' komplektą #' . $id);
                flash($naujas ? 'Komplektas sukurtas' . ($f['matomas'] ? ' ir jau matomas kataloge.' : ' (paslėptas kataloge).') : 'Pakeitimai išsaugoti.');
                nukreipti('komplekto_forma.php?id=' . $id);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                trinti_nuotrauka($nauja);
                throw $e;
            }
        }
    } elseif ($id && $veiksmas === 'salinti') {
        if ($kliutis = komplekto_kliutis($id)) { flash($kliutis, 'warn'); nukreipti('komplekto_forma.php?id=' . $id); }
        $pdo->prepare('DELETE FROM Komplektai WHERE komplekto_ID = ? AND savininko_ID = ?')->execute([$id, $mano]);
        trinti_nuotrauka($f['nuotrauka']);
        ivykis('INFO', 'Savininkas #' . $mano . ' pašalino komplektą #' . $id);
        flash('Komplektas „' . $f['pavadinimas'] . '“ pašalintas. Jo įranga liko „Mano įranga“ sąraše.');
        nukreipti('mano_komplektai.php');
    }
}

$atskirai = array_sum(array_map(fn($iid) => (float)$manoIranga[$iid]['dienos_kaina'], array_intersect($f['iranga'], array_keys($manoIranga))));
$pavadinimas = $id ? 'Redaguoti komplektą' : 'Sukurti komplektą';
$aktyvus = 'mano_komplektai';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="mano_komplektai.php">Mano komplektai</a> / <b><?= $id ? h($f['pavadinimas']) : 'Naujas komplektas' ?></b></div>

<?php if ($id && isset($_GET['salinti'])): $kliutis = komplekto_kliutis($id); ?>
  <form class="panel" method="post" style="max-width:640px;margin:16px auto 0"><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
    <h1 class="h2">Pašalinti komplektą?</h1><p class="muted" style="margin-bottom:20px">Komplektas bus pašalintas iš katalogo ir nebebus matomas nuomininkams. Jame buvusi įranga neišsitrins ir liks „Mano įranga“ sąraše.</p>
    <div class="panel" style="margin-bottom:20px"><div class="row" style="gap:12px"><?= miniatiura($f['nuotrauka'], 52) ?><div><b><?= h($f['pavadinimas']) ?></b><div class="muted"><?= h($paskirtys[$f['paskirties_ID']]) ?> · <?= array_sum($kiekiai) ?> įrangos vnt. · <?= eur(kaina_is_teksto($f['kaina'])) ?> / diena</div></div></div></div>
    <div class="note <?= $kliutis ? 'warn' : 'ok' ?>" style="margin-bottom:20px"><?= h($kliutis ?? 'Šiam komplektui rezervacijų nėra, jį galima pašalinti.') ?></div>
    <div class="row" style="flex-wrap:wrap"><a class="btn ghost" href="komplekto_forma.php?id=<?= $id ?>">Palikti komplektą</a><?php if (!$kliutis): ?><button class="btn danger" name="veiksmas" value="salinti">Taip, pašalinti</button><?php endif; ?></div>
  </form>

<?php else: ?>
  <div class="pagehead"><h1 class="h1"><?= $id ? 'Redaguoti komplektą' : 'Sukurti komplektą' ?></h1><p>Komplektą sudarote iš savo įrangos. Nuomininkai jį matys komplektų kataloge ir galės rezervuoti vienu užsakymu.</p></div>
  <?php if ($kl): ?><div class="note warn" role="alert" style="margin-bottom:20px">Patikrinkite pažymėtus laukus.</div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" novalidate><?= csrf_laukas() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start" class="ordergrid">
    <div>
      <div class="panel" style="margin-bottom:24px"><h3>Pagrindinė informacija</h3>
        <div class="grid2" style="gap:16px">
          <div class="field<?= err_klase($kl, 'pavadinimas') ?>"><label for="f1">Pavadinimas</label><input class="input" type="text" id="f1" name="pavadinimas" maxlength="100" placeholder="Pvz., Portretų studijos komplektas" value="<?= h($f['pavadinimas']) ?>"<?= err_attr($kl, 'pavadinimas') ?>><?= err_msg($kl, 'pavadinimas') ?></div>
          <div class="field<?= err_klase($kl, 'paskirties_ID') ?>"><label for="f2">Paskirtis</label><select class="input" id="f2" name="paskirties_ID"<?= err_attr($kl, 'paskirties_ID') ?>><option value="">Pasirinkite paskirtį</option><?php foreach ($paskirtys as $k => $t): ?><option value="<?= $k ?>"<?= $k === $f['paskirties_ID'] ? ' selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select><?= err_msg($kl, 'paskirties_ID') ?></div>
        </div>
        <div class="field<?= err_klase($kl, 'aprasymas') ?>"><label for="f3">Aprašymas</label><textarea class="input area" id="f3" name="aprasymas" rows="4" maxlength="5000" placeholder="Kam skirtas komplektas ir kas jame yra"<?= err_attr($kl, 'aprasymas') ?>><?= h($f['aprasymas']) ?></textarea><?= err_msg($kl, 'aprasymas') ?></div>
      </div>

      <fieldset class="panel<?= err_klase($kl, 'iranga') ?>" data-kit><legend class="h3" style="float:left;width:100%">Įranga komplekte</legend>
        <p class="muted" style="clear:both;margin-bottom:12px">Pasirinkite bent 2 savo įrangos vienetus. Komplektą galima rezervuoti tik tomis dienomis, kai laisva visa jo įranga, ir atsiimti tik tuo būdu, kurį palaiko visa jo įranga.</p>
        <?php if ($aktyvios): ?><div class="note" style="margin-bottom:12px">Komplektas turi aktyvių rezervacijų (<?= $aktyvios ?>), todėl jo sudėties keisti negalima, kol jos nebus įvykdytos.</div><?php endif; ?>
        <?php $pirmas = true; foreach ($manoIranga as $iid => $x): ?>
          <label class="check" style="display:flex;gap:10px"><input type="checkbox" name="iranga[]" value="<?= $iid ?>" data-price="<?= h((string)$x['dienos_kaina']) ?>"<?= in_array($iid, $f['iranga'], true) ? ' checked' : '' ?><?= $aktyvios ? ' disabled' : '' ?><?= $pirmas ? err_attr($kl, 'iranga') : '' ?>><span class="box" aria-hidden="true"></span><span style="flex:1"><?= h($x['pavadinimas']) ?><?= isset($kiekiai[$iid]) && $kiekiai[$iid] > 1 ? ' ×' . $kiekiai[$iid] : '' ?><?= $x['matoma'] ? '' : ' <span class="muted">(paslėpta)</span>' ?></span><span class="muted"><?= eur($x['dienos_kaina']) ?> / d.</span></label>
        <?php $pirmas = false; endforeach; ?>
        <?= err_msg($kl, 'iranga') ?>
        <div style="margin-top:12px"><div class="kv"><span>Pasirinkta</span><span data-kit-n><?= count($f['iranga']) ?> vnt.</span></div><div class="kv"><span>Kaina atskirai</span><span data-kit-sum><?= eur($atskirai) ?> / d.</span></div></div>
      </fieldset>
    </div>

    <div>
      <div class="panel" style="margin-bottom:24px"><h3>Kaina ir matomumas</h3>
        <div class="field<?= err_klase($kl, 'kaina') ?>"><label for="f4">Komplekto kaina už dieną, €</label><input class="input" type="text" id="f4" name="kaina" inputmode="decimal" placeholder="0" value="<?= h($f['kaina']) ?>"<?= err_attr($kl, 'kaina') ?>><div class="hint">Paprastai pigiau nei visa įranga atskirai.<?= $id ? ' Pakeista kaina galios tik naujoms rezervacijoms.' : '' ?></div><?= err_msg($kl, 'kaina') ?></div>
        <label class="check"><input type="checkbox" name="matomas" value="1"<?= $f['matomas'] ? ' checked' : '' ?>><span class="box" aria-hidden="true"></span><span><b style="font-weight:500">Skelbti kataloge</b><span class="hint" style="display:block">Paslėpto komplekto nuomininkai nemato.</span></span></label>
      </div>
      <div class="panel<?= err_klase($kl, 'nuotrauka') ?>" style="margin-bottom:24px"><h3>Nuotrauka</h3>
        <?php if ($f['nuotrauka']): ?><div class="row" style="gap:12px;margin-bottom:12px"><?= miniatiura($f['nuotrauka'], 88) ?><label><input type="checkbox" name="salinti_nuotr" value="1"> Naudoti pirmos įrangos nuotrauką</label></div><?php endif; ?>
        <div class="field"><label for="f5"><?= $f['nuotrauka'] ? 'Pakeisti nuotrauką' : 'Nuotrauka (nebūtina)' ?></label><input class="input" type="file" id="f5" name="nuotrauka" accept="image/jpeg,image/png,image/webp"<?= err_attr($kl, 'nuotrauka') ?>><div class="hint">JPG, PNG arba WEBP, iki <?= NUOTR_MAX_MB ?> MB. Neįkėlus naudojama pirmos įrangos nuotrauka.</div><?= err_msg($kl, 'nuotrauka') ?></div>
      </div>
      <div class="row" style="flex-wrap:wrap;gap:10px;margin-bottom:24px"><button class="btn" name="veiksmas" value="issaugoti"><?= $id ? 'Išsaugoti pakeitimus' : 'Sukurti komplektą' ?></button><a class="btn ghost" href="mano_komplektai.php">Atšaukti</a></div>
      <?php if ($id): ?><div class="panel"><h3>Komplekto šalinimas</h3><p class="muted" style="margin-bottom:16px">Komplektą galima pašalinti, jei jis dar nebuvo nuomojamas. Įranga lieka „Mano įranga“ sąraše.</p><a class="btn danger" href="komplekto_forma.php?id=<?= $id ?>&amp;salinti=1">Pašalinti komplektą</a></div><?php endif; ?>
    </div>
  </div>
  </form>
<?php endif; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
