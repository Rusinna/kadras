<?php
require __DIR__ . '/inc/pradzia.php';

if (vartotojas()) nukreipti('index.php');

$d = ['vardas' => '', 'pavarde' => '', 'el_pastas' => '', 'telefonas' => '', 'savininkas' => false];
$kl = [];

/** +370 6xx xxxxx arba 86xx xxxxx → +3706xxxxxxx; netinkamas – null */
function telefonas_norm(string $t): ?string
{
    $t = preg_replace('/[\s\-()]/', '', $t);
    if (preg_match('/^8(\d{8})$/', $t, $m)) $t = '+370' . $m[1];
    return preg_match('/^\+370\d{8}$/', $t) ? $t : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    foreach (['vardas', 'pavarde', 'el_pastas', 'telefonas'] as $k) $d[$k] = trim((string)($_POST[$k] ?? ''));
    $d['savininkas'] = !empty($_POST['savininkas']);
    $sl = (string)($_POST['slaptazodis'] ?? '');

    if ($d['vardas'] === '') $kl['vardas'] = 'Įveskite vardą.';
    elseif (mb_strlen($d['vardas']) > 50) $kl['vardas'] = 'Vardas per ilgas (iki 50 simbolių).';
    if ($d['pavarde'] === '') $kl['pavarde'] = 'Įveskite pavardę.';
    elseif (mb_strlen($d['pavarde']) > 50) $kl['pavarde'] = 'Pavardė per ilga (iki 50 simbolių).';
    if (!filter_var($d['el_pastas'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['el_pastas']) > 100) {
        $kl['el_pastas'] = 'Įveskite teisingą el. pašto adresą, pvz., vardas@pastas.lt.';
    } else {
        $st = db()->prepare('SELECT 1 FROM Vartotojai WHERE el_pastas = ?');
        $st->execute([$d['el_pastas']]);
        if ($st->fetch()) $kl['el_pastas'] = 'Paskyra su šiuo el. paštu jau yra. Prisijunkite arba atkurkite slaptažodį.';
    }
    $tel = telefonas_norm($d['telefonas']);
    if (!$tel) $kl['telefonas'] = 'Įveskite Lietuvos mobiliojo telefono numerį, pvz., +370 612 34567.';
    if (mb_strlen($sl) < 8) $kl['slaptazodis'] = 'Slaptažodis turi būti bent 8 simbolių.';

    if (!$kl) {
        db()->prepare('INSERT INTO Vartotojai (vardas, pavarde, el_pastas, telefonas, slaptazodzio_hash, roles_ID) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$d['vardas'], $d['pavarde'], $d['el_pastas'], $tel, password_hash($sl, PASSWORD_DEFAULT), $d['savininkas'] ? ROLE_SAVININKAS : ROLE_NUOMININKAS]);
        $id = (int)db()->lastInsertId();
        ivykis('INFO', 'Užsiregistravo vartotojas #' . $id);
        session_regenerate_id(true);
        $_SESSION['vid'] = $id;
        flash('Paskyra sukurta. Sveiki, ' . $d['vardas'] . '!');
        nukreipti($d['savininkas'] ? 'skydelis.php' : 'index.php');
    }
}

$pavadinimas = 'Registracija';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap" style="padding-top:60px">
  <form class="panel" method="post" novalidate style="width:420px;max-width:420px;margin:0 auto">
    <?= csrf_laukas() ?>
    <h1 class="h2" style="margin-bottom:8px">Nauja paskyra</h1>
    <p class="muted" style="margin-bottom:24px">Susikurkite paskyrą, kad galėtumėte rezervuoti įrangą.</p>
    <div class="grid2" style="gap:12px">
      <div class="field<?= err_klase($kl, 'vardas') ?>"><label for="f1">Vardas</label><input class="input" type="text" id="f1" name="vardas" value="<?= h($d['vardas']) ?>" placeholder="Vardas" autocomplete="given-name" maxlength="50" required<?= err_attr($kl, 'vardas') ?>><?= err_msg($kl, 'vardas') ?></div>
      <div class="field<?= err_klase($kl, 'pavarde') ?>"><label for="f2">Pavardė</label><input class="input" type="text" id="f2" name="pavarde" value="<?= h($d['pavarde']) ?>" placeholder="Pavardė" autocomplete="family-name" maxlength="50" required<?= err_attr($kl, 'pavarde') ?>><?= err_msg($kl, 'pavarde') ?></div>
    </div>
    <div class="field<?= err_klase($kl, 'el_pastas') ?>"><label for="f3">El. paštas</label><input class="input" type="email" id="f3" name="el_pastas" value="<?= h($d['el_pastas']) ?>" placeholder="vardas@pastas.lt" autocomplete="email" maxlength="100" required<?= err_attr($kl, 'el_pastas') ?>><?= err_msg($kl, 'el_pastas') ?></div>
    <div class="field<?= err_klase($kl, 'telefonas') ?>"><label for="f4">Telefono nr.</label><input class="input" type="tel" id="f4" name="telefonas" value="<?= h($d['telefonas']) ?>" placeholder="+370 6__ _____" autocomplete="tel" required<?= err_attr($kl, 'telefonas') ?>><?= err_msg($kl, 'telefonas') ?><span class="hint">Telefono numerį matys savininkas, kai rezervuosite jo įrangą.</span></div>
    <div class="field<?= err_klase($kl, 'slaptazodis') ?>"><label for="f5">Slaptažodis</label><input class="input" type="password" id="f5" name="slaptazodis" placeholder="Bent 8 simboliai" autocomplete="new-password" minlength="8" required<?= err_attr($kl, 'slaptazodis') ?>><?= err_msg($kl, 'slaptazodis') ?></div>
    <label class="check"><input type="checkbox" name="savininkas" value="1"<?= $d['savininkas'] ? ' checked' : '' ?>><span class="box"></span>Registruojuosi kaip įrangos savininkas</label>
    <button class="btn block" type="submit" style="margin-top:18px">Sukurti paskyrą</button>
    <div style="text-align:center;margin-top:18px;font-size:14px"><span class="muted">Jau turite paskyrą?</span> <a class="amber" href="prisijungti.php">Prisijungti</a></div>
  </form>
</div>
<?php require __DIR__ . '/inc/poraste.php';
