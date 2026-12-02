# Principesse auf Hostpoint

Seit Dezember 2026 läuft principesse.ch auf dem Hostpoint-Webspace. GitHub ist nur noch die Ablage:
Jede Änderung auf `main` wird von `.github/workflows/hostpoint.yml` automatisch per FTP hochgeladen
(Zugang `github@upatokel.myhostpoint.ch`, nur Ordner `www/principesse.ch`, Passwort als Secret `FTP_PASSWORD`).
Geht das einmal nicht, kann man den Inhalt des Repos (ohne `.github`, `hostpoint`, `werkzeug`) auch von Hand per FTP hochladen.

## Bestellungen

- `bestellung/index.php` nimmt die Bestellkarte an (JSON per POST), speichert sie in einer SQLite-Datei,
  schickt eine Mail an bestellungen@principesse.ch und eine Bestätigung an die Kundin.
- `bestellung/admin/` ist die Übersicht für Katharina (Passwort), mit Status Neu / Bestätigt / Bezahlt / Verschickt / Storniert und Notiz.
- Vor dem 15. Januar 2027 lässt sich nur mit `https://principesse.ch/?bestelltest` bestellen (zum Ausprobieren).

## Einrichten (einmalig)

1. `config.beispiel.php` als `principesse-config.php` in den Hauptordner `/home/upatokel/` legen (neben `www`, nicht im Web erreichbar). Dort liegt auch die Datenbank.
2. `https://principesse.ch/bestellung/passwort.php` öffnen, Passwort wählen, Hash in die Einstellungen eintragen. Danach ist die Seite gesperrt.
3. Bei `smtp_passwort` das Passwort des Postfachs katharina.strickler@principesse.ch eintragen. Die Mails gehen über
   `asmtp.mail.hostpoint.ch` mit Anmeldung hinaus; direkt vom Webserver verschickte principesse.ch-Mails lehnt Hostpoint ab
   («rejected based on sender policy»). Wird das Postfach-Passwort geändert, muss es auch hier angepasst werden.
4. Die echte `principesse-config.php` und die Datenbank kommen nie ins Repo.
