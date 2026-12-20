<?php
require __DIR__ . '/inc/pradzia.php';

if (vartotojas()) nukreipti('index.php');

$el = '';
$klaida = null;
$grizti = (string)($_GET['grizti'] ?? $_POST['grizti'] ?? '');
// Grąžinti tik į šios svetainės vidinį puslapį
// (leidžiamas ir poaplankis, pvz. /kadras/iranga.php?id=3)
if (!preg_match('#^/([A-Za-z0-9_\-]+/)*[A-Za-z0-9_\-]+\.php(\?[^\s]*)?$#', $grizti)) $grizti = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_tikrinti();
    $el = mb_substr(trim((string)($_POST['el_pastas'] ?? '')), 0, 100);
    $sl = (string)($_POST['slaptazodis'] ?? '');
    // Slaptažodžio spėliojimo ribojimas: po 5 nesėkmių per 15 min. tam el. paštui (arba 20 iš to paties IP) prisijungti laikinai negalima
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $st = db()->prepare("SELECT COALESCE(SUM(pranesimas LIKE ?), 0), COALESCE(SUM(pranesimas LIKE ?), 0) FROM Sistemos_ivykiai
        WHERE lygis = 'ISPEJIMAS' AND pranesimas LIKE 'Nepavykęs prisijungimas:%' AND ivykio_laikas > NOW() - INTERVAL 15 MINUTE");
    $st->execute(['Nepavykęs prisijungimas: ' . addcslashes($el, '%_\\') . ' | IP %', '% | IP ' . addcslashes($ip, '%_\\')]);
    [$pagalEl, $pagalIp] = array_map('intval', $st->fetch(PDO::FETCH_NUM));

    if ($el === '' || $sl === '') {
        $klaida = 'Įveskite el. paštą ir slaptažodį.';
    } elseif ($pagalEl >= 5 || $pagalIp >= 20) {
        $klaida = 'Per daug nesėkmingų bandymų. Palaukite 15 min. arba atkurkite slaptažodį.';
    } else {
        $st = db()->prepare('SELECT vartotojo_ID, slaptazodzio_hash, roles_ID FROM Vartotojai WHERE el_pastas = ?');
        $st->execute([$el]);
        $u = $st->fetch();
        // Tikrinama ir neegzistuojančiai paskyrai, kad pagal atsakymo laiką nebūtų galima sužinoti, ar paskyra yra
        $ok = password_verify($sl, $u['slaptazodzio_hash'] ?? '$2y$10$gfx/U2IShewkKql4QvPtEOD2uF1uF1Id9slkbcdr6bS7VXgw4MRoK');
        if ($u && $ok) {
            session_regenerate_id(true);
            if (!empty($_SESSION['atsijunge'])) $grizti = '';   // po atsijungimo – visada į pradžios puslapį
            unset($_SESSION['atsijunge']);
            $_SESSION['vid'] = (int)$u['vartotojo_ID'];
            ivykis('INFO', 'Prisijungė vartotojas #' . $u['vartotojo_ID']);
            nukreipti($grizti ?: ((int)$u['roles_ID'] === ROLE_SAVININKAS ? 'skydelis.php' : 'index.php'));
        }
        ivykis('ISPEJIMAS', 'Nepavykęs prisijungimas: ' . $el . ' | IP ' . $ip);
        $klaida = 'Neteisingas el. paštas arba slaptažodis.';
    }
}

$pavadinimas = 'Prisijungimas';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap" style="padding-top:60px">
  <form class="panel" method="post" novalidate style="width:420px;max-width:420px;margin:0 auto">
    <h1 class="h2" style="margin-bottom:8px">Prisijungimas</h1>
    <p class="muted" style="margin-bottom:24px">Rezervuoti ir valdyti užsakymus galima tik prisijungus.</p>
    <?php if ($klaida): ?><div class="note warn" role="alert" style="margin-bottom:18px"><?= h($klaida) ?></div><?php endif; ?>
    <?= csrf_laukas() ?>
    <input type="hidden" name="grizti" value="<?= h($grizti) ?>">
    <div class="field"><label for="f1">El. paštas</label><input class="input" type="email" id="f1" name="el_pastas" value="<?= h($el) ?>" autocomplete="username" required<?= $klaida ? '' : ' autofocus' ?>></div>
    <div class="field"><label for="f2">Slaptažodis</label><input class="input" type="password" id="f2" name="slaptazodis" autocomplete="current-password" required<?= $klaida ? ' autofocus' : '' ?>></div>
    <div style="text-align:right;margin:-4px 0 18px"><a class="amber" href="slaptazodzio_atkurimas.php" style="font-size:13px">Pamiršau slaptažodį</a></div>
    <button class="btn block" type="submit">Prisijungti</button>
    <div style="text-align:center;margin-top:18px;font-size:14px"><span class="muted">Neturite paskyros?</span> <a class="amber" href="registruotis.php">Registruotis</a></div>
  </form>
</div>
<?php require __DIR__ . '/inc/poraste.php';
