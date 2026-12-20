<?php
// Rezervacijos patvirtinimas: dienų ir atsiėmimo būdo patikra, dienų užėmimas ir mokėjimo sukūrimas.
require __DIR__ . '/inc/pradzia.php';
$v = reikia_prisijungti(ROLE_NUOMININKAS);
const DIENOS_UZIMTOS = 'Pasirinktos dienos jau užimtos (kol tvirtinote, jas rezervavo kitas nuomininkas). Pasirinkite kitas dienas.';

$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$irangaId = (int)($src['iranga'] ?? 0) ?: null;
$komplektoId = $irangaId ? null : ((int)($src['komplektas'] ?? 0) ?: null);
$o = objektas($irangaId, $komplektoId);
if (!$o || !$o['matoma']) { flash('Įranga nerasta arba nebeprieinama.', 'warn'); nukreipti('katalogas.php'); }

$nuoS = (string)($src['nuo'] ?? '');
$ikiS = (string)($src['iki'] ?? '');
$klaida = tikrinti_dienas($o, data_ok($nuoS), data_ok($ikiS));
// Tvirtinant (POST) dienas jau užėmė kitas nuomininkas
if ($klaida && $_SERVER['REQUEST_METHOD'] === 'POST' && data_ok($nuoS) && data_ok($ikiS) && uzimtos_dienos($o['irangos'], $nuoS, $ikiS)) $klaida = DIENOS_UZIMTOS;
if (!$klaida && !$o['budai']) $klaida = 'Šios įrangos šiuo metu rezervuoti negalima: savininkas nenurodė atsiėmimo būdo.';
$grizti = $o['url'] . ($nuoS && $ikiS ? '&nuo=' . urlencode($nuoS) . '&iki=' . urlencode($ikiS) : '');
if ($klaida) { flash($klaida, 'warn'); nukreipti($grizti); }

$budas = (int)($src['budas'] ?? $o['budai'][0]);
$budoKlaida = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    if (!in_array($budas, $o['budai'], true)) {
        $budoKlaida = 'Pasirinkite atsiėmimo būdą.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Užrakinama rezervuojama įranga, kad dvi rezervacijos vienu metu negautų tų pačių dienų
            $pdo->prepare('SELECT iranga_ID FROM Iranga WHERE iranga_ID IN (' . implode(',', array_fill(0, count($o['irangos']), '?')) . ') FOR UPDATE')->execute($o['irangos']);
            if (uzimtos_dienos($o['irangos'], $nuoS, $ikiS)) throw new DomainException('uzimta');
            $pdo->prepare('INSERT INTO Rezervacijos (nuomininko_ID, iranga_ID, komplekto_ID, data_nuo, data_iki, dienos_kaina, atsiemimo_budo_ID, busenos_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$v['vartotojo_ID'], $irangaId, $komplektoId, $nuoS, $ikiS, $o['dienos_kaina'], $budas, B_APMOKEJIMAS]);
            $rezId = (int)$pdo->lastInsertId();
            uzimti_dienas($rezId, $o['irangos'], $nuoS, $ikiS);
            $pdo->prepare('INSERT INTO Mokejimai (rezervacijos_ID, suma, busenos_ID) VALUES (?, ?, 1)')
                ->execute([$rezId, dienu_sk($nuoS, $ikiS) * (float)$o['dienos_kaina']]);
            $pdo->commit();
            nukreipti('mokejimas.php?id=' . $rezId);
        } catch (DomainException | PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && $e->getCode() !== '23000') throw $e;
            flash(DIENOS_UZIMTOS, 'warn');
            nukreipti($o['url']);
        }
    }
}

$pavadinimas = 'Rezervacija';
$aktyvus = $irangaId ? 'katalogas' : 'komplektai';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="<?= $irangaId ? 'katalogas.php' : 'komplektai.php' ?>"><?= $irangaId ? 'Katalogas' : 'Komplektai' ?></a> / <a class="crumb" href="<?= h($o['url']) ?>"><?= h($o['pavadinimas']) ?></a> / <b>Rezervacija</b></div>
  <div class="pagehead"><h1 class="h1">Patvirtinkite rezervaciją</h1></div>
  <form method="post" style="display:grid;grid-template-columns:1fr 400px;gap:40px;align-items:start" class="ordergrid">
    <?= csrf_laukas() ?>
    <input type="hidden" name="<?= $irangaId ? 'iranga' : 'komplektas' ?>" value="<?= (int)($irangaId ?? $komplektoId) ?>">
    <input type="hidden" name="nuo" value="<?= h($nuoS) ?>"><input type="hidden" name="iki" value="<?= h($ikiS) ?>">
    <div>
      <h2 class="h3">Nuomos dienos</h2>
      <div class="panel" style="padding:18px 22px;margin-bottom:28px;display:flex;justify-content:space-between;align-items:center;gap:12px">
        <div><div class="muted" style="font-size:13px">Pasirinkta kalendoriuje</div><div class="display" style="font-size:20px;margin-top:2px"><?= h(datos_tekstas($nuoS, $ikiS)) ?></div></div>
        <a class="amber" href="<?= h($grizti) ?>">Keisti dienas</a>
      </div>
      <fieldset style="border:0" class="field<?= $budoKlaida ? ' err' : '' ?>">
        <legend class="h3">Kaip atsiimsite įrangą?</legend>
        <?php foreach ($o['budai'] as $b): ?>
          <label class="panel opt"><input type="radio" name="budas" value="<?= $b ?>"<?= $b === $budas ? ' checked' : '' ?>><span class="radio" style="display:inline-block;vertical-align:top;margin:3px 12px 0 0"></span><span style="display:inline-block"><b style="font-weight:500"><?= budo_pav($b, true) ?></b><span class="muted" style="font-size:13px;display:block"><?= $b === BUDAS_SPINTELE ? 'Gausite PIN kodą, kai savininkas pažymės, kad įranga paruošta.' : 'Adresą ir laiką matysite po rezervacijos patvirtinimo.' ?></span></span></label>
        <?php endforeach; ?>
        <?php if ($budoKlaida): ?><div class="errmsg"><?= h($budoKlaida) ?></div><?php endif; ?>
      </fieldset>
      <div class="note" style="margin-top:8px">Įrangą grąžinsite tuo pačiu būdu, kokį pasirinksite atsiėmimui. Rezervuoti galima ne vėliau kaip likus 24 val. iki pirmosios nuomos dienos. Rezervaciją galima atšaukti, kol savininkas nepažymėjo, kad įranga paruošta; sumokėti pinigai grąžinami visa suma.</div>
    </div>
    <div>
      <?php $nuo = $nuoS; $iki = $ikiS; $kaina = $o['dienos_kaina']; $budas = null; $papildomai = []; require __DIR__ . '/inc/santrauka.php'; ?>
      <button class="btn block" type="submit">Patvirtinti rezervaciją</button>
      <div class="hint" style="margin-top:10px">Toliau apmokėsite internetu. Pasirinktas dienas jums laikysime <?= APMOKEJIMO_LAIKAS_MIN ?> min.</div>
    </div>
  </form>
</div>
<?php require __DIR__ . '/inc/poraste.php';
