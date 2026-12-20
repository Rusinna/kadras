<?php
require __DIR__ . '/inc/pradzia.php';
require __DIR__ . '/inc/korteles.php';

$v = vartotojas();
if ($v && (int)$v['roles_ID'] === ROLE_SAVININKAS) nukreipti('skydelis.php');

// Kategorijos nuotrauka – pirmos matomos tos kategorijos įrangos pagrindinė nuotrauka
$kategorijos = db()->query('SELECT k.kat_ID, k.pavadinimas,
      (SELECT n.failo_kelias FROM Iranga i JOIN Irangos_nuotraukos n ON n.iranga_ID = i.iranga_ID
        WHERE i.kat_ID = k.kat_ID AND i.matoma = 1 ORDER BY i.iranga_ID, n.eiles_nr LIMIT 1) AS nuotrauka
    FROM Kategorijos k ORDER BY k.kat_ID')->fetchAll();
$iranga = irangos_paieska([], 4);
$komplektai = komplektu_paieska([], 3);

$pavadinimas = 'Pagrindinis';
$aktyvus = 'katalogas';
require __DIR__ . '/inc/antraste.php';
$ikona = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="rgba(64,61,57,0.35)" stroke-width="1.2" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1"/></svg>';
?>
<div class="wrap">
  <div class="hero" style="margin-top:28px;padding:72px 64px;border-radius:24px;position:relative;overflow:hidden">
    <img class="hero-img" src="assets/img/hero.jpg" alt="Fotostudija su apšvietimo įranga">
    <div class="hero-text" style="position:relative">
      <h1 class="h1" style="font-size:46px;max-width:700px">Išsinuomokite įrangą<br>savo kitam kadrui</h1>
      <p style="margin-top:14px;max-width:560px;font-size:17px;color:#5A564E">Fotoaparatai, objektyvai ir apšvietimas iš mūsų įrangos parko Vilniuje. Matote laisvas dienas, rezervuojate ir atsiimate pasirinktu būdu.</p>
      <div class="row" style="margin-top:28px"><a class="btn" href="katalogas.php">Peržiūrėti katalogą</a><a class="btn ghost" href="komplektai.php" style="background:#FFFFFF">Komplektai</a></div>
    </div>
  </div>

  <div class="sec" style="border:none;padding-bottom:12px">
    <h2 class="h2">Kategorijos</h2>
    <div class="catgrid" style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px">
      <?php foreach ($kategorijos as $k): ?>
        <a class="panel" href="katalogas.php?kat=<?= (int)$k['kat_ID'] ?>" style="padding:16px 20px;display:flex;align-items:center;gap:12px;background:#EDECE8;border-color:#DCDAD5;"><div class="thumb-s<?= $k['nuotrauka'] ? ' has-ph' : '' ?>"><?= $k['nuotrauka'] ? '<img class="ph" src="' . h($k['nuotrauka']) . '" alt="" loading="lazy">' : $ikona ?></div><b style="font-weight:500"><?= h($k['pavadinimas']) ?></b></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="sec" style="border:none">
    <div class="row" style="justify-content:space-between"><h2 class="h2">Įrangos katalogas</h2><a class="amber" href="katalogas.php">Rodyti visą katalogą</a></div>
    <div class="grid4">
      <?php foreach ($iranga as $i) echo kortele_html('iranga.php?id=' . $i['iranga_ID'], $i['nuotrauka'], $i['pavadinimas'], $i['gamintojas'], $i['dienos_kaina'], $i['ivertinimas'], (int)$i['uzimta']); ?>
    </div>
  </div>

  <div class="sec">
    <div class="row" style="justify-content:space-between"><h2 class="h2">Paruošti komplektai</h2><a class="amber" href="komplektai.php">Visi komplektai</a></div>
    <div class="grid3">
      <?php foreach ($komplektai as $k) echo kortele_html('komplektas.php?id=' . $k['komplekto_ID'], $k['nuotrauka'], $k['pavadinimas'], 'Komplektas', $k['dienos_kaina'], $k['ivertinimas'], (int)$k['uzimta'], $k['sudetis']); ?>
    </div>
  </div>

  <div class="sec">
    <h2 class="h2">Kaip naudotis puslapiu</h2>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:32px 28px">
      <?php foreach ([
          ['Raskite tinkamą įrangą', 'Naršykite katalogą pagal kategoriją, gamintoją ar kainą, o rezultatus išrikiuokite pagal populiarumą ar įvertinimą.'],
          ['Pasirinkite nuomos dienas', 'Kalendoriuje iškart matysite laisvas ir užimtas dienas, belieka pažymėti tinkamas.'],
          ['Rezervuokite ir pasirinkite atsiėmimo būdą', 'Rezervacija patvirtinama iškart, o savininkas apie ją sužino el. paštu.'],
          ['Palaukite, kol įranga bus paruošta', 'Savininkas paruošia įrangą iki pirmosios nuomos dienos. Kai ji bus paruošta, gausite el. laišką su atsiėmimo informacija.'],
          ['Atsiimkite ir grąžinkite', 'Įrangą atsiimate ir grąžinate tuo pačiu būdu: per spintelę su PIN kodu arba gyvai.'],
          ['Pasidalykite įspūdžiais', 'Savininkui patvirtinus grąžinimą, galėsite palikti atsiliepimą apie įrangą ir nuomą.'],
      ] as $n => [$antr, $tekst]): ?>
        <div class="row" style="align-items:flex-start;gap:16px"><div class="num"><?= $n + 1 ?></div><div><b style="font-weight:600"><?= h($antr) ?></b><div class="muted" style="font-size:14px;margin-top:2px"><?= h($tekst) ?></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/poraste.php';
