<?php
// Rezervacijų verslo taisyklės (naudojama puslapiuose ir vėliau automatinių užduočių skripte).

const HORIZONTAS_DIENU = 180;      // kiek dienų į priekį galima rezervuoti
const APMOKEJIMO_LAIKAS_MIN = 15;  // kiek minučių laikomos dienos neapmokėjus

const LT_MENESIAI = ['sausis', 'vasaris', 'kovas', 'balandis', 'gegužė', 'birželis', 'liepa', 'rugpjūtis', 'rugsėjis', 'spalis', 'lapkritis', 'gruodis'];

/** Ankstyviausia leidžiama nuomos pradžia: iki pirmosios dienos 00:00 turi likti ne mažiau kaip 24 val. */
function min_pradzia(): DateTimeImmutable
{
    $t = new DateTimeImmutable('+24 hours');
    $d = $t->setTime(0, 0);
    return $d < $t ? $d->modify('+1 day') : $d;
}
function max_pabaiga(): DateTimeImmutable { return (new DateTimeImmutable('today'))->modify('+' . HORIZONTAS_DIENU . ' days'); }

function data_ok(string $s): ?DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $d : null;
}
function dienu_sk(string $nuo, string $iki): int { return (new DateTimeImmutable($nuo))->diff(new DateTimeImmutable($iki))->days + 1; }
function datos_tekstas(string $nuo, string $iki, bool $suDienomis = true): string
{
    $t = $nuo === $iki ? $nuo : "$nuo – $iki";
    return $suDienomis ? $t . ' (' . dienu_sk($nuo, $iki) . ' d.)' : $t;
}
/** Trumpas intervalas lentelėms: „2026-12-03 – 12-05“ */
function datos_trumpai(string $nuo, string $iki): string
{
    if ($nuo === $iki) return $nuo;
    return $nuo . ' – ' . (substr($nuo, 0, 4) === substr($iki, 0, 4) ? substr($iki, 5) : $iki);
}
function laikas(?string $dt): string { return $dt ? substr($dt, 0, 16) : ''; }
function rez_kodas(int $id): string { return 'KD-' . (1000 + $id); }

function budo_pav(?int $id, bool $ilgas = false): string
{
    return match ($id) {
        BUDAS_SPINTELE => $ilgas ? 'Spintelė 24/7 pas savininką' : 'Spintelė 24/7',
        BUDAS_GYVAI => $ilgas ? 'Gyvai pas savininką' : 'Gyvai',
        default => '–',
    };
}

/** [CSS klasė, tekstas] būsenos žymei. Savininkui perduodamas $r: nuomininkui pažymėjus grąžinimą rodoma „Grąžinta (reikia patvirtinimo)“. */
function busenos_zyme(int $b, ?array $r = null): array
{
    if ($b === B_ATSIIMTA && !empty($r['grazinimo_budo_ID'])) return ['decide', 'Grąžinta (reikia patvirtinimo)'];
    return match ($b) {
        B_APMOKEJIMAS => ['pay', 'Laukiama apmokėjimo'],
        B_LAUKIA => ['wait', 'Laukiama paruošimo'],
        B_PARUOSTA => ['ready', 'Paruošta'],
        B_ATSIIMTA => ['out', 'Atsiimta'],
        B_GRAZINTA => ['done', 'Grąžinta'],
        B_ATSAUKTA => ['cancel', 'Atšaukta'],
        B_SPRENDIMAS => ['decide', 'Reikia sprendimo'],
        default => ['done', '–'],
    };
}
function mokejimo_tekstas(?int $b, $suma): string
{
    return match ($b) { 1 => 'Laukiama', 2 => 'Apmokėta', 3 => 'Nepavyko', 4 => 'Grąžinta (' . eur($suma) . ')', default => '–' };
}

function zvaigzdes(float|int|string|null $v): string
{
    $n = (int)round((float)$v);
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}

/** Puslapio numeris iš GET (1..$puslapiu) */
function psl_nr(string $param, int $puslapiu): int { return max(1, min($puslapiu, (int)($_GET[$param] ?? 1))); }

/** Puslapiavimo nuorodos (išlaiko kitus GET parametrus). $param – puslapio parametras, $inkaras – į kurią puslapio vietą grįžti. */
function puslapiavimas(int $viso, int $perPsl, string $param, string $inkaras = ''): string
{
    $puslapiu = (int)ceil($viso / $perPsl);
    if ($puslapiu <= 1) return '';
    $dab = psl_nr($param, $puslapiu);
    $url = fn(int $p) => '?' . h(http_build_query(array_merge($_GET, [$param => $p]))) . ($inkaras ? '#' . $inkaras : '');
    $h = '<nav class="pager" aria-label="Puslapiai">';
    if ($dab > 1) $h .= '<a href="' . $url($dab - 1) . '" aria-label="Ankstesnis puslapis">‹</a>';
    $rodyti = array_unique([1, $dab - 1, $dab, $dab + 1, $puslapiu]);
    sort($rodyti);
    $buvo = 0;
    foreach ($rodyti as $p) {
        if ($p < 1 || $p > $puslapiu) continue;
        if ($p - $buvo > 1) $h .= '<span class="gap">…</span>';
        $h .= $p === $dab ? '<span class="on" aria-current="page">' . $p . '</span>' : '<a href="' . $url($p) . '">' . $p . '</a>';
        $buvo = $p;
    }
    if ($dab < $puslapiu) $h .= '<a href="' . $url($dab + 1) . '" aria-label="Kitas puslapis">›</a>';
    return $h . '</nav>';
}

function pin_kodas(): string { return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); }
function pin_rodymas(?string $p): string { return $p ? implode(' ', str_split($p)) : ''; }

const LAISKU_TIPAI = [1 => 'Rezervacijos patvirtinimas', 2 => 'Nauja rezervacija', 3 => 'Priminimas apie atsiėmimą', 4 => 'Priminimas apie grąžinimą',
    5 => 'Įranga paruošta', 6 => 'Rezervacija atšaukta', 7 => 'Slaptažodžio atkūrimas', 8 => 'Priminimas: paruoškite įrangą (24 val.)',
    9 => 'Priminimas: paruoškite įrangą (2 val.)', 10 => 'Rezervacijos konfliktas', 11 => 'Pasiūlyta alternatyva', 12 => 'Apmokėjimo patvirtinimas', 13 => 'Pinigų grąžinimas'];

/** Imituotų laiškų failas: nuolat pildomas, neištrinamas (iš naršyklės nepasiekiamas – aplankas irankiai/ uždraustas) */
if (!defined('LAISKU_ZURNALAS')) define('LAISKU_ZURNALAS', __DIR__ . '/../irankiai/laiskai.txt'); // ikelti_duomenis.php gali nurodyti kitą (--laiskai=)

/** Pilnas svetainės adresas nuorodoms laiškuose; iš komandinės eilutės – config.php „adresas“ */
function svetaines_adresas(string $kelias = ''): string
{
    global $KONF;
    if (!empty($_SERVER['HTTP_HOST'])) {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $baze = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir . '/';
    } else {
        $baze = rtrim((string)($KONF['adresas'] ?? 'http://localhost/kadras/'), '/') . '/';
    }
    return $baze . $kelias;
}

/** Rezervacijos laiško turinys: kas, kada, kaip atsiimama (spintelė ir PIN arba adresas), suma */
function laisko_turinys(int $rez): string
{
    $r = db()->query("SELECT r.data_nuo, r.data_iki, r.atsiemimo_pin, r.grazinimo_pin, r.atsiemimo_budo_ID, COALESCE(i.pavadinimas, k.pavadinimas) AS obj,
            b.pavadinimas AS budas, s.numeris AS spint, v.adresas AS adr, m.suma
        FROM Rezervacijos r LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        LEFT JOIN Perdavimo_budai b ON b.budo_ID = r.atsiemimo_budo_ID LEFT JOIN Spinteles s ON s.spinteles_ID = r.atsiemimo_spinteles_ID
        LEFT JOIN Vartotojai v ON v.vartotojo_ID = COALESCE(i.savininko_ID, k.savininko_ID) LEFT JOIN Mokejimai m ON m.rezervacijos_ID = r.rezervacijos_ID
        WHERE r.rezervacijos_ID = $rez")->fetch();
    if (!$r) return '';
    $t = "{$r['obj']}, {$r['data_nuo']} – {$r['data_iki']} (grąžinti iki {$r['data_iki']}); atsiėmimas: {$r['budas']}";
    if ($r['spint']) $t .= ", spintelė Nr. {$r['spint']}";
    elseif ((int)$r['atsiemimo_budo_ID'] !== 1 && $r['adr']) $t .= ", adresas: {$r['adr']}";
    if ($r['atsiemimo_pin']) $t .= ", atsiėmimo PIN: {$r['atsiemimo_pin']}";
    if ($r['grazinimo_pin']) $t .= ", grąžinimo PIN: {$r['grazinimo_pin']}";
    if ($r['suma'] !== null) $t .= '; suma: ' . number_format((float)$r['suma'], 2, ',', '') . ' €';
    return $t;
}

/**
 * El. laiškas imituojamas: realiai nesiunčiamas. Įrašoma El_laiskai lentelėje (kam, kokia rezervacija, laiško tipas)
 * ir tekstiniame faile irankiai/laiskai.txt (data, gavėjas, tema, turinys, nuoroda), kad testuotojas laišką galėtų perskaityti.
 */
function laiskas(int $gavejas, ?int $rez, int $tipas, string $nuoroda = ''): void
{
    db()->prepare('INSERT INTO El_laiskai (gavejo_ID, rezervacijos_ID, tipo_ID) VALUES (?, ?, ?)')->execute([$gavejas, $rez, $tipas]);
    $el = (string)db()->query("SELECT el_pastas FROM Vartotojai WHERE vartotojo_ID = $gavejas")->fetchColumn();
    if ($rez && $nuoroda === '') $nuoroda = svetaines_adresas('rezervacija.php?id=' . $rez);
    $eil = [str_repeat('-', 60), 'Data: ' . date('Y-m-d H:i:s'), 'Kam: ' . $el, 'Tema: ' . (LAISKU_TIPAI[$tipas] ?? 'Laiškas') . ($rez ? " (rezervacija #$rez)" : '')];
    if ($rez && ($tur = laisko_turinys($rez)) !== '') $eil[] = 'Turinys: ' . $tur;
    if ($nuoroda !== '') $eil[] = 'Nuoroda: ' . $nuoroda;
    @file_put_contents(LAISKU_ZURNALAS, implode("\r\n", $eil) . "\r\n", FILE_APPEND | LOCK_EX);
}
function ivykis(string $lygis, string $tekstas): void
{
    db()->prepare('INSERT INTO Sistemos_ivykiai (lygis, pranesimas) VALUES (?, ?)')->execute([$lygis, $tekstas]);
}

// --- Rezervuojamas objektas: įranga arba komplektas ---

/** Grąžina įrangos arba komplekto duomenis rezervacijai: pavadinimas, kaina, savininkas, nuotrauka, įrangos ID sąrašas, galimi būdai */
function objektas(?int $irangaId, ?int $komplektoId): ?array
{
    if ($irangaId) {
        $st = db()->prepare("SELECT i.iranga_ID, i.pavadinimas, i.dienos_kaina, i.matoma, i.savininko_ID, i.prieinama_nuo, i.prieinama_iki, v.vardas, v.pavarde, v.adresas,
              (SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = i.iranga_ID ORDER BY n.eiles_nr LIMIT 1) AS nuotrauka
            FROM Iranga i JOIN Vartotojai v ON v.vartotojo_ID = i.savininko_ID WHERE i.iranga_ID = ?");
        $st->execute([$irangaId]);
        if (!$o = $st->fetch()) return null;
        $o['irangos'] = [(int)$o['iranga_ID']];
        $st = db()->prepare('SELECT budo_ID FROM Irangos_budai WHERE iranga_ID = ? ORDER BY budo_ID');
        $st->execute([$irangaId]);
        $o['budai'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        $o['url'] = 'iranga.php?id=' . $irangaId;
    } elseif ($komplektoId) {
        $st = db()->prepare("SELECT k.komplekto_ID, k.pavadinimas, k.dienos_kaina, k.matomas AS matoma, k.savininko_ID, k.nuotrauka, v.vardas, v.pavarde, v.adresas
            FROM Komplektai k JOIN Vartotojai v ON v.vartotojo_ID = k.savininko_ID WHERE k.komplekto_ID = ?");
        $st->execute([$komplektoId]);
        if (!$o = $st->fetch()) return null;
        $st = db()->prepare('SELECT iranga_ID FROM Komplekto_iranga WHERE komplekto_ID = ?');
        $st->execute([$komplektoId]);
        $o['irangos'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        // Komplekto prieinamumas – visos jo įrangos laikotarpių sankirta
        $st = db()->prepare('SELECT MAX(i.prieinama_nuo), CASE WHEN SUM(i.prieinama_iki IS NOT NULL) > 0 THEN MIN(i.prieinama_iki) END
            FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID WHERE ki.komplekto_ID = ?');
        $st->execute([$komplektoId]);
        [$o['prieinama_nuo'], $o['prieinama_iki']] = $st->fetch(PDO::FETCH_NUM);
        // Komplektas atsiimamas tuo būdu, kurį palaiko visa jo įranga
        $st = db()->prepare('SELECT b.budo_ID FROM Perdavimo_budai b WHERE NOT EXISTS (
              SELECT 1 FROM Komplekto_iranga ki WHERE ki.komplekto_ID = ? AND NOT EXISTS (
                SELECT 1 FROM Irangos_budai ib WHERE ib.iranga_ID = ki.iranga_ID AND ib.budo_ID = b.budo_ID)) ORDER BY b.budo_ID');
        $st->execute([$komplektoId]);
        $o['budai'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        $o['url'] = 'komplektas.php?id=' . $komplektoId;
    } else {
        return null;
    }
    $o['savininkas'] = $o['vardas'] . ' ' . mb_substr($o['pavarde'], 0, 1) . '.';
    return $o;
}

/** Užimtos dienos (Y-m-d) nurodytai įrangai intervale; komplektui – bet kurios jo įrangos užimta diena */
function uzimtos_dienos(array $irangos, string $nuo, string $iki): array
{
    if (!$irangos) return [];
    $vietos = implode(',', array_fill(0, count($irangos), '?'));
    $st = db()->prepare("SELECT DISTINCT diena FROM Uzimtos_dienos WHERE iranga_ID IN ($vietos) AND diena BETWEEN ? AND ? ORDER BY diena");
    $st->execute([...$irangos, $nuo, $iki]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/** Rezervuojamų dienų ribos: 24 val. taisyklė, 180 d. horizontas ir savininko nurodytas prieinamumo laikotarpis */
function rez_nuo(array $o): DateTimeImmutable
{
    $d = min_pradzia();
    return !empty($o['prieinama_nuo']) && new DateTimeImmutable($o['prieinama_nuo']) > $d ? new DateTimeImmutable($o['prieinama_nuo']) : $d;
}
function rez_iki(array $o): DateTimeImmutable
{
    $d = max_pabaiga();
    return !empty($o['prieinama_iki']) && new DateTimeImmutable($o['prieinama_iki']) < $d ? new DateTimeImmutable($o['prieinama_iki']) : $d;
}

/** Patikrina pasirinktas dienas; grąžina klaidos tekstą arba null */
function tikrinti_dienas(array $o, ?DateTimeImmutable $nuo, ?DateTimeImmutable $iki): ?string
{
    if (!$nuo || !$iki || $nuo > $iki) return 'Pasirinkite nuomos dienas kalendoriuje.';
    if ($nuo < min_pradzia()) return 'Rezervuoti galima ne vėliau kaip likus 24 val. iki pirmosios nuomos dienos 00:00. Pasirinkite vėlesnes dienas.';
    if ($iki > max_pabaiga()) return 'Rezervuoti galima ne daugiau kaip ' . HORIZONTAS_DIENU . ' dienų į priekį.';
    if ($nuo < rez_nuo($o) || $iki > rez_iki($o)) return 'Savininkas šią įrangą nuomoja tik ' . rez_nuo($o)->format('Y-m-d') . ' – ' . rez_iki($o)->format('Y-m-d') . '. Pasirinkite dienas šiame laikotarpyje.';
    if (uzimtos_dienos($o['irangos'], $nuo->format('Y-m-d'), $iki->format('Y-m-d'))) return 'Tarp pasirinktų dienų yra užimta diena. Pasirinkite dienas iš naujo.';
    return null;
}

// --- Rezervacijos ---

function gauti_rezervacija(int $id): ?array
{
    $st = db()->prepare("SELECT r.*, m.busenos_ID AS mok_busena, m.suma, m.teikejo_nuoroda, m.apmokejimo_data,
          COALESCE(i.savininko_ID, k.savininko_ID) AS savininko_ID
        FROM Rezervacijos r
        LEFT JOIN Mokejimai m ON m.rezervacijos_ID = r.rezervacijos_ID
        LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID
        LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        WHERE r.rezervacijos_ID = ?");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return null;
    $r['obj'] = objektas($r['iranga_ID'] ? (int)$r['iranga_ID'] : null, $r['komplekto_ID'] ? (int)$r['komplekto_ID'] : null);
    return $r;
}

/** Užima dienas rezervacijai. Jei kuri nors diena jau užimta, DB pirminis raktas neleidžia įrašyti (išimtis). */
function uzimti_dienas(int $rezId, array $irangos, string $nuo, string $iki): void
{
    $st = db()->prepare('INSERT INTO Uzimtos_dienos (iranga_ID, diena, rezervacijos_ID) VALUES (?, ?, ?)');
    for ($d = new DateTimeImmutable($nuo); $d <= new DateTimeImmutable($iki); $d = $d->modify('+1 day'))
        foreach ($irangos as $iid) $st->execute([$iid, $d->format('Y-m-d'), $rezId]);
}
function atlaisvinti_dienas(int $rezId): void
{
    db()->prepare('DELETE FROM Uzimtos_dienos WHERE rezervacijos_ID = ?')->execute([$rezId]);
}

/**
 * Atšaukia rezervaciją: atlaisvina dienas, grąžina pinigus (jei buvo apmokėta) arba pažymi mokėjimą nepavykusiu,
 * įrašo el. laiškus abiem pusėms. $kas – atšaukusio vartotojo ID (null – sistema).
 */
function atsaukti_rezervacija(int $rezId, ?int $kas, string $priezastis): void
{
    $pdo = db();
    $savoTransakcija = !$pdo->inTransaction();
    if ($savoTransakcija) $pdo->beginTransaction();
    try {
        $r = gauti_rezervacija($rezId);
        if (!$r || in_array((int)$r['busenos_ID'], [B_ATSAUKTA, B_GRAZINTA, B_ATSIIMTA, B_PARUOSTA], true)) {
            throw new RuntimeException('Šios rezervacijos atšaukti negalima.');
        }
        $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, atsaukimo_data = NOW(), atsaukimo_priezastis = ?, atsaukusio_ID = ? WHERE rezervacijos_ID = ?')
            ->execute([B_ATSAUKTA, mb_substr($priezastis, 0, 255), $kas, $rezId]);
        atlaisvinti_dienas($rezId);
        atlaisvinti_spintele($rezId);
        $grazinta = (int)$r['mok_busena'] === 2;
        $pdo->prepare('UPDATE Mokejimai SET busenos_ID = ?, grazinimo_data = ' . ($grazinta ? 'NOW()' : 'NULL') . ' WHERE rezervacijos_ID = ?')
            ->execute([$grazinta ? 4 : 3, $rezId]);
        // Neapmokėta rezervacija savininkui dar nebuvo pranešta, todėl jam laiško nesiunčiame
        if ((int)$r['busenos_ID'] !== B_APMOKEJIMAS) {
            laiskas((int)$r['nuomininko_ID'], $rezId, 6);
            laiskas((int)$r['savininko_ID'], $rezId, 6);
        }
        if ($grazinta) laiskas((int)$r['nuomininko_ID'], $rezId, 13);
        ivykis('INFO', 'Rezervacija #' . rez_kodas($rezId) . ' atšaukta: ' . $priezastis);
        if ($savoTransakcija) $pdo->commit();
    } catch (Throwable $e) {
        if ($savoTransakcija) $pdo->rollBack();
        throw $e;
    }
}

// --- Spintelės 24/7 ---

/** Laisvos savininko spintelės: [spinteles_ID => numeris] */
function laisvos_spinteles(int $savId): array
{
    $st = db()->prepare('SELECT spinteles_ID, numeris FROM Spinteles WHERE savininko_ID = ? AND rezervacijos_ID IS NULL ORDER BY LENGTH(numeris), numeris');
    $st->execute([$savId]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Užima laisvą savininko spintelę rezervacijai (atsiėmimui arba grąžinimui) ir įrašo ją rezervacijoje.
 * $norima – savininko pasirinkta spintelė (null – pirma laisva). Grąžina spintelės numerį.
 */
function uzimti_spintele(int $rezId, int $savId, string $kam, ?int $norima = null): string
{
    $stulp = $kam === 'grazinimas' ? 'grazinimo_spinteles_ID' : 'atsiemimo_spinteles_ID';
    $laisvos = laisvos_spinteles($savId);
    if ($norima !== null && !isset($laisvos[$norima])) throw new RuntimeException('Pasirinkta spintelė jau užimta. Pasirinkite kitą.');
    foreach ($norima !== null ? [$norima => $laisvos[$norima]] : $laisvos as $sid => $nr) {
        $st = db()->prepare('UPDATE Spinteles SET rezervacijos_ID = ? WHERE spinteles_ID = ? AND rezervacijos_ID IS NULL');
        $st->execute([$rezId, $sid]);
        if ($st->rowCount()) {
            db()->prepare("UPDATE Rezervacijos SET $stulp = ? WHERE rezervacijos_ID = ?")->execute([$sid, $rezId]);
            return (string)$nr;
        }
    }
    throw new RuntimeException($kam === 'grazinimas'
        ? 'Šiuo metu visos savininko spintelės užimtos. Pasirinkite grąžinimą vėliau arba susisiekite su savininku.'
        : 'Visos jūsų spintelės užimtos. Pridėkite spintelę paskyroje arba palaukite, kol nuomininkai atsiims įrangą.');
}

/** Atlaisvina rezervacijos užimtą spintelę (įranga atsiimta, grąžinimas priimtas ar rezervacija atšaukta) */
function atlaisvinti_spintele(int $rezId): void
{
    db()->prepare('UPDATE Spinteles SET rezervacijos_ID = NULL WHERE rezervacijos_ID = ?')->execute([$rezId]);
}

function spinteles_nr(mixed $id): ?string
{
    if (!$id) return null;
    $st = db()->prepare('SELECT numeris FROM Spinteles WHERE spinteles_ID = ?');
    $st->execute([(int)$id]);
    return ($n = $st->fetchColumn()) === false ? null : (string)$n;
}

/** Atšaukia neapmokėtas per 15 min. rezervacijas (kviečiama kiekvieno puslapio pradžioje ir automatinių užduočių skripte) */
function isvalyti_neapmoketas(): void
{
    $st = db()->query('SELECT rezervacijos_ID FROM Rezervacijos WHERE busenos_ID = ' . B_APMOKEJIMAS .
        ' AND sukurimo_data < NOW() - INTERVAL ' . APMOKEJIMO_LAIKAS_MIN . ' MINUTE');
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
        try { atsaukti_rezervacija((int)$id, null, 'Neapmokėta per ' . APMOKEJIMO_LAIKAS_MIN . ' min.'); } catch (RuntimeException) {}
    }
}

/** Kiek sekundžių liko apmokėti */
function liko_sekundziu(array $r): int
{
    return max(0, strtotime($r['sukurimo_data']) + APMOKEJIMO_LAIKAS_MIN * 60 - time());
}

// --- Savininko dalis ---

/** Savininko gautos rezervacijos su įrangos ir nuomininko duomenimis. $salyga – papildoma SQL sąlyga (be naudotojo duomenų). */
function savininko_rezervacijos(int $savId, string $salyga = '1', string $tvarka = 'r.data_nuo DESC', int $kiek = 500, array $param = []): array
{
    $st = db()->prepare("SELECT r.rezervacijos_ID, r.iranga_ID, r.komplekto_ID, r.data_nuo, r.data_iki, r.atsiemimo_budo_ID, r.busenos_ID, r.dienos_kaina,
          r.siulomos_irangos_ID, r.paruosimo_data, r.grazinimo_data, r.grazinimo_budo_ID,
          COALESCE(i.pavadinimas, k.pavadinimas) AS pavadinimas,
          COALESCE((SELECT n.failo_kelias FROM Irangos_nuotraukos n WHERE n.iranga_ID = r.iranga_ID ORDER BY n.eiles_nr LIMIT 1), k.nuotrauka) AS nuotrauka,
          v.vardas, v.pavarde, v.telefonas
        FROM Rezervacijos r
        LEFT JOIN Iranga i ON i.iranga_ID = r.iranga_ID
        LEFT JOIN Komplektai k ON k.komplekto_ID = r.komplekto_ID
        JOIN Vartotojai v ON v.vartotojo_ID = r.nuomininko_ID
        WHERE COALESCE(i.savininko_ID, k.savininko_ID) = ? AND ($salyga)
        ORDER BY $tvarka LIMIT $kiek");
    $st->execute([$savId, ...$param]);
    return $st->fetchAll();
}

/** „+370 612 34567“ */
function tel_rodymas(?string $t): string
{
    return preg_match('/^\+370(\d{3})(\d{5})$/', (string)$t, $m) ? "+370 $m[1] $m[2]" : (string)$t;
}

/** Kiek liko iki nuomos pradžios (pirmosios dienos 00:00): „18 val. 24 min“ arba null, jei terminas praėjęs */
function liko_iki_pradzios(string $dataNuo): ?string
{
    $s = strtotime($dataNuo . ' 00:00:00') - time();
    if ($s <= 0) return null;
    $val = intdiv($s, 3600);
    $min = intdiv($s % 3600, 60);
    return $val >= 48 ? intdiv($val, 24) . ' d. ' . ($val % 24) . ' val.' : "$val val. $min min";
}

/** Miniatiūra lentelėse */
function miniatiura(?string $src, int $dydis): string
{
    return '<div class="thumb-s' . ($src ? ' has-ph' : '') . '" style="width:' . $dydis . 'px;height:' . $dydis . 'px;position:relative;overflow:hidden;flex:none">' . ($src ? '<img class="ph" src="' . h($src) . '" alt="">' : '') . '</div>';
}

/** Rezervacijų, kurios dar neįvykdytos (blokuoja įrangos/komplekto šalinimą ir sudėties keitimą), skaičius */
function aktyvios_rezervacijos(string $stulpelis, int $id): int
{
    $st = db()->prepare("SELECT COUNT(*) FROM Rezervacijos WHERE $stulpelis = ? AND busenos_ID IN (" . implode(',', [B_APMOKEJIMAS, B_LAUKIA, B_PARUOSTA, B_ATSIIMTA, B_SPRENDIMAS]) . ')');
    $st->execute([$id]);
    return (int)$st->fetchColumn();
}

/**
 * Įranga pažeista: įranga paslepiama, o visos būsimos jos rezervacijos (ir komplektų, kuriuose ji yra) pereina į „Reikia sprendimo“.
 * Dienos lieka užimtos, kol savininkas nepasiūlo alternatyvos arba neatšaukia. Grąžina paveiktų rezervacijų skaičių.
 */
function pazymeti_pazeista(int $irangaId, int $savId): int
{
    $pdo = db();
    $pdo->prepare('UPDATE Iranga SET matoma = 0, pazeista = 1 WHERE iranga_ID = ?')->execute([$irangaId]);
    // Komplektų, kuriuose yra pažeista įranga, taip pat nebegalima rezervuoti
    $pdo->prepare('UPDATE Komplektai SET matomas = 0 WHERE komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?)')->execute([$irangaId]);
    $st = $pdo->prepare('SELECT r.rezervacijos_ID, r.busenos_ID, r.nuomininko_ID FROM Rezervacijos r
        WHERE (r.iranga_ID = ? OR r.komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?))
          AND r.busenos_ID IN (' . B_APMOKEJIMAS . ',' . B_LAUKIA . ',' . B_PARUOSTA . ')');
    $st->execute([$irangaId, $irangaId]);
    $n = 0;
    foreach ($st->fetchAll() as $x) {
        $rid = (int)$x['rezervacijos_ID'];
        if ((int)$x['busenos_ID'] === B_APMOKEJIMAS) { atsaukti_rezervacija($rid, $savId, 'Įranga pažeista'); continue; }
        $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, atsaukimo_priezastis = ?, siulomos_irangos_ID = NULL, atsiemimo_pin = NULL, atsiemimo_spinteles_ID = NULL, paruosimo_data = NULL WHERE rezervacijos_ID = ?')
            ->execute([B_SPRENDIMAS, 'Įranga pažeista', $rid]);
        atlaisvinti_spintele($rid);
        laiskas($savId, $rid, 10);
        $n++;
    }
    ivykis('ISPEJIMAS','Įranga #' . $irangaId . ' pažymėta pažeista, konfliktų: ' . $n);
    return $n;
}

/**
 * Pažeista įranga sutvarkyta: vėl skelbiama kataloge, o būsimos jos rezervacijos, laukusios sprendimo,
 * grąžinamos į „Laukia paruošimo“ (nuomininkai gauna laišką). Grąžina [atkurtų rezervacijų sk., paslėptų komplektų sk.].
 */
function pazymeti_sutvarkyta(int $irangaId, int $savId): array
{
    $pdo = db();
    $pdo->prepare('UPDATE Iranga SET pazeista = 0, matoma = 1 WHERE iranga_ID = ? AND savininko_ID = ?')->execute([$irangaId, $savId]);
    // Komplektų rezervacijos atkuriamos tik jei kitos komplekto įrangos nėra pažeistos
    $st = $pdo->prepare('SELECT r.rezervacijos_ID, r.nuomininko_ID FROM Rezervacijos r
        WHERE r.busenos_ID = ' . B_SPRENDIMAS . ' AND r.data_nuo > CURDATE()
          AND (r.iranga_ID = ? OR (r.komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?)
               AND NOT EXISTS (SELECT 1 FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID WHERE ki.komplekto_ID = r.komplekto_ID AND i.pazeista = 1)))');
    $st->execute([$irangaId, $irangaId]);
    $rez = $st->fetchAll();
    foreach ($rez as $x) {
        $pdo->prepare('UPDATE Rezervacijos SET busenos_ID = ?, siulomos_irangos_ID = NULL, atsaukimo_priezastis = NULL WHERE rezervacijos_ID = ?')
            ->execute([B_LAUKIA, $x['rezervacijos_ID']]);
        laiskas((int)$x['nuomininko_ID'], (int)$x['rezervacijos_ID'], 1);   // įranga sutvarkyta – rezervacija vėl galioja
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM Komplektai WHERE matomas = 0 AND komplekto_ID IN (SELECT komplekto_ID FROM Komplekto_iranga WHERE iranga_ID = ?)');
    $st->execute([$irangaId]);
    ivykis('INFO', 'Įranga #' . $irangaId . ' pažymėta sutvarkyta, atkurta rezervacijų: ' . count($rez));
    return [count($rez), (int)$st->fetchColumn()];
}

/** Alternatyvos rezervacijai: kita savininko tos pačios kategorijos įranga, laisva visas rezervacijos dienas */
function alternatyvos(array $r): array
{
    if (!$r['iranga_ID']) return [];
    $st = db()->prepare('SELECT a.iranga_ID, a.pavadinimas, a.dienos_kaina FROM Iranga a JOIN Iranga i ON i.iranga_ID = ?
        WHERE a.savininko_ID = i.savininko_ID AND a.kat_ID = i.kat_ID AND a.iranga_ID <> i.iranga_ID
          AND a.matoma = 1 AND a.pazeista = 0 AND a.pasalinta = 0   -- paslėpta, pažeista ar pašalinta įranga nesiūloma
          AND EXISTS (SELECT 1 FROM Irangos_budai b WHERE b.iranga_ID = a.iranga_ID AND b.budo_ID = ?)   -- tas pats atsiėmimo būdas
          AND (a.prieinama_nuo IS NULL OR a.prieinama_nuo <= ?) AND (a.prieinama_iki IS NULL OR a.prieinama_iki >= ?)
          AND NOT EXISTS (SELECT 1 FROM Uzimtos_dienos u WHERE u.iranga_ID = a.iranga_ID AND u.diena BETWEEN ? AND ?)
          AND NOT EXISTS (SELECT 1 FROM Rezervacijos s WHERE s.iranga_ID = a.iranga_ID AND s.busenos_ID = ' . B_SPRENDIMAS . ')
        ORDER BY ABS(a.dienos_kaina - i.dienos_kaina), a.pavadinimas');
    $st->execute([$r['iranga_ID'], $r['atsiemimo_budo_ID'], $r['data_nuo'], $r['data_iki'], $r['data_nuo'], $r['data_iki']]);
    return $st->fetchAll();
}

const NUOTR_MAX_MB = 5;

/**
 * Įkelia nuotrauką į uploads/<aplankas>/ atsitiktiniu pavadinimu. Tikrinamas tikrasis failo tipas (ne pavadinimas).
 * Grąžina kelią nuo svetainės šaknies arba meta RuntimeException su pranešimu naudotojui.
 */
function ikelti_nuotrauka(array $f, string $aplankas): string
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > NUOTR_MAX_MB * 1024 * 1024)
        throw new RuntimeException('Nuotrauka „' . $f['name'] . '“ per didelė (daugiausia ' . NUOTR_MAX_MB . ' MB).');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Nuotraukos įkelti nepavyko. Bandykite dar kartą.');
    $tipai = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($tipai[$mime]) || !getimagesize($f['tmp_name'])) throw new RuntimeException('Failas „' . $f['name'] . '“ nėra JPG, PNG ar WEBP nuotrauka.');
    $dir = dirname(__DIR__) . '/uploads/' . $aplankas;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $vardas = bin2hex(random_bytes(12)) . '.' . $tipai[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$vardas")) throw new RuntimeException('Nuotraukos išsaugoti nepavyko.');
    return "uploads/$aplankas/$vardas";
}
/** Ištrina įkeltą nuotrauką (tik iš uploads/; pavyzdinių nuotraukų neliečia) */
function trinti_nuotrauka(?string $kelias): void
{
    if ($kelias && preg_match('#^uploads/[a-z]+/[0-9a-f]{24}\.(jpg|png|webp)$#', $kelias)) @unlink(dirname(__DIR__) . '/' . $kelias);
}
/** $_FILES['x'] su multiple → atskirų failų sąrašas (tušti praleidžiami) */
function failu_sarasas(?array $f): array
{
    if (!$f || !is_array($f['name'])) return $f && $f['error'] !== UPLOAD_ERR_NO_FILE ? [$f] : [];
    $sar = [];
    foreach ($f['name'] as $i => $n)
        if ($f['error'][$i] !== UPLOAD_ERR_NO_FILE) $sar[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    return $sar;
}
/** „12,50“ / „12.5 €“ → 12.5 arba null */
function kaina_is_teksto(string $s): ?float
{
    $s = str_replace([' ', '€', ','], ['', '', '.'], $s);
    return is_numeric($s) ? round((float)$s, 2) : null;
}
/** Iš eilės einančios dienos sujungiamos į intervalus [[nuo, iki], …] */
function dienu_intervalai(array $dienos): array
{
    $iv = [];
    foreach ($dienos as $d) {
        $k = count($iv) - 1;
        if ($k >= 0 && (new DateTimeImmutable($iv[$k][1]))->modify('+1 day')->format('Y-m-d') === $d) $iv[$k][1] = $d;
        else $iv[] = [$d, $d];
    }
    return $iv;
}

/** Rezervacijos įrangos/komplekto turinys „Komplekte turite“ sąrašui */
function komplekto_turinys(array $r): array
{
    if ($r['komplekto_ID']) {
        $st = db()->prepare('SELECT i.pavadinimas, ki.kiekis FROM Komplekto_iranga ki JOIN Iranga i ON i.iranga_ID = ki.iranga_ID WHERE ki.komplekto_ID = ? ORDER BY i.kat_ID, i.iranga_ID');
        $st->execute([$r['komplekto_ID']]);
        return array_map(fn($x) => $x['pavadinimas'] . ((int)$x['kiekis'] > 1 ? ' ×' . $x['kiekis'] : ''), $st->fetchAll());
    }
    $st = db()->prepare('SELECT pavadinimas, specifikacijos FROM Iranga WHERE iranga_ID = ?');
    $st->execute([$r['iranga_ID']]);
    $i = $st->fetch();
    $sar = [$i['pavadinimas']];
    foreach (preg_split('/\R/', (string)$i['specifikacijos']) as $eil)
        if (str_starts_with($eil, 'Komplekte: ')) $sar = array_merge($sar, array_map('trim', explode(',', substr($eil, strlen('Komplekte: ')))));
    return $sar;
}
