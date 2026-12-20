<?php
// Automatinės užduotys: vykdomos irankiai/uzduotys.php skriptu (Windows užduočių planuoklis / cron)
// ir papildomai iš puslapių ne dažniau kaip kartą per minutę, kad prototipas veiktų ir be planuoklio.

/** Atlieka visas laiko taisykles. Grąžina, kiek įrašų paveikė kiekviena užduotis. */
function automatines_uzduotys(): array
{
    $pdo = db();
    $rez = [];

    // 1. Neapmokėtos per 15 min. rezervacijos atšaukiamos
    $st = $pdo->query('SELECT COUNT(*) FROM Rezervacijos WHERE busenos_ID = ' . B_APMOKEJIMAS . ' AND sukurimo_data < NOW() - INTERVAL ' . APMOKEJIMO_LAIKAS_MIN . ' MINUTE');
    $rez['neapmoketos'] = (int)$st->fetchColumn();
    isvalyti_neapmoketas();

    // 2. Savininkas nepažymėjo „Paruošta“ iki pirmosios nuomos dienos 00:00 arba neišsprendė konflikto → atšaukiama, pinigai grąžinami
    $rez['neparuostos'] = 0;
    $st = $pdo->query('SELECT rezervacijos_ID, busenos_ID FROM Rezervacijos WHERE busenos_ID IN (' . B_LAUKIA . ',' . B_SPRENDIMAS . ') AND data_nuo <= CURDATE()');
    foreach ($st->fetchAll() as $x) {
        try {
            atsaukti_rezervacija((int)$x['rezervacijos_ID'], null, (int)$x['busenos_ID'] === B_LAUKIA
                ? 'Savininkas laiku nepažymėjo, kad įranga paruošta' : 'Konfliktas neišspręstas iki nuomos pradžios');
            $rez['neparuostos']++;
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) throw $e;
        }
    }

    // 3. Priminimai (kiekvienas siunčiamas vieną kartą)
    $nesiustas = fn(int $tipas) => "NOT EXISTS (SELECT 1 FROM El_laiskai l WHERE l.rezervacijos_ID = r.rezervacijos_ID AND l.tipo_ID = $tipas)";
    $savininkas = 'COALESCE((SELECT i.savininko_ID FROM Iranga i WHERE i.iranga_ID = r.iranga_ID), (SELECT k.savininko_ID FROM Komplektai k WHERE k.komplekto_ID = r.komplekto_ID))';
    $priminimai = [
        // [tipas, kam, sąlyga]
        [9, $savininkas, 'r.busenos_ID = ' . B_LAUKIA . ' AND TIMESTAMP(r.data_nuo) <= NOW() + INTERVAL 2 HOUR'],
        [8, $savininkas, 'r.busenos_ID = ' . B_LAUKIA . ' AND TIMESTAMP(r.data_nuo) <= NOW() + INTERVAL 24 HOUR AND TIMESTAMP(r.data_nuo) > NOW() + INTERVAL 2 HOUR'],
        // nuomininkui – dieną prieš atsiėmimą / grąžinimą (arba tą pačią dieną, jei įranga paruošta ar atsiimta vėliau)
        [3, 'r.nuomininko_ID', 'r.busenos_ID = ' . B_PARUOSTA . ' AND r.data_nuo BETWEEN CURDATE() AND CURDATE() + INTERVAL 1 DAY'],
        [4, 'r.nuomininko_ID', 'r.busenos_ID = ' . B_ATSIIMTA . ' AND r.data_iki BETWEEN CURDATE() AND CURDATE() + INTERVAL 1 DAY'],
    ];
    foreach ($priminimai as [$tipas, $kam, $salyga]) {
        $st = $pdo->query("SELECT r.rezervacijos_ID, $kam AS kam FROM Rezervacijos r WHERE $salyga AND " . $nesiustas($tipas));
        $sar = $st->fetchAll();
        foreach ($sar as $x) laiskas((int)$x['kam'], (int)$x['rezervacijos_ID'], $tipas);
        $rez['priminimai_' . $tipas] = count($sar);
    }

    // 4. „Paruošimas“ po grąžinimo atlaisvinamas, kai praėjo įrangos paruošimo trukmė (arba diena jau praėjo)
    $rez['paruosimas'] = $pdo->exec("DELETE u FROM Uzimtos_dienos u JOIN Iranga i ON i.iranga_ID = u.iranga_ID
        WHERE u.rezervacijos_ID IS NULL AND u.priezastis = 'Paruošimas' AND (u.diena < CURDATE() OR EXISTS (
          SELECT 1 FROM Rezervacijos r LEFT JOIN Komplekto_iranga ki ON ki.komplekto_ID = r.komplekto_ID
          WHERE (r.iranga_ID = u.iranga_ID OR ki.iranga_ID = u.iranga_ID) AND r.busenos_ID = " . B_GRAZINTA . "
            AND r.data_iki = u.diena - INTERVAL 1 DAY AND r.grazinimo_data + INTERVAL i.paruosimo_trukme_val HOUR <= NOW()))");

    // 5. Senos slaptažodžio atkūrimo nuorodos
    $rez['atkurimai'] = $pdo->exec('DELETE FROM Slaptazodzio_atkurimai WHERE galioja_iki < NOW() - INTERVAL 1 DAY');

    if (array_sum($rez) > $rez['atkurimai']) ivykis('INFO', 'Automatinės užduotys: ' . json_encode($rez, JSON_UNESCAPED_UNICODE));
    return $rez;
}

/** Iš puslapių: ne dažniau kaip kartą per minutę (žyma laikinajame aplanke) */
function automatines_uzduotys_retai(): void
{
    global $KONF;
    $zyma = sys_get_temp_dir() . '/kadras_uzduotys_' . md5($KONF['db_name'] . __DIR__);
    if (is_file($zyma) && filemtime($zyma) > time() - 60) return;
    @touch($zyma);
    try { automatines_uzduotys(); } catch (Throwable $e) { error_log('KADRAS automatinės užduotys: ' . $e->getMessage()); }
}
