<?php
// Einmal aufrufen, Passwort eingeben, den angezeigten Hash in principesse-config.php eintragen.
// Sobald dort ein Passwort eingetragen ist, macht diese Seite nichts mehr.
require __DIR__ . '/lib.php';
if (einstellungen()['passwort_hash'] !== '') { http_response_code(404); exit; }
$hash = isset($_POST['p']) && strlen($_POST['p']) >= 10 ? password_hash($_POST['p'], PASSWORD_DEFAULT) : null;
?><!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Passwort</title>
<form method="post" style="font:16px system-ui;max-width:420px;margin:10vh auto;display:grid;gap:10px">
<label>Neues Passwort für die Übersicht (mind. 10 Zeichen)<br><input type="password" name="p" required minlength="10" style="width:100%;padding:8px"></label>
<button style="padding:8px">Hash erzeugen</button>
<?php if ($hash): ?><p>In die Einstellungen bei <code>passwort_hash</code> eintragen:</p><textarea readonly rows="3" style="width:100%"><?= htmlspecialchars($hash) ?></textarea><p>Danach ist diese Seite gesperrt.</p><?php endif ?>
</form>
