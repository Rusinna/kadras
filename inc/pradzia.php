<?php
// Bendra pradžia: įtraukiama kiekvieno puslapio viršuje.
declare(strict_types=1);

$KONF = require __DIR__ . '/../config.php';
date_default_timezone_set($KONF['laiko_zona']);
mb_internal_encoding('UTF-8');

// --- Klaidos: naudotojui rodomas tik bendras pranešimas, detalės rašomos į PHP klaidų žurnalą ---
ini_set('display_errors', !empty($KONF['rodyti_klaidas']) ? '1' : '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e): void {
    error_log('KADRAS: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
    if (!headers_sent()) http_response_code(500);
    echo '<!DOCTYPE html><html lang="lt"><meta charset="UTF-8"><title>KADRAS — Klaida</title><link rel="stylesheet" href="assets/bazinis.css"><link rel="stylesheet" href="assets/kadras.css">'
        . '<div class="wrap" style="padding:80px 0"><h1 class="h2">Įvyko klaida</h1><p class="muted" style="margin-bottom:18px">Bandykite dar kartą vėliau. Jei klaida kartojasi, susisiekite su mumis.</p><a class="btn" href="index.php">Grįžti į pradžią</a></div></html>';
});

// --- Saugumo antraštės (veikia ir Apache, ir PHP integruotame serveryje) ---
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    // HTTPS (NR_17): įjungus nustatymą, http:// nukreipiamas į https://, o naršyklei liepiama ateityje jungtis tik per HTTPS (HSTS)
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!empty($KONF['privalomas_https'])) {
        if (!$https) {
            header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
            exit;
        }
        header('Strict-Transport-Security: max-age=31536000');
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// --- Sesija: slapukas nepasiekiamas JavaScript, nesiunčiamas iš kitų svetainių formų, griežtas ID režimas ---
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('KADRAS');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();

// Žinynų ID (sutampa su kadras_schema.sql įrašais)
const ROLE_NUOMININKAS = 1, ROLE_SAVININKAS = 2;
const BUDAS_SPINTELE = 1, BUDAS_GYVAI = 2;
const B_LAUKIA = 1, B_PARUOSTA = 2, B_ATSIIMTA = 3, B_GRAZINTA = 4, B_ATSAUKTA = 5, B_SPRENDIMAS = 6, B_APMOKEJIMAS = 7;

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        global $KONF;
        $pdo = new PDO("mysql:host={$KONF['db_host']};dbname={$KONF['db_name']};charset=utf8mb4", $KONF['db_user'], $KONF['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // NOW()/CURDATE() turi sutapti su PHP laiku (15 min. laikmatis, 24 val. taisyklė)
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

/** Saugus tekstas HTML'e */
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** 29 → „29 €“, 12.5 → „12,50 €“ */
function eur(float|string $v): string
{
    $v = (float)$v;
    return (floor($v) == $v ? number_format($v, 0, ',', ' ') : number_format($v, 2, ',', ' ')) . ' €';
}

/** Įvertinimas „4,8“ */
function ivert(float|string|null $v): string { return $v === null ? '–' : number_format((float)$v, 1, ',', ''); }

function nukreipti(string $kur): never { header('Location: ' . $kur); exit; }

// --- CSRF ---
function csrf_zetonas(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_laukas(): string { return '<input type="hidden" name="csrf" value="' . csrf_zetonas() . '">'; }
function csrf_tikrinti(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Neteisinga užklausa. Grįžkite atgal ir bandykite dar kartą.');
    }
}

// --- Pranešimai po nukreipimo ---
function flash(string $tekstas, string $tipas = 'ok'): void { $_SESSION['flash'] = [$tekstas, $tipas]; }
function paimti_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// --- Vartotojas ---
function vartotojas(): ?array
{
    static $v = false;
    if ($v === false) {
        $v = null;
        if (!empty($_SESSION['vid'])) {
            $st = db()->prepare('SELECT vartotojo_ID, vardas, pavarde, el_pastas, roles_ID FROM Vartotojai WHERE vartotojo_ID = ?');
            $st->execute([$_SESSION['vid']]);
            $v = $st->fetch() ?: null;
        }
    }
    return $v;
}

/** Puslapis tik prisijungusiems (pasirinktinai – tik nurodytai rolei) */
function reikia_prisijungti(?int $role = null): array
{
    $v = vartotojas();
    if (!$v) {
        flash('Prisijunkite, kad galėtumėte tęsti.', 'warn');
        // Ką tik atsijungus (pvz., grįžus naršyklės mygtuku „Atgal“) po prisijungimo einama į pradžios puslapį
        nukreipti(empty($_SESSION['atsijunge']) ? 'prisijungti.php?grizti=' . urlencode($_SERVER['REQUEST_URI'] ?? '') : 'prisijungti.php');
    }
    if ($role !== null && (int)$v['roles_ID'] !== $role) {
        http_response_code(403);
        exit('Šis puslapis jums nepasiekiamas.');
    }
    return $v;
}

function inicialai(array $v): string { return mb_strtoupper(mb_substr($v['vardas'], 0, 1) . mb_substr($v['pavarde'], 0, 1)); }
/** Vardo šauksmininkas pasisveikinimui: Tomas → Tomai, Eglė → Egle, Darius → Dariau */
function sauksmininkas(string $vardas): string
{
    foreach (['ius' => 'iau', 'us' => 'au', 'as' => 'ai', 'ys' => 'y', 'is' => 'i', 'ė' => 'e'] as $gal => $nauja)
        if (mb_substr($vardas, -mb_strlen($gal)) === $gal) return mb_substr($vardas, 0, -mb_strlen($gal)) . $nauja;
    return $vardas;
}
function trumpas_vardas(array $v): string { return $v['vardas'] . ' ' . mb_substr($v['pavarde'], 0, 1) . '.'; }

// --- Formų klaidos: klaida rodoma prie lauko, žymeklis perkeliamas į pirmą klaidingą lauką ---
function err_klase(array $kl, string $k): string { return isset($kl[$k]) ? ' err' : ''; }
function err_attr(array $kl, string $k): string
{
    if (!isset($kl[$k])) return '';
    return ' aria-invalid="true" aria-describedby="err-' . $k . '"' . (array_key_first($kl) === $k ? ' autofocus' : '');
}
function err_msg(array $kl, string $k): string { return isset($kl[$k]) ? '<div class="errmsg" id="err-' . $k . '">' . h($kl[$k]) . '</div>' : ''; }

/** Lentelės langelio atributai (mobiliame vaizde eilutė virsta kortele, kaip makete) */
function td(string $role, string $etikete = ''): string
{
    return ' data-role="' . $role . '"' . ($etikete !== '' ? ' data-label="' . h($etikete) . '"' : '');
}

// --- Įrangos užimtumas kortelėms (artimiausios 14 dienų nuo rytojaus) ---
function uzimtumas(int $uzimtuDienu): array
{
    return match (true) {
        $uzimtuDienu === 0 => ['', 'Laisva'],
        $uzimtuDienu >= 10 => ['busy', 'Užimta'],
        default => ['partial', 'Dalis dienų užimta'],
    };
}

require __DIR__ . '/logika.php';
require __DIR__ . '/uzduotys.php';
isvalyti_neapmoketas();          // 15 min. laikmatis tikrinamas kiekviename puslapyje
automatines_uzduotys_retai();    // kitos laiko taisyklės – kartą per minutę
