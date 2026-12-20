<?php
// Įrangos ir komplektų paieška, filtrai ir kortelių HTML (pagrindinis puslapis, katalogas, komplektai).

const RIKIAVIMAI = ['pop' => 'Populiariausi', 'asc' => 'Pigiausi pirmi', 'desc' => 'Brangiausi pirmi', 'rate' => 'Geriausiai įvertinti'];

/** Filtrų reikšmės iš GET (neteisingos reikšmės atmetamos) */
function filtrai_is_uzklausos(): array
{
    $sk = fn($k) => array_values(array_filter(array_map('intval', (array)($_GET[$k] ?? [])), fn($x) => $x > 0));
    $kaina = fn($k) => isset($_GET[$k]) && is_numeric(str_replace(',', '.', (string)$_GET[$k])) ? max(0, (float)str_replace(',', '.', (string)$_GET[$k])) : null;
    return [
        'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
        'kat' => $sk('kat'), 'gam' => $sk('gam'), 'pask' => $sk('pask'), 'budas' => $sk('budas'),
        'min' => in_array($_GET['min'] ?? '', ['4.5', '4.0'], true) ? (float)$_GET['min'] : null,
        'nuo' => $kaina('nuo'), 'iki' => $kaina('iki'),
        'rik' => array_key_exists($_GET['rik'] ?? '', RIKIAVIMAI) ? $_GET['rik'] : 'pop',
    ];
}

function vietos(array $a): string { return implode(',', array_fill(0, count($a), '?')); }
function like(string $q): string { return '%' . addcslashes($q, '%_\\') . '%'; }

/** Bendros filtrų sąlygos išoriniam SELECT (stulpeliai: dienos_kaina, ivertinimas, uzimta, turi_b1, turi_b2) */
function bendros_salygos(array $f, array &$w, array &$p): void
{
    if ($f['nuo'] !== null) { $w[] = 't.dienos_kaina >= ?'; $p[] = $f['nuo']; }
    if ($f['iki'] !== null) { $w[] = 't.dienos_kaina <= ?'; $p[] = $f['iki']; }
    if ($f['min'] !== null) { $w[] = 't.ivertinimas >= ?'; $p[] = $f['min'] - 0.05; }
    if ($f['budas']) $w[] = '(' . implode(' OR ', array_map(fn($b) => 't.turi_b' . ($b === 1 ? 1 : 2) . ' = 1', $f['budas'])) . ')';
}
function rikiavimas(string $r, string $id): string
{
    return match ($r) { 'asc' => 't.dienos_kaina ASC', 'desc' => 't.dienos_kaina DESC', 'rate' => 't.ivertinimas DESC', default => 't.populiarumas DESC' } . ", t.$id";
}

const UZIMTA_14 = "u.diena BETWEEN CURDATE() + INTERVAL 1 DAY AND CURDATE() + INTERVAL 14 DAY";

/** Matoma įranga pagal filtrus */
function irangos_paieska(array $f = [], int $kiek = 1000): array
{
    $f += ['q' => '', 'kat' => [], 'gam' => [], 'budas' => [], 'min' => null, 'nuo' => null, 'iki' => null, 'rik' => 'pop'];
    $w = ['1=1']; $p = [];
    if ($f['q'] !== '') { $w[] = '(t.pavadinimas LIKE ? OR t.gamintojas LIKE ? OR t.kategorija LIKE ?)'; array_push($p, like($f['q']), like($f['q']), like($f['q'])); }
    if ($f['kat']) { $w[] = 't.kat_ID IN (' . vietos($f['kat']) . ')'; array_push($p, ...$f['kat']); }
    if ($f['gam']) { $w[] = 't.gam_ID IN (' . vietos($f['gam']) . ')'; array_push($p, ...$f['gam']); }
    bendros_salygos($f, $w, $p);
    $sql = "SELECT * FROM (
        SELECT i.iranga_ID, i.pavadinimas, i.dienos_kaina, i.kat_ID, i.gam_ID, g.pavadinimas AS gamintojas, k.pavadinimas AS kategorija,
          (SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = i.iranga_ID ORDER BY n.eiles_nr LIMIT 1) AS nuotrauka,
          (SELECT AVG(a.ivertinimas) FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID WHERE r.iranga_ID = i.iranga_ID) AS ivertinimas,
          (SELECT COUNT(*) FROM Rezervacijos r WHERE r.iranga_ID = i.iranga_ID AND r.busenos_ID <> " . B_ATSAUKTA . ") AS populiarumas,
          (SELECT COUNT(*) FROM Uzimtos_dienos u WHERE u.iranga_ID = i.iranga_ID AND " . UZIMTA_14 . ") AS uzimta,
          EXISTS(SELECT 1 FROM Irangos_budai b WHERE b.iranga_ID = i.iranga_ID AND b.budo_ID = 1) AS turi_b1,
          EXISTS(SELECT 1 FROM Irangos_budai b WHERE b.iranga_ID = i.iranga_ID AND b.budo_ID = 2) AS turi_b2
        FROM Iranga i JOIN Gamintojai g ON g.gam_ID = i.gam_ID JOIN Kategorijos k ON k.kat_ID = i.kat_ID
        WHERE i.matoma = 1) t
      WHERE " . implode(' AND ', $w) . ' ORDER BY ' . rikiavimas($f['rik'], 'iranga_ID') . ' LIMIT ' . $kiek;
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

/** Matomi komplektai pagal filtrus (užimta diena = užimta bent viena komplekto įranga) */
function komplektu_paieska(array $f = [], int $kiek = 1000): array
{
    $f += ['q' => '', 'pask' => [], 'kat' => [], 'budas' => [], 'min' => null, 'nuo' => null, 'iki' => null, 'rik' => 'pop'];
    $w = ['1=1']; $p = [];
    if ($f['q'] !== '') { $w[] = '(t.pavadinimas LIKE ? OR t.sudetis LIKE ?)'; array_push($p, like($f['q']), like($f['q'])); }
    if ($f['pask']) { $w[] = 't.paskirties_ID IN (' . vietos($f['pask']) . ')'; array_push($p, ...$f['pask']); }
    if ($f['kat']) {
        $w[] = 'EXISTS (SELECT 1 FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID WHERE ki.komplekto_ID = t.komplekto_ID AND i.kat_ID IN (' . vietos($f['kat']) . '))';
        array_push($p, ...$f['kat']);
    }
    bendros_salygos($f, $w, $p);
    $turi = fn(int $b) => "NOT EXISTS (SELECT 1 FROM Komplekto_iranga ki WHERE ki.komplekto_ID = k.komplekto_ID
                              AND NOT EXISTS (SELECT 1 FROM Irangos_budai b WHERE b.iranga_ID = ki.iranga_ID AND b.budo_ID = $b))";
    $sql = "SELECT * FROM (
        SELECT k.komplekto_ID, k.pavadinimas, k.dienos_kaina, k.nuotrauka, k.paskirties_ID,
          (SELECT AVG(a.ivertinimas) FROM Atsiliepimai a JOIN Rezervacijos r ON r.rezervacijos_ID = a.rezervacijos_ID WHERE r.komplekto_ID = k.komplekto_ID) AS ivertinimas,
          (SELECT COUNT(*) FROM Rezervacijos r WHERE r.komplekto_ID = k.komplekto_ID AND r.busenos_ID <> " . B_ATSAUKTA . ") AS populiarumas,
          (SELECT COUNT(DISTINCT u.diena) FROM Uzimtos_dienos u JOIN Komplekto_iranga ki ON ki.iranga_ID = u.iranga_ID
             WHERE ki.komplekto_ID = k.komplekto_ID AND " . UZIMTA_14 . ") AS uzimta,
          (SELECT GROUP_CONCAT(IF(ki.kiekis > 1, CONCAT(i.pavadinimas, ' ×', ki.kiekis), i.pavadinimas) ORDER BY i.kat_ID, i.iranga_ID SEPARATOR ', ')
             FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID WHERE ki.komplekto_ID = k.komplekto_ID) AS sudetis,
          {$turi(1)} AS turi_b1, {$turi(2)} AS turi_b2
        FROM Komplektai k WHERE k.matomas = 1) t
      WHERE " . implode(' AND ', $w) . ' ORDER BY ' . rikiavimas($f['rik'], 'komplekto_ID') . ' LIMIT ' . $kiek;
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function kortele_html(string $url, ?string $nuotrauka, string $pavadinimas, string $virsus, float|string $kaina, $ivertinimas, int $uzimta, string $apacia = ''): string
{
    [$klase, $tekstas] = uzimtumas($uzimta);
    $img = $nuotrauka ? '<img class="ph" src="' . h($nuotrauka) . '" alt="" loading="lazy" decoding="async">' : '';
    return '<a class="card" href="' . h($url) . '">'
        . '<div class="thumb' . ($img ? ' has-ph' : '') . '">' . $img . '<div class="badge"><span class="dot ' . $klase . '"></span>' . $tekstas . '</div></div>'
        . '<div class="cbody"><div class="cbrand">' . h($virsus) . '</div><div class="cname"' . ($apacia ? ' style="margin-bottom:6px"' : '') . '>' . h($pavadinimas) . '</div>'
        . ($apacia ? '<div class="muted" style="font-size:13px;margin-bottom:12px">' . h($apacia) . '</div>' : '')
        . '<div class="cfoot"><div class="price">' . eur($kaina) . '<small> / diena</small></div><div class="area">★ ' . ivert($ivertinimas) . '</div></div></div></a>';
}

/** Lietuviška daugiskaita: 1 skelbimas, 2 skelbimai, 10 skelbimų */
function daugiskaita(int $n, array $f): string
{
    $a = $n % 10; $b = $n % 100;
    return $a === 1 && $b !== 11 ? $f[0] : ($a >= 2 && ($b < 10 || $b > 20) ? $f[1] : $f[2]);
}

/** Žymimasis langelis filtrų skydelyje */
function filtro_langelis(string $vardas, string|int $reiksme, string $tekstas, array $pasirinkta, string $priedas = ''): string
{
    $on = in_array($reiksme, $pasirinkta, false);
    return '<label class="check"><input type="checkbox" name="' . $vardas . '[]" value="' . h((string)$reiksme) . '"' . ($on ? ' checked' : '') . '><span class="box"></span>' . $priedas . h($tekstas) . '</label>';
}

/** Rikiavimo skirtukai (nuorodos išlaiko kitus filtrus); jei pasirinkta filtrų – priekyje „Išvalyti filtrus“ */
function rikiavimo_skirtukai(string $aktyvus): string
{
    $filtrai = array_diff_key(array_filter($_GET, fn($x) => $x !== '' && $x !== []), ['rik' => 1, 'psl' => 1]);
    $h = $filtrai ? '<a class="btn ghost sm" href="' . h(basename($_SERVER['SCRIPT_NAME'])) . (isset($_GET['rik']) ? '?rik=' . urlencode((string)$_GET['rik']) : '') . '">Išvalyti filtrus</a>' : '';
    $h .= '<span class="muted" style="font-size:13px">Rikiuoti:</span>';
    foreach (RIKIAVIMAI as $k => $t) {
        $q = array_merge($_GET, ['rik' => $k]);
        unset($q['psl']); // pakeitus rikiavimą – vėl nuo pirmo puslapio
        $h .= '<a class="tab' . ($k === $aktyvus ? ' on' : '') . '" href="?' . h(http_build_query($q)) . '"' . ($k === $aktyvus ? ' aria-current="true"' : '') . '>' . $t . '</a>';
    }
    return $h;
}
