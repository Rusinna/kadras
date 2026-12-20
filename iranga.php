<?php
require __DIR__ . '/inc/pradzia.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare("SELECT i.*, g.pavadinimas AS gamintojas, k.pavadinimas AS kategorija,
      (SELECT AVG(a.ivertinimas) FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID WHERE r.iranga_ID = i.iranga_ID) AS ivertinimas,
      (SELECT COUNT(*) FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID WHERE r.iranga_ID = i.iranga_ID) AS atsiliepimu
    FROM Iranga i JOIN Gamintojai g ON g.gam_ID = i.gam_ID JOIN Kategorijos k ON k.kat_ID = i.kat_ID WHERE i.iranga_ID = ?");
$st->execute([$id]);
$i = $st->fetch();
$v = vartotojas();
// Paslėptą įrangą mato tik jos savininkas ir nuomininkai, kurie ją jau rezervavo
$galiMatyti = $i && ($i['matoma'] || ($v && (int)$v['vartotojo_ID'] === (int)$i['savininko_ID']));
if ($i && !$galiMatyti && $v) {
    $st = db()->prepare('SELECT 1 FROM Rezervacijos WHERE iranga_ID = ? AND nuomininko_ID = ? LIMIT 1');
    $st->execute([$id, $v['vartotojo_ID']]);
    $galiMatyti = (bool)$st->fetch();
}
if (!$galiMatyti) {
    http_response_code(404);
    $pavadinimas = 'Nerasta';
    require __DIR__ . '/inc/antraste.php';
    echo '<div class="wrap" style="padding:60px 0"><h1 class="h2">Įranga nerasta</h1><p class="muted" style="margin-bottom:18px">Galbūt ji pašalinta arba paslėpta.</p><a class="btn" href="katalogas.php">Grįžti į katalogą</a></div>';
    require __DIR__ . '/inc/poraste.php';
    exit;
}
$o = objektas($id, null);
$st = db()->prepare('SELECT failo_kelias FROM Irangos_nuotraukos WHERE iranga_ID = ? ORDER BY eiles_nr');
$st->execute([$id]);
$nuotraukos = $st->fetchAll(PDO::FETCH_COLUMN);
// Atsiliepimai puslapiais (po 5), kad ilgas sąrašas neištemptų puslapio
const ATSIL_PSL = 5;
$atsPsl = psl_nr('ats', max(1, (int)ceil((int)$i['atsiliepimu'] / ATSIL_PSL)));
$st = db()->prepare("SELECT a.ivertinimas, a.komentaras, a.atsiliepimo_data, v.vardas, v.pavarde
    FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID JOIN Vartotojai v ON v.vartotojo_ID = r.nuomininko_ID
    WHERE r.iranga_ID = ? ORDER BY a.atsiliepimo_data DESC, a.atsiliepimo_ID DESC LIMIT " . ATSIL_PSL . ' OFFSET ' . (($atsPsl - 1) * ATSIL_PSL));
$st->execute([$id]);
$atsiliepimai = $st->fetchAll();
$specs = array_filter(array_map(fn($e) => array_map('trim', explode(':', $e, 2)), preg_split('/\R/', (string)$i['specifikacijos'])), fn($p) => count($p) === 2);
$budai = implode(' · ', array_map(fn($b) => budo_pav($b), $o['budai']));

$pavadinimas = $i['pavadinimas'];
$aktyvus = 'katalogas';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="index.php">Pagrindinis</a> / <a class="crumb" href="katalogas.php">Katalogas</a> / <b><?= h($i['pavadinimas']) ?></b></div>
  <?php if (!$i['matoma']): ?><div class="note warn" style="margin:12px 0">Ši įranga paslėpta: nuomininkai jos nemato kataloge.</div><?php endif; ?>
  <div style="display:grid;grid-template-columns:560px 1fr;gap:48px;padding-top:16px;align-items:start" class="prodgrid">
    <div><div class="thumb prod-main<?= $nuotraukos ? ' has-ph' : '' ?>" style="height:380px"><?php if ($nuotraukos): ?><img class="ph" src="<?= h($nuotraukos[0]) ?>" alt="<?= h($i['pavadinimas']) ?>"><?php endif; ?></div></div>
    <div>
      <div class="row" style="justify-content:space-between;gap:12px;flex-wrap:wrap"><div style="font-weight:500;color:var(--text)"><?= h($i['gamintojas']) ?></div>
        <?php if ($v && (int)$v['vartotojo_ID'] === (int)$i['savininko_ID']): ?><a class="btn ghost sm" href="irangos_forma.php?id=<?= $id ?>">Redaguoti</a><?php endif; ?></div>
      <h1 class="h1" style="margin:4px 0 12px"><?= h($i['pavadinimas']) ?></h1>
      <div class="row" style="margin-bottom:18px"><span class="star" style="font-size:16px" aria-hidden="true"><?= zvaigzdes($i['ivertinimas']) ?></span><span class="muted"><?= ivert($i['ivertinimas']) ?> · <?= (int)$i['atsiliepimu'] ?> <?= ((int)$i['atsiliepimu'] % 10 === 1 && (int)$i['atsiliepimu'] % 100 !== 11) ? 'atsiliepimas' : 'atsiliepimai' ?></span></div>
      <div class="price" style="font-size:30px;margin-bottom:20px"><?= eur($i['dienos_kaina']) ?><small style="font-size:14px"> / diena</small></div>
      <p class="muted" style="margin-bottom:20px"><?= h($i['aprasymas']) ?></p>
      <div class="panel" style="padding:18px 20px;margin-bottom:20px">
        <div class="kv"><span>Savininkas</span><span><?= h($o['savininkas']) ?></span></div>
        <?php if ($o['adresas']): ?><div class="kv"><span>Adresas</span><span><?= h($o['adresas']) ?></span></div><?php endif; ?>
        <div class="kv"><span>Atsiėmimas</span><span><?= h($budai ?: '–') ?></span></div>
        <div class="kv"><span>Grąžinimas</span><span>Tuo pačiu būdu</span></div>
      </div>
      <?php if ($specs): ?>
        <h2 class="h3" style="margin-bottom:10px">Techninė informacija</h2>
        <?php foreach ($specs as [$k, $r]): ?><div class="kv"><span><?= h($k) ?></span><span><?= h($r) ?></span></div><?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php $kaina = $i['dienos_kaina']; $tipas = 'iranga'; require __DIR__ . '/inc/kalendorius.php'; ?>
  <div class="sec" id="atsiliepimai"><h2 class="h2">Atsiliepimai<?= (int)$i['atsiliepimu'] ? ' <span class="muted" style="font-size:16px;font-weight:400">(' . (int)$i['atsiliepimu'] . ')</span>' : '' ?></h2>
    <div style="max-width:760px">
      <?php if (!$atsiliepimai): ?><p class="muted">Atsiliepimų dar nėra.</p><?php endif; ?>
      <?php foreach ($atsiliepimai as $a): ?>
        <div class="faq" style="padding:18px 0"><div class="row" style="justify-content:space-between"><b style="font-size:15px;margin:0"><?= h($a['vardas'] . ' ' . mb_substr($a['pavarde'], 0, 1) . '.') ?></b><span class="muted" style="font-size:13px"><?= substr($a['atsiliepimo_data'], 0, 10) ?></span></div>
          <div class="star" style="font-size:16px;margin:4px 0" aria-label="Įvertinimas <?= (int)$a['ivertinimas'] ?> iš 5"><?= zvaigzdes($a['ivertinimas']) ?></div><p><?= h($a['komentaras']) ?></p></div>
      <?php endforeach; ?>
      <?= puslapiavimas((int)$i['atsiliepimu'], ATSIL_PSL, 'ats', 'atsiliepimai') ?>
    </div>
  </div>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
