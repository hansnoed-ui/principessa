// Bestellkarte: öffnet sich unter der Wiese, zeigt Glückskarte, Tasche und Shirt zum Anwählen,
// darunter das Formular. Wer weit genug hinaufscrollt, klappt sie wieder zu.
import { zeichne, imBild } from './figur.js';

// Bestellungen gehen an die Bestellabwicklung auf Hostpoint (bestellung/index.php).
// Klappt das nicht (z.B. ohne Verbindung), öffnet sich als Ersatz das Mailprogramm an diese Adresse.
const ZIEL = 'bestellung/';
const AN = 'bestellungen@principesse.ch';
// Ab diesem Tag lassen sich Bestellungen abschicken; vorher kann man alles auswählen und ausfüllen
const AB = new Date(2027, 0, 15);   // 15. Januar 2027 (Monate zählen ab 0)
// Zum Ausprobieren vor dem Start: Seite mit ?bestelltest öffnen, dann lässt sich schon jetzt bestellen
const offen = () => new Date() >= AB || new URLSearchParams(location.search).has('bestelltest');

const karte = document.getElementById('bestellkarte');
const link = document.querySelector('.bestellen');
const form = karte.querySelector('form');
const reduziert = matchMedia('(prefers-reduced-motion: reduce)').matches;

// Die erste Principessa als Bild für das Shirt
{
  const c = document.createElement('canvas'); c.width = c.height = 600;
  const { cx, by, s } = imBild(600); zeichne(c.getContext('2d'), cx, by, s, 5.4);
  const url = c.toDataURL('image/png');
  karte.querySelectorAll('image[data-principessa="1"]').forEach(i => i.setAttribute('href', url));
}

function oeffnen() {
  if (!karte.hidden) { karte.scrollIntoView({ behavior: reduziert ? 'auto' : 'smooth', block: 'start' }); return; }
  karte.hidden = false;
  document.documentElement.classList.add('karte-offen');
  link.setAttribute('aria-expanded', 'true');
  requestAnimationFrame(() => {
    karte.classList.add('offen');
    karte.scrollIntoView({ behavior: reduziert ? 'auto' : 'smooth', block: 'start' });
    dispatchEvent(new Event('resize'));
  });
}
function schliessen() {
  karte.classList.remove('offen');
  karte.hidden = true;
  document.documentElement.classList.remove('karte-offen');
  link.setAttribute('aria-expanded', 'false');
  dispatchEvent(new Event('resize'));
}
link.addEventListener('click', e => { e.preventDefault(); oeffnen(); });
karte.querySelector('.zu').addEventListener('click', () => { schliessen(); link.focus({ preventScroll: true }); });

// Ganz weggescrollt (die Karte liegt komplett unterhalb des Bildschirms): wieder zuklappen
new IntersectionObserver(([e]) => {
  if (karte.hidden || e.isIntersecting) return;
  if (e.boundingClientRect.top > innerHeight) schliessen();
}).observe(karte);

// Auswahl: Wer eine Option berührt, wählt das Produkt mit an. Die Bilder zeigen die Wahl live.
const produkte = [...karte.querySelectorAll('.produkt')];
const wert = n => form.querySelector(`input[name="${n}"]:checked`)?.value;
function funkeln(p) {
  if (reduziert) return;
  const bild = p.querySelector('.bild'), r = bild.getBoundingClientRect(), pr = p.getBoundingClientRect();
  for (let i = 0; i < 14; i++) {
    const s = document.createElement('i'); s.className = 'funkelstern';
    s.style.left = (r.left - pr.left + r.width * (.15 + Math.random() * .7)) + 'px';
    s.style.top = (r.top - pr.top + r.height * (.1 + Math.random() * .7)) + 'px';
    s.style.setProperty('--d', Math.round(Math.random() * 350) + 'ms');
    s.style.setProperty('--g', (.6 + Math.random() * .8).toFixed(2));
    s.addEventListener('animationend', () => s.remove());
    p.append(s);
  }
}
// Bis zum Start der Bestellungen zaubert sich beim Klick auf «Bestellung senden» die Meldung auf:
// Wort für Wort aus Glitzer, an der Stelle des Klicks, und vergeht wieder.
const MELDUNG = 'Bestellungen ab dem 15. Januar 2027 möglich';
const innen = karte.querySelector('.karte-innen');
let meldung = null, meldungUhr = 0;
function aufzaubern(x, y) {
  if (offen()) return;
  const r = innen.getBoundingClientRect();
  if (x == null) { const b = form.querySelector('.senden').getBoundingClientRect(); x = b.left + b.width / 2; y = b.top; }
  if (!meldung) {
    meldung = document.createElement('p'); meldung.className = 'zauber-meldung'; meldung.setAttribute('role', 'status');
    innen.append(meldung);
  }
  meldung.innerHTML = MELDUNG.split(' ').map((w, i) => `<span style="--i:${i}">${w}</span>`).join(' ')
    + Array.from({ length: 12 }, (_, i) => `<i style="--x:${(Math.random() * 100).toFixed(1)}%;--y:${(Math.random() * 100).toFixed(1)}%;--d:${Math.round(Math.random() * 500)}ms;--g:${(.6 + Math.random() * .8).toFixed(2)}"></i>`).join('');
  // über dem Klick, innerhalb der Karte
  const breite = meldung.offsetWidth;   // so breit wie der Satz, höchstens die Karte
  meldung.style.left = Math.max(12, Math.min(r.width - breite - 12, x - r.left - breite / 2)) + 'px';
  meldung.style.top = Math.max(8, y - r.top - 70) + 'px';
  meldung.classList.remove('an'); void meldung.offsetWidth; meldung.classList.add('an');
  clearTimeout(meldungUhr); meldungUhr = setTimeout(() => meldung.classList.remove("an"), 6500);
}
// Den Hinweis auf das Datum zeigt die Karte oben; die Glitzermeldung kommt nur beim Klick auf «Bestellung senden»
if (offen()) karte.querySelector('.ab-datum')?.remove();

function zeigen() {
  for (const p of produkte) p.classList.toggle('gewaehlt', p.querySelector('.wahl input').checked);
  // Kartenstapel nach Setgrösse
  const n = { '3er-Set': 2, '5er-Set': 4, '10er-Set': 6 }[wert('karte-set')] || 0;
  karte.querySelectorAll('.stapel').forEach(s => s.style.display = 6 - +s.dataset.i <= n ? '' : 'none');
  // Tasche wächst mit der Grösse
  karte.querySelector('.tasche-koerper').style.transform = wert('tasche-groesse') === 'klein' ? 'translate(18px, 30px) scale(.82)' : '';
  // Shirt: Farbe und Motiv
  const farben = { Weiss: '#fbf8f3', Rosa: '#f2c4d2', Hellblau: '#b4d2f4', Nachtblau: '#1e1a4c', Schwarz: '#1b1a1d' };
  karte.querySelector('.shirt-stoff').setAttribute('fill', farben[wert('shirt-farbe')] || '#fbf8f3');
  karte.querySelectorAll('.motiv').forEach(g => g.style.display = g.dataset.motiv === wert('shirt-motiv') ? '' : 'none');
  // Tasche: Farbe (Stoff, Henkel etwas dunkler) und Motiv
  const tasche = { Lila: ['#7b4f9e', '#5a3780'], Nachtblau: ['#1e1a4c', '#14112f'], Rosa: ['#f2c4d2', '#d79fb1'], Natur: ['#ece3d0', '#c8b894'], Schwarz: ['#1b1a1d', '#000000'] }[wert('tasche-farbe')] || ['#7b4f9e', '#5a3780'];
  karte.querySelector('.tasche-stoff').setAttribute('fill', tasche[0]);
  karte.querySelector('.tasche-stoff').setAttribute('stroke', tasche[1]);
  karte.querySelector('.tasche-henkel').setAttribute('stroke', tasche[1]);
  karte.querySelectorAll('.tasche-motiv').forEach(g => g.style.display = g.dataset.motiv === (wert('tasche-motiv') || 'Hund') ? '' : 'none');
}
form.addEventListener('change', e => {
  const p = e.target.closest('.produkt'); if (!p) return;
  const box = p.querySelector('.wahl input');
  if (e.target !== box && !box.checked) box.checked = true;
  if (box.checked && (e.target === box || !p.classList.contains('gewaehlt'))) funkeln(p);
  form.querySelector('.hinweis-fehler').hidden = true;
  zeigen();
});
zeigen();

form.addEventListener('submit', e => {
  e.preventDefault();
  // Vor dem Start: nur die Glitzermeldung am Knopf, ohne Fehlermeldungen
  if (!offen()) { aufzaubern(); return; }
  const hinweis = form.querySelector('.hinweis-fehler');
  const gewaehlt = produkte.filter(p => p.querySelector('.wahl input').checked);
  if (!gewaehlt.length) { hinweis.textContent = 'Bitte wähle mindestens etwas aus: Karten, Tasche oder Shirt.'; hinweis.hidden = false; karte.querySelector('.produkte').scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
  if (!form.reportValidity()) return;
  hinweis.hidden = true;
  const d = new FormData(form);
  const posten = gewaehlt.map(p => ({
    karte: `Karten (Postkarten A6), ${d.get('karte-set')}`,
    tasche: `Tasche, ${d.get('tasche-farbe')}, ${d.get('tasche-groesse')}, ${d.get('tasche-anzahl')}, Motiv ${d.get('tasche-motiv')}`,
    shirt: `Shirt, ${d.get('shirt-farbe')}, Grösse ${d.get('shirt-groesse')}, Motiv ${d.get('shirt-motiv')}`,
  })[p.dataset.id]);
  const danke = form.querySelector('.danke'), knopf = form.querySelector('.senden');
  const perMail = () => {
    const text = [
      'Liebe Katharina', '',
      'ich möchte gerne Principesse bestellen:', ...posten.map(z => `– ${z}`), '',
      d.get('wunsch') ? `Wünsche: ${d.get('wunsch')}` : null, d.get('wunsch') ? '' : null,
      d.get('name'), d.get('strasse'), d.get('ort'), d.get('email'),
    ].filter(z => z !== null).join('\n');
    location.href = `mailto:${AN}?subject=${encodeURIComponent('Bestellung Principesse')}&body=${encodeURIComponent(text)}`;
    danke.textContent = 'Dein Mailprogramm öffnet sich mit der fertigen Bestellung. Du musst sie nur noch abschicken.';
    danke.hidden = false;
  };
  knopf.disabled = true;
  fetch(ZIEL, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ posten, name: d.get('name'), email: d.get('email'), strasse: d.get('strasse'), ort: d.get('ort'), wunsch: d.get('wunsch'), website: d.get('website') }),
  })
    .then(r => r.json().catch(() => ({})).then(j => ({ r, j })))
    .then(({ r, j }) => {
      if (r.ok && j.ok) {
        danke.textContent = `Herzlichen Dank! Deine Bestellung ${String(j.nummer).replace("-", "\u2011")} ist angekommen. Du bekommst gleich eine Bestätigung per Mail.`;
        danke.hidden = false;
        form.querySelectorAll('.felder input, .felder textarea').forEach(f => f.value = '');
      } else if (r.status === 422 || r.status === 429) {
        hinweis.textContent = j.fehler || 'Das hat nicht geklappt. Bitte versuche es nochmals.'; hinweis.hidden = false;
      } else perMail();
    })
    .catch(perMail)
    .finally(() => { knopf.disabled = false; });
});
