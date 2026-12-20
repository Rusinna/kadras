<?php
// Iš naujo sukuria duomenų bazę „kadras“ ir įkelia pavyzdinius duomenis:
// vienas savininkas (Tomas) ir viena nuomininkė (Ilona), kurių rezervacijos apima visas testuojamas būsenas.
// Būsenų pakeitimai ir el. laiškai daromi tomis pačiomis funkcijomis kaip svetainėje (inc/logika.php).
// Paleidimas:  C:\xampp\php\php.exe svetaine\irankiai\ikelti_duomenis.php
// DĖMESIO: ištrina visus esamus duomenis (schema prasideda DROP DATABASE). Laiškų failas irankiai/laiskai.txt neištrinamas.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Paleidžiama tik iš komandinės eilutės.'); }

$KONF = require __DIR__ . '/../config.php';
date_default_timezone_set($KONF['laiko_zona']);
mb_internal_encoding('UTF-8');
$pdo = new PDO("mysql:host={$KONF['db_host']};charset=utf8mb4", $KONF['db_user'], $KONF['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// 1. Schema (komentarų eilutės pašalinamos, užklausos skaidomos ties „;“ eilutės gale)
$sql = file_get_contents(__DIR__ . '/../database/kadras_schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $q) {
    if (trim($q) !== '') $pdo->exec($q);
}
$pdo->exec('USE kadras');
$pdo->exec("SET time_zone = '" . date('P') . "'");

// Svetainės verslo logika (laiškai, atšaukimas, spintelės, pažeista įranga) naudoja šį ryšį
const ROLE_NUOMININKAS = 1, ROLE_SAVININKAS = 2;
const BUDAS_SPINTELE = 1, BUDAS_GYVAI = 2;
const B_LAUKIA = 1, B_PARUOSTA = 2, B_ATSIIMTA = 3, B_GRAZINTA = 4, B_ATSAUKTA = 5, B_SPRENDIMAS = 6, B_APMOKEJIMAS = 7;
function db(): PDO { global $pdo; return $pdo; }
// Laiškų failas: numatytasis – irankiai/laiskai.txt; paruosti.bat nurodo XAMPP kopijos failą (--laiskai=kelias)
foreach (array_slice($argv, 1) as $a) if (str_starts_with($a, '--laiskai=')) define('LAISKU_ZURNALAS', substr($a, 10));
require __DIR__ . '/../inc/logika.php';
require __DIR__ . '/../inc/uzduotys.php';
// Laiškų failas neištrinamas (nuolat pildomas); pažymima, kad duomenys įkelti iš naujo (rezervacijų numeriai prasideda iš naujo)
@file_put_contents(LAISKU_ZURNALAS, "\r\n" . str_repeat('=', 60) . "\r\n" . date('Y-m-d H:i:s') . " DUOMENŲ BAZĖ ĮKELTA IŠ NAUJO (ankstesni laiškai – senų duomenų)\r\n" . str_repeat('=', 60) . "\r\n", FILE_APPEND | LOCK_EX);

// 2. Maketo duomenys (sugeneruoti iš maketas/kadras_figma/kadras_duomenys.js)
$D = json_decode(file_get_contents(__DIR__ . '/maketo_duomenys.json'), true, 512, JSON_THROW_ON_ERROR);

// Testinis slaptažodis abiem vartotojams – žr. TESTINIAI_VARTOTOJAI.md
$hash = password_hash('Kadras2026!', PASSWORD_DEFAULT);

$ins = function (string $lentele, array $r) use ($pdo): int {
    $st = $pdo->prepare("INSERT INTO $lentele (" . implode(',', array_keys($r)) . ') VALUES (' . implode(',', array_fill(0, count($r), '?')) . ')');
    $st->execute(array_values($r));
    return (int)$pdo->lastInsertId();
};

$pdo->beginTransaction();

// Vartotojai: vienas savininkas ir viena nuomininkė
$SAV = $ins('Vartotojai', ['vardas' => 'Tomas', 'pavarde' => 'Jankauskas', 'el_pastas' => 'tomas@kadras.test', 'telefonas' => '+37061234501',
    'adresas' => $D['owners']['tomas']['addr'], 'slaptazodzio_hash' => $hash, 'roles_ID' => ROLE_SAVININKAS]);
$NU = $ins('Vartotojai', ['vardas' => 'Ilona', 'pavarde' => 'Kairienė', 'el_pastas' => 'ilona@kadras.test', 'telefonas' => '+37061234567',
    'slaptazodzio_hash' => $hash, 'roles_ID' => ROLE_NUOMININKAS]);

// Žinynai
$KAT = [];
foreach ($D['cats'] as $k => $pav) $KAT[$k] = $ins('Kategorijos', ['pavadinimas' => $pav]);
$GAM = [];
foreach ($D['items'] as $it) if (!isset($GAM[$it['brand']])) $GAM[$it['brand']] = $ins('Gamintojai', ['pavadinimas' => $it['brand']]);
$PASK = [];
foreach ($D['kits'] as $kt) if (!isset($PASK[$kt['purpose']])) $PASK[$kt['purpose']] = $ins('Paskirtys', ['pavadinimas' => $kt['purpose']]);

// Įranga (visa – vieno savininko)
$aprasymai = [
    'kameros' => '%s – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.',
    'objektyvai' => '%s – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.',
    'apsvietimas' => '%s – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.',
    'fonai' => '%s – fotografavimo fonas studijai. Nuomojamas su laikikliu, prieš nuomą patikrinamas.',
    'priedai' => '%s – fotografavimo priedas, patikrintas ir paruoštas naudoti.',
];
$IR = []; $IRKAINA = [];
foreach ($D['items'] as $it) {
    $spec = implode("\n", array_map(fn($s) => $s[0] . ': ' . $s[1], $it['specs']));
    $id = $ins('Iranga', [
        'pavadinimas' => $it['name'], 'aprasymas' => sprintf($aprasymai[$it['cat']], $it['name']), 'specifikacijos' => $spec,
        'dienos_kaina' => $it['price'], 'paruosimo_trukme_val' => 4, 'savininko_ID' => $SAV,
        'kat_ID' => $KAT[$it['cat']], 'gam_ID' => $GAM[$it['brand']], 'matoma' => empty($it['hidden']) ? 1 : 0,
    ]);
    $IR[$it['id']] = $id; $IRKAINA[$it['id']] = (float)$it['price'];
    if (str_contains($it['pick'], 'locker')) $ins('Irangos_budai', ['iranga_ID' => $id, 'budo_ID' => BUDAS_SPINTELE]);
    if (str_contains($it['pick'], 'live')) $ins('Irangos_budai', ['iranga_ID' => $id, 'budo_ID' => BUDAS_GYVAI]);
    if (is_file(__DIR__ . "/../assets/img/iranga/{$it['id']}.jpg"))
        $ins('Irangos_nuotraukos', ['iranga_ID' => $id, 'failo_kelias' => "assets/img/iranga/{$it['id']}.jpg", 'eiles_nr' => 1]);
}

// Komplektai
$KOM = []; $KOMIR = []; $KOMKAINA = [];
foreach ($D['kits'] as $kt) {
    $pirmas = $kt['items'][0][0];
    $id = $ins('Komplektai', [
        'pavadinimas' => $kt['name'], 'aprasymas' => $kt['desc'], 'dienos_kaina' => $kt['price'],
        'savininko_ID' => $SAV, 'paskirties_ID' => $PASK[$kt['purpose']],
        'nuotrauka' => "assets/img/iranga/$pirmas.jpg", 'matomas' => empty($kt['hidden']) ? 1 : 0,
    ]);
    $KOM[$kt['id']] = $id; $KOMKAINA[$kt['id']] = (float)$kt['price'];
    foreach ($kt['items'] as [$iid, $kiek]) {
        $ins('Komplekto_iranga', ['komplekto_ID' => $id, 'iranga_ID' => $IR[$iid], 'kiekis' => $kiek]);
        $KOMIR[$kt['id']][] = $IR[$iid];
    }
}

// Spintelės 24/7: savininkas turi 6
for ($nr = 1; $nr <= 6; $nr++) $ins('Spinteles', ['savininko_ID' => $SAV, 'numeris' => (string)$nr]);

// Rezervacijos
$T = new DateTimeImmutable('today');
$d = fn(int $n) => $T->modify(($n >= 0 ? '+' : '') . $n . ' days');

$rez = function (?string $irId, ?string $kitId, int $nuo, int $iki, int $budas, int $busena, array $papildomai = [])
    use ($ins, $d, $NU, $IR, $KOM, $KOMIR, $IRKAINA, $KOMKAINA): int {
    $dn = $d($nuo); $di = $d($iki);
    $sukurta = $dn->modify('-6 days')->setTime(14, 20);
    if ($sukurta > new DateTimeImmutable('-1 hour')) $sukurta = new DateTimeImmutable('-1 hour');
    $kaina = $irId ? $IRKAINA[$irId] : $KOMKAINA[$kitId];
    $r = [
        'nuomininko_ID' => $NU, 'iranga_ID' => $irId ? $IR[$irId] : null, 'komplekto_ID' => $kitId ? $KOM[$kitId] : null,
        'data_nuo' => $dn->format('Y-m-d'), 'data_iki' => $di->format('Y-m-d'), 'dienos_kaina' => $kaina,
        // grąžinama tuo pačiu būdu kaip atsiimta; būdą nuomininkas patvirtina atsiėmęs įrangą
        'atsiemimo_budo_ID' => $budas, 'grazinimo_budo_ID' => $busena === B_GRAZINTA ? $budas : null, 'busenos_ID' => $busena,
        'sukurimo_data' => $sukurta->format('Y-m-d H:i:s'),
    ];
    if (in_array($busena, [B_PARUOSTA, B_ATSIIMTA, B_GRAZINTA], true)) $r['paruosimo_data'] = $dn->modify('-1 day')->setTime(18, 0)->format('Y-m-d H:i:s');
    if (in_array($busena, [B_ATSIIMTA, B_GRAZINTA], true)) $r['atsiemimo_data'] = $dn->setTime(9, 15)->format('Y-m-d H:i:s');
    if ($busena === B_GRAZINTA) $r['grazinimo_data'] = $di->setTime(17, 30)->format('Y-m-d H:i:s');
    if ($budas === BUDAS_SPINTELE && $busena === B_PARUOSTA) $r['atsiemimo_pin'] = pin_kodas();
    $id = $ins('Rezervacijos', array_merge($r, $papildomai));

    $irangos = $irId ? [$IR[$irId]] : $KOMIR[$kitId];
    for ($x = $dn; $x <= $di; $x = $x->modify('+1 day'))
        foreach ($irangos as $iid) $ins('Uzimtos_dienos', ['iranga_ID' => $iid, 'diena' => $x->format('Y-m-d'), 'rezervacijos_ID' => $id]);
    $neapmoketa = $busena === B_APMOKEJIMAS;
    $ins('Mokejimai', [
        'rezervacijos_ID' => $id, 'suma' => ($dn->diff($di)->days + 1) * $kaina, 'busenos_ID' => $neapmoketa ? 1 : 2,
        'teikejo_nuoroda' => 'SIM-' . strtoupper(bin2hex(random_bytes(5))),
        'sukurimo_data' => $sukurta->format('Y-m-d H:i:s'),
        'apmokejimo_data' => $neapmoketa ? null : $sukurta->modify('+3 minutes')->format('Y-m-d H:i:s'),
    ]);
    return $id;
};

// 2a. Ankstesnės nuomos su atsiliepimais: po vieną kiekvienai skelbiamai įrangai ir komplektui (kad kataloge būtų įvertinimai)
$komentarai = [
    'Viskas veikė puikiai, įranga švari ir pakrauta.', 'Labai patogus atsiėmimas, rekomenduoju.',
    'Įranga kaip nauja, savininkas greitai atsakė.', 'Puikiai tiko fotosesijai, nuomosiu dar.',
    'Gera būklė, aiškios instrukcijos.', 'Viskas gerai, tik norėtųsi dar vienos baterijos.',
    'Greitas paruošimas ir sklandus grąžinimas.', 'Tikrai verta savo kainos.',
];
$atsiliepimas = function (int $rid, float $rate, int $n, int $diena) use ($ins, $d, $komentarai): void {
    $ins('Atsiliepimai', ['rezervacijos_ID' => $rid, 'ivertinimas' => $rate >= 4.7 ? 5 : 4, 'komentaras' => $komentarai[$n % count($komentarai)],
        'atsiliepimo_data' => $d($diena)->setTime(12, 0)->format('Y-m-d H:i:s')]);
};
$n = 0;
foreach ($D['items'] as $it) {
    if (!empty($it['hidden'])) continue;
    $nuo = -30 - 2 * $n;
    $budas = str_contains($it['pick'], 'locker') && $n % 2 === 0 ? BUDAS_SPINTELE : BUDAS_GYVAI;
    $atsiliepimas($rez($it['id'], null, $nuo, $nuo + 1, $budas, B_GRAZINTA), (float)$it['rate'], $n++, $nuo + 2);
}
foreach ($D['kits'] as $kt) {
    if (!empty($kt['hidden'])) continue;
    $nuo = -100 - 3 * $n;   // atskiras laikotarpis, kad nesikirstų su pavienės įrangos nuomomis
    $atsiliepimas($rez(null, $kt['id'], $nuo, $nuo + 1, BUDAS_GYVAI, B_GRAZINTA), (float)$kt['rate'], $n++, $nuo + 2);
}

// Nenuomojamos dienos (savininko kalendoriuje pažymėtos, nuomininkui rodomos užimtos)
foreach ([25, 26, 27] as $x) $ins('Uzimtos_dienos', ['iranga_ID' => $IR['godox-ad600'], 'diena' => $d($x)->format('Y-m-d'), 'priezastis' => 'Nenuomojama']);

$pdo->commit();

// 2b. Dabartinės ir būsimos Ilonos rezervacijos – visos būsenos ir variantai
$R = [];
$R['apmokejimas']   = $rez('godox-sl60', null, 20, 21, BUDAS_SPINTELE, B_APMOKEJIMAS, ['sukurimo_data' => (new DateTimeImmutable('-5 minutes'))->format('Y-m-d H:i:s')]);
$R['laukia_sp']     = $rez('sony-a7iii', null, 8, 10, BUDAS_SPINTELE, B_LAUKIA);
$R['laukia_gyvai']  = $rez('godox-ad600', null, 6, 7, BUDAS_GYVAI, B_LAUKIA);
$R['laukia_kompl']  = $rez(null, 'portretai', 9, 10, BUDAS_GYVAI, B_LAUKIA);
$R['laukia_rytoj']  = $rez('sviesos-kubas', null, 1, 2, BUDAS_SPINTELE, B_LAUKIA);    // savininkui – priminimas paruošti (24 val.)
$R['paruosta_sp']   = $rez('canon-r5', null, 3, 5, BUDAS_SPINTELE, B_PARUOSTA);       // atsiimti dar negalima (nuo pirmos dienos)
$R['paruosta_siand']= $rez('manfrotto-190', null, 0, 2, BUDAS_SPINTELE, B_PARUOSTA);  // atsiėmimą galima patvirtinti šiandien
$R['paruosta_gyvai']= $rez('nanlite-720', null, 1, 3, BUDAS_GYVAI, B_PARUOSTA);
$R['atsiimta_sp']   = $rez('sony-fe2470', null, -2, 1, BUDAS_SPINTELE, B_ATSIIMTA);   // grąžinimas dar nepasirinktas
$R['atsiimta_grz']  = $rez('sony-zve1', null, -3, 3, BUDAS_SPINTELE, B_ATSIIMTA);     // grąžinimas pasirinktas: spintelė + PIN
$R['atsiimta_gyvai']= $rez('nikon-z6ii', null, -1, 6, BUDAS_GYVAI, B_ATSIIMTA);
$R['grazinta']      = $rez('fuji-xt5', null, -6, -4, BUDAS_GYVAI, B_GRAZINTA);        // galima palikti atsiliepimą
$R['grazinta_pazeista'] = $rez('sony-a7iv', null, -5, -3, BUDAS_SPINTELE, B_GRAZINTA); // grąžinta pažeista
$R['sprendimas_alt']= $rez('sony-a7iv', null, 12, 13, BUDAS_SPINTELE, B_LAUKIA);
$R['sprendimas']    = $rez('sony-a7iv', null, 15, 16, BUDAS_GYVAI, B_LAUKIA);
$R['atsaukta_nuom'] = $rez('sony-a7s3', null, 4, 5, BUDAS_GYVAI, B_LAUKIA);
$R['atsaukta_sav']  = $rez('rode-ntg', null, 7, 8, BUDAS_SPINTELE, B_LAUKIA);
$R['atsaukta_auto'] = $rez('amaran-200d', null, 0, 1, BUDAS_GYVAI, B_LAUKIA);        // neparuošta iki pradžios – atšauks automatinės užduotys

// Laiškai, kuriuos sistema išsiuntė sumokėjus: kvitas ir patvirtinimas nuomininkei, pranešimas savininkui
foreach ($R as $k => $rid) if ($k !== 'apmokejimas') { laiskas($NU, $rid, 12); laiskas($NU, $rid, 1); laiskas($SAV, $rid, 2); }

// Paruošta: atsiėmimo spintelė (PIN jau įrašytas) ir laiškas „Įranga paruošta“
foreach (['paruosta_sp', 'paruosta_siand'] as $k) uzimti_spintele($R[$k], $SAV, 'atsiemimas');
foreach (['paruosta_sp', 'paruosta_siand', 'paruosta_gyvai', 'atsiimta_sp', 'atsiimta_grz', 'atsiimta_gyvai', 'grazinta', 'grazinta_pazeista'] as $k) laiskas($NU, $R[$k], 5);

// Atsiimta, grąžinimas pasirinktas: grąžinimo spintelė ir PIN
$pdo->prepare('UPDATE Rezervacijos SET grazinimo_budo_ID = ?, grazinimo_pin = ? WHERE rezervacijos_ID = ?')->execute([BUDAS_SPINTELE, pin_kodas(), $R['atsiimta_grz']]);
uzimti_spintele($R['atsiimta_grz'], $SAV, 'grazinimas');

// Grąžinta pažeista įranga → paslepiama, būsimos jos rezervacijos „Reikia sprendimo“ (savininkui – laiškai)
pazymeti_pazeista($IR['sony-a7iv'], $SAV);
// Vienai iš jų savininkas jau pasiūlė alternatyvą (tos pačios kategorijos, tas pats atsiėmimo būdas, laisva)
$pdo->prepare('UPDATE Rezervacijos SET siulomos_irangos_ID = ? WHERE rezervacijos_ID = ?')->execute([$IR['canon-r5'], $R['sprendimas_alt']]);
laiskas($NU, $R['sprendimas_alt'], 11);

// Atšauktos: nuomininkės ir savininko (pinigai grąžinami, abiem – laiškai)
atsaukti_rezervacija($R['atsaukta_nuom'], $NU, 'Pasikeitė fotosesijos data.');
atsaukti_rezervacija($R['atsaukta_sav'], $SAV, 'Savininkas atšaukė: Įranga neprieinama šiomis dienomis');

// Automatinės užduotys: neparuošta laiku → atšaukiama; priminimai (atsiėmimas / grąžinimas rytoj, paruošimas per 24 val.)
automatines_uzduotys();

ivykis('INFO', 'Įkelti pavyzdiniai duomenys');

$sk = fn(string $l) => (int)$pdo->query("SELECT COUNT(*) FROM $l")->fetchColumn();
printf("Įkelta: vartotojų %d, įrangos %d, komplektų %d, rezervacijų %d, atsiliepimų %d, laiškų %d\n",
    $sk('Vartotojai'), $sk('Iranga'), $sk('Komplektai'), $sk('Rezervacijos'), $sk('Atsiliepimai'), $sk('El_laiskai'));
