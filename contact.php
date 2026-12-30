<?php
/**
 * Formularz "Zapytaj o termin" – Kancelaria Notarialna Tadeusz Stanisławek
 * Wysyła wiadomość na adres kancelarii. Hosting: OVH (funkcja mail()).
 */
declare(strict_types=1);
date_default_timezone_set('Europe/Warsaw');

const RECIPIENT   = 'stanislawek@notar.pl';
const FROM_EMAIL  = 'formularz@stanislawek-notariusz.pl';
const FROM_NAME   = 'Formularz – stanislawek-notariusz.pl';
const SITE        = 'https://stanislawek-notariusz.pl';
const RATE_MAX    = 5;      // wiadomości z jednego IP
const RATE_WINDOW = 3600;   // w ciągu godziny
const MIN_SECONDS = 3;      // minimalny czas wypełniania (ochrona przed botami)

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && str_contains((string)$_SERVER['HTTP_ACCEPT'], 'application/json');

function respond(bool $ok, string $error = ''): never {
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$ok) { http_response_code(400); }
        echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . SITE . '/' . ($ok ? '?wyslano=1' : '?blad=1') . '#formularz', true, 303);
    }
    exit;
}

function field(string $name, int $max): string {
    $v = isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[^\P{C}\n\t]/u', '', $v) ?? '';   // usuń znaki sterujące
    $v = trim($v);
    return mb_substr($v, 0, $max, 'UTF-8');
}

function oneLine(string $v): string {
    return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . SITE . '/#formularz', true, 303);
    exit;
}

// --- Ochrona przed spamem ---
if (field('website', 200) !== '') { respond(true); }                // honeypot: udajemy sukces
$ts = (int)field('ts', 20);
if ($ts > 0 && (time() - $ts) < MIN_SECONDS) { respond(true); }   // zbyt szybko = bot

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rateFile = sys_get_temp_dir() . '/kn_rate_' . hash('sha256', $ip . 'stanislawek');
$hits = [];
if (is_readable($rateFile)) {
    $hits = array_filter(array_map('intval', explode(',', (string)file_get_contents($rateFile))), fn($t) => $t > time() - RATE_WINDOW);
}
if (count($hits) >= RATE_MAX) {
    respond(false, 'Wysłano zbyt wiele wiadomości. Prosimy o kontakt telefoniczny: 48 363 09 90 lub 513 775 403.');
}

// --- Dane ---
$name    = oneLine(field('imie', 100));
$phone   = oneLine(field('telefon', 30));
$email   = oneLine(field('email', 120));
$type    = oneLine(field('sprawa', 80));
$when    = oneLine(field('termin', 120));
$message = field('wiadomosc', 3000);
$consent = field('zgoda', 5) === '1';

$allowedTypes = [
    'Sprzedaż / zakup nieruchomości', 'Darowizna', 'Testament', 'Dziedziczenie (akt poświadczenia dziedziczenia)',
    'Pełnomocnictwo', 'Umowa majątkowa małżeńska', 'Spółka / przedsiębiorstwo',
    'Poświadczenie podpisu lub dokumentu', 'Depozyt notarialny', 'Inna sprawa',
];
if (!in_array($type, $allowedTypes, true)) { $type = 'Inna sprawa'; }

$errors = [];
if (mb_strlen($name) < 2)                                  { $errors[] = 'imię i nazwisko'; }
if (!preg_match('/^[0-9 +()\-]{9,30}$/', $phone))          { $errors[] = 'numer telefonu'; }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'adres e-mail'; }
if (mb_strlen($message) < 5)                               { $errors[] = 'treść wiadomości'; }
if (!$consent)                                             { $errors[] = 'zgodę na przetwarzanie danych'; }
if ($errors) {
    respond(false, 'Prosimy uzupełnić lub poprawić: ' . implode(', ', $errors) . '.');
}
if (preg_match_all('~https?://~i', $message) > 2) {
    respond(false, 'Wiadomość zawiera zbyt wiele linków.');
}

// --- Wiadomość ---
$subject = 'Zapytanie ze strony: ' . $type . ' – ' . $name;
$body = "Nowe zapytanie z formularza na stronie stanislawek-notariusz.pl\n"
      . str_repeat('-', 60) . "\n"
      . "Imię i nazwisko:     {$name}\n"
      . "Telefon:             {$phone}\n"
      . "E-mail:              " . ($email !== '' ? $email : '(nie podano)') . "\n"
      . "Rodzaj sprawy:       {$type}\n"
      . "Preferowany termin:  " . ($when !== '' ? $when : '(nie podano)') . "\n"
      . str_repeat('-', 60) . "\n"
      . "Wiadomość:\n\n{$message}\n\n"
      . str_repeat('-', 60) . "\n"
      . "Wysłano: " . date('Y-m-d H:i') . " · zgoda na przetwarzanie danych: TAK\n";

$headers = [
    'From: ' . mb_encode_mimeheader(FROM_NAME, 'UTF-8', 'B') . ' <' . FROM_EMAIL . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: stanislawek-notariusz.pl',
];
if ($email !== '') {
    $headers[] = 'Reply-To: ' . mb_encode_mimeheader($name, 'UTF-8', 'B') . ' <' . $email . '>';
}

$sent = mail(RECIPIENT, mb_encode_mimeheader($subject, 'UTF-8', 'B'), $body, implode("\r\n", $headers), '-f' . FROM_EMAIL);

if (!$sent) {
    respond(false, 'Nie udało się wysłać wiadomości. Prosimy o kontakt telefoniczny: 48 363 09 90 lub 513 775 403.');
}

$hits[] = time();
@file_put_contents($rateFile, implode(',', $hits), LOCK_EX);
respond(true);
