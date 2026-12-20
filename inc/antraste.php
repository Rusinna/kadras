<?php
// Naudojimas: $pavadinimas = '...'; $aktyvus = 'katalogas'; require 'inc/antraste.php';
$v = vartotojas();
$aktyvus = $aktyvus ?? '';
$meniu = ($v && (int)$v['roles_ID'] === ROLE_SAVININKAS)
    ? ['skydelis' => ['skydelis.php', 'Skydelis'], 'mano_iranga' => ['mano_iranga.php', 'Mano įranga'],
       'mano_komplektai' => ['mano_komplektai.php', 'Mano komplektai'], 'rezervacijos' => ['rezervacijos.php', 'Rezervacijos'],
       'paskyra' => ['paskyra.php', 'Paskyra']]
    : ['katalogas' => ['katalogas.php', 'Katalogas'], 'komplektai' => ['komplektai.php', 'Komplektai'], 'duk' => ['duk.php', 'DUK']];
$pr = paimti_flash();
?><!DOCTYPE html>
<html lang="lt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>KADRAS — <?= h($pavadinimas ?? 'Fotografavimo įrangos nuoma') ?></title>
<?php foreach (['bazinis', 'kadras', 'svetaine'] as $css): ?>
<link rel="stylesheet" href="assets/<?= $css ?>.css?v=<?= @filemtime(__DIR__ . "/../assets/$css.css") ?>">
<?php endforeach; ?>
</head>
<body>
<a class="skip" href="#turinys">Pereiti prie turinio</a>
<div class="header"><div class="wrap">
  <a class="logo" href="<?= $v && (int)$v['roles_ID'] === ROLE_SAVININKAS ? 'skydelis.php' : 'index.php' ?>" aria-label="KADRAS – pradžia">KADR<span>AS</span></a>
  <nav class="nav" aria-label="Pagrindinis meniu">
    <?php foreach ($meniu as $raktas => [$url, $tekstas]): ?>
      <a href="<?= $url ?>" class="<?= $raktas === $aktyvus ? 'on' : '' ?>"<?= $raktas === $aktyvus ? ' aria-current="page"' : '' ?>><?= h($tekstas) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="hright">
    <?php if (!$v): ?>
      <a class="btn ghost sm" href="prisijungti.php">Prisijungti</a><a class="btn sm" href="registruotis.php">Registruotis</a>
    <?php elseif ((int)$v['roles_ID'] === ROLE_SAVININKAS): ?>
      <div class="who"><a class="avatar" href="paskyra.php" aria-label="Mano paskyra"><?= h(inicialai($v)) ?></a><?= h(trumpas_vardas($v)) ?><span class="muted">(savininkas)</span></div>
      <form method="post" action="atsijungti.php"><?= csrf_laukas() ?><button class="btn ghost sm" type="submit">Atsijungti</button></form>
    <?php else: ?>
      <div class="who"><a class="muted" href="paskyra.php">Mano paskyra</a><a class="avatar" href="paskyra.php" aria-label="Mano paskyra"><?= h(inicialai($v)) ?></a></div>
      <form method="post" action="atsijungti.php"><?= csrf_laukas() ?><button class="btn ghost sm" type="submit">Atsijungti</button></form>
    <?php endif; ?>
  </div>
</div></div>
<main id="turinys">
<?php if ($pr): ?>
<div class="wrap<?= $pr[1] === 'warn' ? '' : ' flash-ok' ?>" style="margin-top:20px"><div class="note <?= $pr[1] === 'warn' ? 'warn' : 'ok' ?>" role="status"><?= h($pr[0]) ?></div></div>
<?php endif; ?>
