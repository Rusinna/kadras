<?php
// Automatinių užduočių paleidimas iš komandinės eilutės (kas 5 min. per Windows užduočių planuoklį arba cron):
//   C:\xampp\php\php.exe C:\xampp\htdocs\kadras\irankiai\uzduotys.php
// Užregistruoti Windows planuoklyje:
//   schtasks /Create /SC MINUTE /MO 5 /TN "KADRAS uzduotys" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\kadras\irankiai\uzduotys.php"
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/pradzia.php';

$rez = automatines_uzduotys();
$pav = ['neapmoketos' => 'Atšaukta neapmokėtų', 'neparuostos' => 'Atšaukta neparuoštų / neišspręstų', 'priminimai_9' => 'Priminimų savininkui (2 val.)',
        'priminimai_8' => 'Priminimų savininkui (24 val.)', 'priminimai_3' => 'Priminimų apie atsiėmimą', 'priminimai_4' => 'Priminimų apie grąžinimą',
        'paruosimas' => 'Atlaisvinta „Paruošimas“ dienų', 'atkurimai' => 'Ištrinta senų atkūrimo nuorodų'];
echo date('Y-m-d H:i:s'), PHP_EOL;
foreach ($rez as $k => $n) echo '  ', $pav[$k] ?? $k, ': ', $n, PHP_EOL;
