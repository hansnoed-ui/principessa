<?php
// Übersicht für Katharina: alle Bestellungen, Status ändern, Notiz. Mit Passwort geschützt.
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';
session_set_cookie_params(['httponly' => true, 'secure' => true, 'samesite' => 'Strict']);
session_start();
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
$c = einstellungen();

if (isset($_POST['abmelden'])) { session_destroy(); header('Location: ./'); exit; }
if (isset($_POST['passwort'])) {
  usleep(400000);
  if ($c['passwort_hash'] && password_verify((string)$_POST['passwort'], $c['passwort_hash'])) {
    session_regenerate_id(true); $_SESSION['drin'] = true; $_SESSION['token'] = bin2hex(random_bytes(16));
    header('Location: ./'); exit;
  }
  $fehler = 'Das Passwort stimmt nicht.';
}
$drin = !empty($_SESSION['drin']);

if ($drin && isset($_POST['id'], $_POST['token']) && hash_equals($_SESSION['token'], (string)$_POST['token'])) {
  $status = (string)($_POST['status'] ?? '');
  if (isset(STATUS[$status])) db()->prepare('UPDATE bestellungen SET status = ?, notiz = ? WHERE id = ?')
    ->execute([$status, mb_substr(trim((string)($_POST['notiz'] ?? '')), 0, 2000), (int)$_POST['id']]);
  header('Location: ./' . (isset($_GET['filter']) ? '?filter=' . urlencode((string)$_GET['filter']) : '') . '#b' . (int)$_POST['id']); exit;
}
$filter = (string)($_GET['filter'] ?? 'offen');
?><!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Bestellungen · Principesse</title>
<style>
  :root { --tinte:#1b1846; --papier:#fbf8f3; --lila:#7b4f9e; --rand:#e4dccd; }
  * { box-sizing: border-box; }
  body { margin:0; font:16px/1.45 system-ui, sans-serif; background:var(--papier); color:var(--tinte); }
  main { max-width: 760px; margin: 0 auto; padding: 20px 16px 60px; }
  h1 { font-size: 1.4rem; margin: 0 0 12px; }
  nav { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
  nav a { padding:6px 12px; border-radius:999px; border:1px solid var(--rand); color:inherit; text-decoration:none; }
  nav a.an { background:var(--tinte); color:var(--papier); border-color:var(--tinte); }
  article { background:#fff; border:1px solid var(--rand); border-radius:12px; padding:14px 16px; margin-bottom:12px; }
  .kopf { display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; font-weight:600; }
  .status { font-size:.85rem; padding:2px 10px; border-radius:999px; background:#efe8f6; }
  .s-neu { background:#ffe3a8; } .s-verschickt { background:#d8eedd; } .s-storniert { background:#eee; color:#777; }
  pre { white-space:pre-wrap; font:inherit; margin:8px 0; }
  .klein { color:#6b6680; font-size:.9rem; }
  form.aendern { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-top:10px; }
  select, input, textarea, button { font:inherit; padding:8px 10px; border-radius:8px; border:1px solid var(--rand); }
  textarea { width:100%; }
  button { background:var(--lila); color:#fff; border:0; cursor:pointer; }
  .leer { padding:30px 0; text-align:center; color:#6b6680; }
  .anmelden { max-width:320px; margin:15vh auto; display:grid; gap:10px; }
  .fehler { color:#b3261e; }
</style></head><body><main>
<?php if (!$drin): ?>
  <form class="anmelden" method="post">
    <h1>Bestellungen</h1>
    <?php if (!empty($fehler)): ?><p class="fehler"><?= h($fehler) ?></p><?php endif ?>
    <input type="password" name="passwort" placeholder="Passwort" autocomplete="current-password" autofocus required>
    <button>Anmelden</button>
  </form>
<?php else:
  $wo = ['offen' => "status IN ('neu','bestaetigt','bezahlt')", 'alle' => '1=1'][$filter] ?? (isset(STATUS[$filter]) ? 'status = ' . db()->quote($filter) : '1=1');
  $liste = db()->query("SELECT * FROM bestellungen WHERE $wo ORDER BY id DESC")->fetchAll();
  $zahlen = db()->query('SELECT status, COUNT(*) n FROM bestellungen GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
  <div class="kopf"><h1>Bestellungen</h1><form method="post"><button name="abmelden" value="1" style="background:none;color:inherit;border:1px solid var(--rand)">Abmelden</button></form></div>
  <nav>
    <a href="?filter=offen" class="<?= $filter === 'offen' ? 'an' : '' ?>">Offen</a>
    <?php foreach (STATUS as $k => $t): ?><a href="?filter=<?= $k ?>" class="<?= $filter === $k ? 'an' : '' ?>"><?= $t ?> (<?= (int)($zahlen[$k] ?? 0) ?>)</a><?php endforeach ?>
    <a href="?filter=alle" class="<?= $filter === 'alle' ? 'an' : '' ?>">Alle</a>
  </nav>
  <?php if (!$liste): ?><p class="leer">Hier ist gerade nichts.</p><?php endif ?>
  <?php foreach ($liste as $b): ?>
    <article id="b<?= (int)$b['id'] ?>">
      <div class="kopf"><span><?= nummer((int)$b['id']) ?> · <?= h($b['name']) ?></span><span class="status s-<?= h($b['status']) ?>"><?= h(STATUS[$b['status']] ?? $b['status']) ?></span></div>
      <div class="klein">Eingang <?= h(date('d.m.Y, H:i', strtotime($b['eingang'] . ' UTC'))) ?> Uhr</div>
      <pre><?= h($b['posten']) ?></pre>
      <?php if ($b['wunsch']): ?><pre>Wünsche: <?= h($b['wunsch']) ?></pre><?php endif ?>
      <pre class="klein"><?= h($b['strasse']) ?>, <?= h($b['ort']) ?> · <a href="mailto:<?= h($b['email']) ?>?subject=<?= rawurlencode('Deine Bestellung ' . nummer((int)$b['id'])) ?>"><?= h($b['email']) ?></a></pre>
      <form class="aendern" method="post">
        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
        <select name="status"><?php foreach (STATUS as $k => $t): ?><option value="<?= $k ?>" <?= $b['status'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
        <textarea name="notiz" rows="2" placeholder="Notiz (nur für dich)"><?= h($b['notiz']) ?></textarea>
        <button>Speichern</button>
      </form>
    </article>
  <?php endforeach ?>
<?php endif ?>
</main></body></html>
