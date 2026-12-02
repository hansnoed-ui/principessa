<?php
// Vorlage für die Einstellungen der Bestellabwicklung.
// Auf Hostpoint als «principesse-config.php» direkt in den Hauptordner /home/upatokel/ legen
// (neben «www», also nicht im Web erreichbar) und die Werte ausfüllen. Die echte Datei kommt nie ins Repo.
return [
  // Wohin die Bestellungen gemeldet werden
  'an'          => 'bestellungen@principesse.ch',
  // Absender der Mails (muss eine principesse.ch-Adresse sein, sonst landen die Mails im Spam)
  'von'         => 'bestellungen@principesse.ch',
  'von_name'    => 'Principesse',
  // Die Datenbank: eine einzige Datei, ausserhalb des Web-Ordners
  'datenbank'   => __DIR__ . '/principesse-bestellungen.sqlite',
  // Passwort für die Übersicht (admin/): Hier den Hash eintragen, den passwort.php ausgibt
  'passwort_hash' => '',
  // Von welchen Seiten Bestellungen angenommen werden
  'erlaubt'     => ['https://principesse.ch', 'https://www.principesse.ch'],
  // Versand über den Hostpoint-Mailserver mit Anmeldung (sonst lehnt Hostpoint die Mails ab)
  'smtp_host'     => 'asmtp.mail.hostpoint.ch',
  'smtp_port'     => 587,
  'smtp_benutzer' => 'katharina.strickler@principesse.ch',
  'smtp_passwort' => 'HIER-DAS-POSTFACH-PASSWORT',
  // Bestätigungsmail an die Kundin schicken?
  'bestaetigung' => true,
];
