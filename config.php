<?php
// KADRAS svetainės nustatymai (vietinė XAMPP aplinka).
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'kadras',
    'db_user' => 'root',
    'db_pass' => '',
    'laiko_zona' => 'Europe/Vilnius',
    // true – serveryje su TLS sertifikatu: http:// nukreipiamas į https:// + HSTS. Vietinėje aplinkoje false
    // (HSTS „localhost“ adresui naršyklėje paveiktų ir kitus vietinius projektus)
    'privalomas_https' => false,
    'rodyti_klaidas' => false, // true – tik kūrimo metu (PHP klaidos rodomos puslapyje)
    // El. laiškai prototipe imituojami: nesiunčiami, įrašomi į El_laiskai lentelę ir laiškų failą irankiai/laiskai.txt
    'adresas' => 'http://localhost/kadras/', // svetainės adresas nuorodoms laiškuose, kai jie kuriami iš komandinės eilutės (automatinės užduotys)
];
