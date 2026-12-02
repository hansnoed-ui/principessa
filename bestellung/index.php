<?php
// Nimmt eine Bestellung der Bestellkarte von principesse.ch an (POST, JSON),
// speichert sie, meldet sie an Katharina und schickt der Kundin eine Bestätigung.
declare(strict_types=1);
require __DIR__ . '/lib.php';

$c = einstellungen();
$herkunft = $_SERVER['HTTP_ORIGIN'] ?? '';
// Erlaubt: die eigene Seite (gleiche Adresse) und die Adressen aus den Einstellungen
$erlaubt = $herkunft === '' || parse_url($herkunft, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)
  || in_array($herkunft, $c['erlaubt'], true);
if ($herkunft && $erlaubt) {
  header('Access-Control-Allow-Origin: ' . $herkunft);
  header('Vary: Origin');
  header('Access-Control-Allow-Methods: POST');
  header('Access-Control-Allow-Headers: Content-Type');
}
header('Content-Type: application/json; charset=UTF-8');
function antwort(int $code, array $daten): never { http_response_code($code); echo json_encode($daten, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') antwort(204, []);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') antwort(405, ['ok' => false, 'fehler' => 'Nur POST']);
if (!$erlaubt) antwort(403, ['ok' => false, 'fehler' => 'Herkunft nicht erlaubt']);

$roh = file_get_contents('php://input', false, null, 0, 20000);
$d = json_decode((string)$roh, true);
if (!is_array($d)) antwort(400, ['ok' => false, 'fehler' => 'Ungültige Daten']);

// Falle für Spam-Programme: dieses Feld ist auf der Seite unsichtbar und bleibt bei Menschen leer
if (!empty($d['website'])) antwort(200, ['ok' => true, 'nummer' => 'P-0000']);

$feld = fn(string $k, int $max) => trim(mb_substr((string)($d[$k] ?? ''), 0, $max));
$name = $feld('name', 120); $email = $feld('email', 160); $strasse = $feld('strasse', 160); $ort = $feld('ort', 120); $wunsch = $feld('wunsch', 2000);
$posten = array_values(array_filter(array_map(fn($z) => trim(mb_substr((string)$z, 0, 300)), (array)($d['posten'] ?? []))));
if (!$name || !$strasse || !$ort || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$posten || count($posten) > 10)
  antwort(422, ['ok' => false, 'fehler' => 'Bitte alle Angaben ausfüllen']);

// Höchstens 5 Bestellungen pro Stunde von derselben Adresse
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$db = db();
$q = $db->prepare("SELECT COUNT(*) FROM bestellungen WHERE ip = ? AND eingang > datetime('now', '-1 hour')");
$q->execute([$ip]);
if ((int)$q->fetchColumn() >= 5) antwort(429, ['ok' => false, 'fehler' => 'Zu viele Bestellungen, bitte später nochmals versuchen']);

$db->prepare("INSERT INTO bestellungen (eingang, name, email, strasse, ort, wunsch, posten, ip) VALUES (datetime('now'), ?, ?, ?, ?, ?, ?, ?)")
   ->execute([$name, $email, $strasse, $ort, $wunsch, implode("\n", $posten), $ip]);
$nr = nummer((int)$db->lastInsertId());

$liste = implode("\n", array_map(fn($p) => "– $p", $posten));
$adresse = "$name\n$strasse\n$ort\n$email";
$wunschText = $wunsch ? "\nWünsche: $wunsch\n" : '';

// An Katharina
mail_senden($c['an'], "Neue Bestellung $nr", "Liebe Katharina\n\nEs ist eine neue Bestellung eingegangen ($nr):\n\n$liste\n$wunschText\n$adresse\n\nAlle Bestellungen: https://{$_SERVER['HTTP_HOST']}/admin/\n", $email);

// Bestätigung an die Kundin
if ($c['bestaetigung'])
  mail_senden($email, "Deine Bestellung bei Principesse ($nr)", "Liebe/r $name\n\nHerzlichen Dank für deine Bestellung! Sie ist gut angekommen:\n\n$liste\n$wunschText\nLieferadresse:\n$name\n$strasse\n$ort\n\nIch melde mich bald bei dir mit allem Weiteren.\n\nHerzliche Grüsse\nKatharina Strickler\nprincipesse.ch\n", $c['an']);

antwort(200, ['ok' => true, 'nummer' => $nr]);
