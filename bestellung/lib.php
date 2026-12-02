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

// Mails gehen über den Hostpoint-Mailserver mit Anmeldung (SMTP), damit sie als echte
// principesse.ch-Mails gelten. Direkt vom Webserver (mail()) lehnt Hostpoint sie ab.
function mail_senden(string $an, string $betreff, string $text, ?string $antwortAn = null): bool {
  $c = einstellungen();
  $kopf = [
    'Date' => date(DATE_RFC2822),
    'From' => sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($c['von_name']), $c['von']),
    'To' => $an,
    'Subject' => '=?UTF-8?B?' . base64_encode($betreff) . '?=',
    'Message-ID' => sprintf('<%s@principesse.ch>', bin2hex(random_bytes(12))),
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
  ];
  if ($antwortAn) $kopf['Reply-To'] = $antwortAn;
  if (empty($c['smtp_host'])) {   // ohne SMTP-Angaben: wie früher über den Webserver
    $an2 = $kopf['To']; $betreff2 = $kopf['Subject']; unset($kopf['To'], $kopf['Subject'], $kopf['Date']);
    return mail($an2, $betreff2, chunk_split(base64_encode($text)), $kopf, '-f' . $c['von']);
  }
  $nachricht = '';
  foreach ($kopf as $k => $v) $nachricht .= "$k: $v\r\n";
  $nachricht .= "\r\n" . chunk_split(base64_encode($text), 76, "\r\n");
  try {
    smtp_senden($c, $c['von'], $an, $nachricht);
    return true;
  } catch (Throwable $e) {
    error_log('Principesse-Mail an ' . $an . ' fehlgeschlagen: ' . $e->getMessage());
    return false;
  }
}

function smtp_senden(array $c, string $von, string $an, string $nachricht): void {
  $port = (int)($c['smtp_port'] ?? 587);
  $verbindung = ($port === 465 ? 'ssl://' : 'tcp://') . $c['smtp_host'] . ':' . $port;
  $s = @stream_socket_client($verbindung, $nr, $fehler, 15);
  if (!$s) throw new RuntimeException("Keine Verbindung zu $verbindung: $fehler");
  stream_set_timeout($s, 15);
  $lesen = function (int $erwartet) use ($s): string {
    $antwort = '';
    while (($zeile = fgets($s, 1024)) !== false) {
      $antwort .= $zeile;
      if (strlen($zeile) < 4 || $zeile[3] !== '-') break;
    }
    if ((int)substr($antwort, 0, 3) !== $erwartet) throw new RuntimeException('SMTP: ' . trim($antwort));
    return $antwort;
  };
  $sagen = function (string $befehl, int $erwartet) use ($s, $lesen): string {
    fwrite($s, $befehl . "\r\n");
    return $lesen($erwartet);
  };
  try {
    $lesen(220);
    $sagen('EHLO principesse.ch', 250);
    if ($port !== 465 && ($c['smtp_starttls'] ?? true)) {
      $sagen('STARTTLS', 220);
      if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT))
        throw new RuntimeException('STARTTLS fehlgeschlagen');
      $sagen('EHLO principesse.ch', 250);
    }
    $sagen('AUTH LOGIN', 334);
    $sagen(base64_encode($c['smtp_benutzer']), 334);
    $sagen(base64_encode($c['smtp_passwort']), 235);
    $sagen("MAIL FROM:<$von>", 250);
    $sagen("RCPT TO:<$an>", 250);
    $sagen('DATA', 354);
    // Zeilen, die mit einem Punkt beginnen, verdoppeln (SMTP-Regel)
    $sagen(preg_replace('/^\./m', '..', $nachricht) . "\r\n.", 250);
    $sagen('QUIT', 221);
  } finally {
    fclose($s);
  }
}

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
