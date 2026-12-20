<?php
require __DIR__ . '/inc/pradzia.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') nukreipti('index.php');
csrf_tikrinti();

$_SESSION = ['atsijunge' => 1];   // kitą kartą prisijungus – į pradžios puslapį, ne į paskutinį atidarytą
session_regenerate_id(true);
flash('Atsijungėte.');
nukreipti('index.php');
