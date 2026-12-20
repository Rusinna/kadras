<?php
require __DIR__ . '/inc/pradzia.php';

$duk = [
    'Rezervacija' => [
        ['Ar reikia paskyros, kad rezervuočiau?', 'Taip. Naršyti katalogą galite be paskyros, bet rezervuoti galima tik prisijungus.'],
        ['Ar rezervacija patvirtinama iš karto?', 'Taip. Jei pasirinktos dienos laisvos, o apmokėjimas pavyko, sistema patvirtina rezervaciją automatiškai ir išsiunčia savininkui el. laišką. Rezervuoti galima ne vėliau kaip likus 24 val. iki pirmosios nuomos dienos.'],
        ['Kaip žinoti, kurios dienos laisvos?', 'Įrangos puslapyje kalendoriuje iškart matote laisvas ir užimtas dienas. Pasirinkite tinkamas laisvas dienas.'],
    ],
    'Atsiėmimas ir grąžinimas' => [
        ['Kokie atsiėmimo būdai?', 'Visą parą veikianti spintelė pas savininką (atrakinama PIN kodu) arba atsiėmimas gyvai.'],
        ['Kada galiu atsiimti įrangą?', 'Kai savininkas pažymi, kad įranga paruošta. Apie tai gausite el. laišką, o pasirinkus spintelę gausite ir PIN kodą.'],
        ['Kaip grąžinti įrangą?', 'Tuo pačiu būdu, kokį pasirinkote atsiėmimui rezervuodami: per spintelę arba gyvai. Atsiėmę įrangą, užsakymo lange paspaudžiate „Noriu grąžinti įrangą“ (spintelei gausite PIN kodą), o savininkas patikrina įrangą ir pažymi, kad ji grąžinta.'],
    ],
    'Apmokėjimas' => [
        ['Kaip apmokėti rezervaciją?', 'Paspaudus „Patvirtinti rezervaciją“ atsidaro apmokėjimo langas. Pasirinktas dienas jums laikome 15 min.; jei per tą laiką neapmokėsite, rezervacija atšaukiama, o dienos atlaisvinamos.'],
        ['Ar prototipe galima sumokėti tikra kortele?', 'Ne. Prototipe apmokėjimas imituojamas: nereikia įvesti kortelės duomenų ir tikri pinigai nejudami.'],
        ['Kada grąžinami pinigai?', 'Atšaukus rezervaciją (jūs, savininkas ar sistema) arba nepavykus įvykdyti dėl pažeistos įrangos, sumokėta suma grąžinama visa. Apie tai gausite el. laišką.'],
    ],
    'Atšaukimas' => [
        ['Ar galiu atšaukti rezervaciją?', 'Taip, kol savininkas nepažymėjo, kad įranga paruošta. Atšaukus dienos atlaisvinamos, sumokėta suma grąžinama automatiškai, o savininkas gauna el. laišką.'],
        ['Ar savininkas gali atšaukti?', 'Taip, tomis pačiomis sąlygomis. Nuomininkas apie tai gauna el. laišką.'],
        ['Kas nutinka, jei savininkas neparuošia įrangos?', 'Jei iki pirmosios nuomos dienos pradžios savininkas nepažymi, kad įranga paruošta, rezervacija atšaukiama automatiškai, pinigai grąžinami visa suma, o abi pusės gauna el. laišką.'],
    ],
    'Paskyra ir bendravimas' => [
        ['Ar sistemoje yra pokalbių su savininku?', 'Ne. Svarbiausi pranešimai apie rezervaciją, paruošimą ir atšaukimą siunčiami el. paštu.'],
        ['Pamiršau slaptažodį. Ką daryti?', 'Prisijungimo lange pasirinkite „Pamiršau slaptažodį“ ir gausite nuorodą naujam slaptažodžiui nustatyti.'],
        ['Kaip palikti atsiliepimą?', 'Savininkui pažymėjus, kad įranga grąžinta, užsakymo puslapyje būsenoje „Grąžinta“ atsiranda atsiliepimo forma. Atsiliepimą taip pat galite palikti vėliau skiltyje „Mano paskyra“.'],
    ],
    'Savininkams' => [
        ['Kaip pridėti savo įrangą?', 'Skiltyje „Mano įranga“ pasirinkite „Pridėti įrangą“. Nurodykite pavadinimą, aprašymą, nuotraukas, kainą už dieną ir atsiėmimo būdus.'],
    ],
];

$pavadinimas = 'DUK';
$aktyvus = 'duk';
require __DIR__ . '/inc/antraste.php';
?>
<div class="wrap">
  <div class="pagehead"><h1 class="h1" style="font-size:44px">Dažniausiai užduodami klausimai</h1></div>
  <?php $pirmas = true; foreach ($duk as $tema => $klausimai): ?>
    <h2 class="h2" style="margin:<?= $pirmas ? 0 : 36 ?>px 0 8px"><?= h($tema) ?></h2>
    <?php foreach ($klausimai as [$k, $a]): ?><div class="faq"><b><?= h($k) ?></b><p><?= h($a) ?></p></div><?php endforeach; ?>
  <?php $pirmas = false; endforeach; ?>
</div>
<?php require __DIR__ . '/inc/poraste.php';
