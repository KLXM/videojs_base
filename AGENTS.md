# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/videojs_base** ist der gemeinsame Kern des Video.js-Players für **REDAXO 5** (FriendsOfREDAXO/videojs),
**REDAXO 6** (KLXM/videojs) und **KLXM Studio**. Was für alle Hüllen gilt, gehört hierher – nach dem Muster von
klxm/consent_kit_base.

## Aufbau

- `src/Port/` + `src/Ports.php` – Schnittstellen zur Hülle: `Assets`, `Media`, `Texts` (Pflicht, `Ports::register()`),
  `Consent` (optional, `Ports::registerConsent()`). **Neue Pflicht-Methoden brechen alle Hüllen** – Neues als
  optionalen Port oder mit Rückfall einführen und ankündigen.
- `src/Player.php` (Markup), `src/Source.php` (Erkennung), `src/Embed.php` (Editor-Inhalte), `src/Head.php` (Einbindung).
- `build/` – npm + esbuild, baut `dist/` (eingecheckt). `dist/videojs.js` lädt Player, Skins und Deutsch sofort,
  Anbieter (YouTube, Vimeo, HLS) erst, wenn ein solches Element im DOM erscheint.
- `src/SelfTest.php` + `bin/selftest` (mit `Testing\MemoryPorts`, ohne Host).

## Regeln

- **PHP ≥ 8.4**, keine Abhängigkeiten. Kommentare und Commits englisch, Doku deutsch.
- **CSP:** kein Inline-Code, keine `style`-Attribute (Seitenverhältnis über Klassen, Farben über `--videojs-*`).
- **Datenschutz:** YouTube/Vimeo nie vor Einwilligung oder Klick laden: `preload="none"`, mit Consent-Port im
  Platzhalter; Standbilder nur vom eigenen Server (Consent-Port `poster()`), nie direkt vom Anbieter.
- **Barrierefreiheit:** Titel an jedem Player, Untertitel/Kapitel als `<track>`, Oberfläche in der Sprache der Seite
  (`<media-i18n>`). Keine Autoplay-Videos mit Ton.
- Video.js-Version nur über `build/package.json` ändern, danach `npm run build` und `dist/` mit committen.

## Prüfen vor dem Commit

- `php bin/selftest` – 0 Fehler; neue Funktion = neue Prüfung.
- `cd build && npm ci && npm run build` – `git status dist/` sauber (prüft auch die CI).
- Player im Browser einer Hülle testen (Datei, Audio, YouTube nach Einwilligung, Tastatur, hell/dunkel).

## CSP-Patches

`build/csp-patches.mjs` stellt `<style>`/`style=""` von Video.js auf CSSOM um. Bricht der Build nach einem
Video.js-Update mit „pattern not found“ ab: die genannte Stelle in `node_modules/@videojs/…` ansehen, Muster anpassen,
im Browser mit `style-src 'self'` prüfen (keine `securitypolicyviolation`-Ereignisse).
