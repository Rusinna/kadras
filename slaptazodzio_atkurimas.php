<?php
// Slaptažodžio atkūrimas: 1) el. pašto įvedimas → vienkartinė nuoroda (galioja 1 val.); 2) naujo slaptažodžio nustatymas pagal nuorodą
require __DIR__ . '/inc/pradzia.php';
if (vartotojas()) nukreipti('paskyra.php?skiltis=profilis');

const ATKURIMO_GALIOJIMAS_MIN = 60;
const ATKURIMO_LIMITAS_VAL = 3; // kiek nuorodų per valandą galima užsakyti vienai paskyrai

$zetonas = (string)($_GET['zetonas'] ?? $_POST['zetonas'] ?? '');
header('Referrer-Policy: no-referrer'); // žetonas iš adreso neturi patekti į kitas svetaines
$kl = [];
$el = '';
$issiusta = false;

/** Galiojantis atkūrimo įrašas pagal nuorodos žetoną (DB saugoma tik jo SHA-256 maiša) */
function atkurimo_irasas(string $zetonas): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $zetonas)) return null;
    $st = db()->prepare('SELECT atkurimo_ID, vartotojo_ID FROM Slaptazodzio_atkurimai WHERE zetono_hash = ? AND panaudotas = 0 AND galioja_iki > NOW()');
    $st->execute([hash('sha256', $zetonas)]);
    return $st->fetch() ?: null;
}

if ($zetonas === '') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_tikrinti();
        $el = trim((string)($_POST['el_pastas'] ?? ''));
        if (!filter_var($el, FILTER_VALIDATE_EMAIL)) $kl['el_pastas'] = 'Įveskite teisingą el. pašto adresą, pvz., vardas@pastas.lt.';
        else {
            $st = db()->prepare('SELECT vartotojo_ID FROM Vartotojai WHERE el_pastas = ?');
            $st->execute([$el]);
            if ($vid = $st->fetchColumn()) {
                // Kiek nuorodų sukurta per paskutinę valandą (sukūrimo laikas = galioja_iki − galiojimas)
                $st = db()->prepare('SELECT COUNT(*) FROM Slaptazodzio_atkurimai WHERE vartotojo_ID = ? AND galioja_iki - INTERVAL ' . ATKURIMO_GALIOJIMAS_MIN . ' MINUTE > NOW() - INTERVAL 1 HOUR');
                $st->execute([$vid]);
                if ((int)$st->fetchColumn() < ATKURIMO_LIMITAS_VAL) {
                    $z = bin2hex(random_bytes(32));
                    db()->prepare('INSERT INTO Slaptazodzio_atkurimai (vartotojo_ID, zetono_hash, galioja_iki) VALUES (?, ?, NOW() + INTERVAL ' . ATKURIMO_GALIOJIMAS_MIN . ' MINUTE)')
                        ->execute([$vid, hash('sha256', $z)]);
                    // Laiškas su nuoroda imituojamas: realiai nesiunčiamas, nuoroda įrašoma laiškų faile irankiai/laiskai.txt
                    laiskas((int)$vid, null, 7, svetaines_adresas('slaptazodzio_atkurimas.php?zetonas=' . $z));
                    ivykis('INFO', 'Slaptažodžio atkūrimo nuoroda vartotojui #' . $vid);
                } else {
                    ivykis('ISPEJIMAS', 'Per daug slaptažodžio atkūrimo užklausų vartotojui #' . $vid);
                }
            }
            // Atsakymas visada tas pats, kad nebūtų galima sužinoti, ar paskyra egzistuoja
            $issiusta = true;
        }
    }
} else {
    $ir = atkurimo_irasas($zetonas);
    if ($ir && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_tikrinti();
        $nauj = (string)($_POST['naujas'] ?? ''); $pak = (string)($_POST['pakartotas'] ?? '');
        if (mb_strlen($nauj) < 8) $kl['naujas'] = 'Slaptažodis turi būti bent 8 simbolių.';
        elseif ($nauj !== $pak) $kl['pakartotas'] = 'Slaptažodžiai nesutampa.';
        if (!$kl) {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE Vartotojai SET slaptazodzio_hash = ? WHERE vartotojo_ID = ?')->execute([password_hash($nauj, PASSWORD_DEFAULT), $ir['vartotojo_ID']]);
            // Panaudojus nuorodą, negalioja ir visos kitos to vartotojo nuorodos
            $pdo->prepare('UPDATE Slaptazodzio_atkurimai SET panaudotas = 1 WHERE vartotojo_ID = ?')->execute([$ir['vartotojo_ID']]);
            ivykis('INFO', 'Vartotojas #' . $ir['vartotojo_ID'] . ' atkūrė slaptažodį');
            $pdo->commit();
            flash('Slaptažodis pakeistas. Prisijunkite nauju slaptažodžiu.');
            nukreipti('prisijungti.php');
        }
    }
}

$pavadinimas = 'Slaptažodžio atkūrimas';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap" style="padding-top:60px">
<?php if ($zetonas === ''): ?>
  <form class="panel" method="post" novalidate style="width:420px;max-width:420px;margin:0 auto"><?= csrf_laukas() ?>
    <h1 class="h2" style="margin-bottom:8px">Atkurkite slaptažodį</h1>
    <?php if ($issiusta): ?>
      <div class="note ok" role="status" style="margin:16px 0 20px">Jei paskyra su adresu <b><?= h($el) ?></b> yra, išsiuntėme nuorodą naujam slaptažodžiui nustatyti. Nuoroda galioja <?= ATKURIMO_GALIOJIMAS_MIN ?> min. Patikrinkite el. paštą (ir šlamšto aplanką).</div>
      <a class="amber" href="prisijungti.php">Grįžti į prisijungimą</a>
    <?php else: ?>
      <p class="muted" style="margin-bottom:24px">Įveskite paskyros el. paštą. Atsiųsime nuorodą naujam slaptažodžiui nustatyti.</p>
      <div class="field<?= err_klase($kl, 'el_pastas') ?>"><label for="f1">El. paštas</label><input class="input" type="email" id="f1" name="el_pastas" value="<?= h($el) ?>" placeholder="vardas@pastas.lt" autocomplete="email" required<?= $kl ? err_attr($kl, 'el_pastas') : ' autofocus' ?>><?= err_msg($kl, 'el_pastas') ?></div>
      <button class="btn block" type="submit">Siųsti nuorodą</button>
      <div style="text-align:center;margin-top:18px;font-size:14px"><a class="amber" href="prisijungti.php">Grįžti į prisijungimą</a></div>
    <?php endif; ?>
  </form>
<?php elseif (!$ir): ?>
  <div class="panel" style="width:420px;max-width:420px;margin:0 auto">
    <h1 class="h2" style="margin-bottom:8px">Nuoroda nebegalioja</h1>
    <p class="muted" style="margin-bottom:20px">Nuoroda jau panaudota arba baigėsi jos galiojimas (<?= ATKURIMO_GALIOJIMAS_MIN ?> min.). Užsakykite naują nuorodą.</p>
    <a class="btn" href="slaptazodzio_atkurimas.php">Gauti naują nuorodą</a>
  </div>
<?php else: ?>
  <form class="panel" method="post" novalidate style="width:420px;max-width:420px;margin:0 auto"><?= csrf_laukas() ?><input type="hidden" name="zetonas" value="<?= h($zetonas) ?>">
    <h1 class="h2" style="margin-bottom:8px">Naujas slaptažodis</h1>
    <p class="muted" style="margin-bottom:24px">Sugalvokite naują slaptažodį savo paskyrai.</p>
    <div class="field<?= err_klase($kl, 'naujas') ?>"><label for="f2">Naujas slaptažodis</label><input class="input" type="password" id="f2" name="naujas" placeholder="Bent 8 simboliai" autocomplete="new-password" minlength="8" required<?= $kl ? err_attr($kl, 'naujas') : ' autofocus' ?>><?= err_msg($kl, 'naujas') ?></div>
    <div class="field<?= err_klase($kl, 'pakartotas') ?>"><label for="f3">Pakartokite slaptažodį</label><input class="input" type="password" id="f3" name="pakartotas" placeholder="Pakartokite" autocomplete="new-password" required<?= err_attr($kl, 'pakartotas') ?>><?= err_msg($kl, 'pakartotas') ?></div>
    <button class="btn block" type="submit">Išsaugoti slaptažodį</button>
  </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
