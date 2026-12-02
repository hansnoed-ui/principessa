<?php
// Gemeinsame Teile: Einstellungen, Datenbank, Mail
declare(strict_types=1);

function einstellungen(): array {
  static $c = null;
  if ($c === null) {
    // Die Einstellungen liegen ausserhalb des Web-Ordners: eine oder zwei Ebenen über der Website
    foreach ([dirname(__DIR__, 2), dirname(__DIR__, 3)] as $ordner) {
      if (is_file($pfad = $ordner . '/principesse-config.php')) { $c = require $pfad; break; }
    }
    if ($c === null) { http_response_code(500); exit('Einstellungen fehlen'); }
  }
  return $c;
}

function db(): PDO {
  static $db = null;
  if ($db) return $db;
  $db = new PDO('sqlite:' . einstellungen()['datenbank'], null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $db->exec('CREATE TABLE IF NOT EXISTS bestellungen (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    eingang TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT "neu",
    name TEXT NOT NULL, email TEXT NOT NULL, strasse TEXT NOT NULL, ort TEXT NOT NULL,
    wunsch TEXT, posten TEXT NOT NULL, notiz TEXT, ip TEXT
  )');
  return $db;
}

const STATUS = ['neu' => 'Neu', 'bestaetigt' => 'Bestätigt', 'bezahlt' => 'Bezahlt', 'verschickt' => 'Verschickt', 'storniert' => 'Storniert'];

function nummer(int $id): string { return 'P-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

function mail_senden(string $an, string $betreff, string $text, ?string $antwortAn = null): bool {
  $c = einstellungen();
  $kopf = [
    'From' => sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($c['von_name']), $c['von']),
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
    'MIME-Version' => '1.0',
  ];
  if ($antwortAn) $kopf['Reply-To'] = $antwortAn;
  return mail($an, '=?UTF-8?B?' . base64_encode($betreff) . '?=', $text, $kopf, '-f' . $c['von']);
}

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
