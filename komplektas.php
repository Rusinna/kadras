<?php
require __DIR__ . '/inc/pradzia.php';

$id = (int)($_GET['id'] ?? 0);
$o = objektas(null, $id);
$v = vartotojas();
if (!$o || (!$o['matoma'] && (!$v || (int)$v['vartotojo_ID'] !== (int)$o['savininko_ID']))) {
    http_response_code(404);
    $pavadinimas = 'Nerasta';
    require __DIR__ . '/inc/antraste.php';
    echo '<div class="wrap" style="padding:60px 0"><h1 class="h2">Komplektas nerastas</h1><p class="muted" style="margin-bottom:18px">Galbūt jis pašalintas arba paslėptas.</p><a class="btn" href="komplektai.php">Grįžti į komplektus</a></div>';
    require __DIR__ . '/inc/poraste.php';
    exit;
}
$st = db()->prepare('SELECT aprasymas FROM Komplektai WHERE komplekto_ID = ?');
$st->execute([$id]);
$aprasymas = $st->fetchColumn();
$st = db()->prepare("SELECT i.iranga_ID, i.pavadinimas, i.dienos_kaina, i.matoma, ki.kiekis, g.pavadinimas AS gamintojas,
      (SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = i.iranga_ID ORDER BY n.eiles_nr LIMIT 1) AS nuotrauka,
      (SELECT COUNT(*) FROM Uzimtos_dienos u WHERE u.iranga_ID = i.iranga_ID AND u.diena BETWEEN CURDATE() + INTERVAL 1 DAY AND CURDATE() + INTERVAL 14 DAY) AS uzimta
    FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID JOIN Gamintojai g ON g.gam_ID = i.gam_ID
    WHERE ki.komplekto_ID = ? ORDER BY i.kat_ID, i.iranga_ID");
$st->execute([$id]);
$sudetis = $st->fetchAll();
$atskirai = array_sum(array_map(fn($x) => $x['dienos_kaina'] * $x['kiekis'], $sudetis));
$budai = implode(' arba ', array_map(fn($b) => mb_strtolower(budo_pav($b)), $o['budai']));
$pilnaSpalva = ['' => 'ready', 'partial' => 'wait', 'busy' => 'cancel'];

$pavadinimas = $o['pavadinimas'];
$aktyvus = 'komplektai';
$skydelioVirsus = '<div class="muted" style="font-size:13px">Komplekto kaina</div><div class="price" style="font-size:30px;margin:4px 0 4px">' . eur($o['dienos_kaina']) . '<small style="font-size:14px"> / diena</small></div>'
    . '<div class="muted" style="font-size:13px;margin-bottom:20px">Savininkas: ' . h($o['savininkas']) . ' · atskirai ' . eur($atskirai) . ' / d.</div>';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="crumbs"><a class="crumb" href="index.php">Pagrindinis</a> / <a class="crumb" href="komplektai.php">Komplektai</a> / <b><?= h($o['pavadinimas']) ?></b></div>
  <?php if (!$o['matoma']): ?><div class="note warn" style="margin:12px 0">Šis komplektas paslėptas: nuomininkai jo nemato.</div><?php endif; ?>
  <div style="padding-top:16px">
    <div class="row" style="justify-content:space-between;gap:12px;flex-wrap:wrap"><h1 class="h1"><?= h($o['pavadinimas']) ?></h1>
      <?php if ($v && (int)$v['vartotojo_ID'] === (int)$o['savininko_ID']): ?><a class="btn ghost sm" href="komplekto_forma.php?id=<?= $id ?>">Redaguoti</a><?php endif; ?></div>
    <p class="muted" style="margin:10px 0 18px;max-width:720px"><?= h($aprasymas) ?></p>
    <div class="row" style="gap:24px;flex-wrap:wrap;margin-bottom:24px;font-size:14px">
      <span><span class="muted">Atsiėmimas:</span> <?= h(ucfirst($budai ?: '–')) ?></span>
      <?php if ($o['adresas']): ?><span><span class="muted">Adresas:</span> <?= h($o['adresas']) ?></span><?php endif; ?>
      <span><span class="muted">Atšaukimas:</span> iki „paruošta“, pinigai grąžinami</span>
    </div>
    <h2 class="h3">Komplekto sudėtis</h2>
    <div class="table cardtable">
      <div class="tr th"><div class="c1">Įranga</div><div class="c3">Gamintojas</div><div class="c4">Užimtumas</div><div class="c5">Kaina</div></div>
      <?php foreach ($sudetis as $x): [$uk, $ut] = uzimtumas((int)$x['uzimta']); ?>
        <a class="tr has-thumb" href="iranga.php?id=<?= (int)$x['iranga_ID'] ?>" data-item>
          <div class="row c1"<?= td('title') ?>><div class="thumb-s<?= $x['nuotrauka'] ? ' has-ph' : '' ?>" style="width:44px;height:44px;position:relative;overflow:hidden"><?php if ($x['nuotrauka']): ?><img class="ph" src="<?= h($x['nuotrauka']) ?>" alt=""><?php endif; ?></div><b style="font-weight:500"><?= h($x['pavadinimas']) ?><?= (int)$x['kiekis'] > 1 ? ' ×' . (int)$x['kiekis'] : '' ?></b></div>
          <div class="c3 muted"<?= td('meta') ?>><?= h($x['gamintojas']) ?></div>
          <div class="c4"<?= td('side') ?>><span class="pill <?= $pilnaSpalva[$uk] ?>"><?= $ut ?></span></div>
          <div class="c5 price"<?= td('meta') ?>><?= eur($x['dienos_kaina']) ?><small> / diena</small> <span aria-hidden="true">›</span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php $kaina = $o['dienos_kaina']; $tipas = 'komplektas'; require __DIR__ . '/inc/kalendorius.php'; ?>
</div>
<script src="assets/svetaine.js?v=<?= @filemtime(__DIR__ . '/assets/svetaine.js') ?>"></script>
<?php require __DIR__ . '/inc/poraste.php';
