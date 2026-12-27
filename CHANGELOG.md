# Changelog

## 1.0.0-beta.13 – 2026-12-28

- iPhone/iPad: Videos mit Untertiteln, Kapiteln oder Vorschaubildern starten wieder. Safari auf iOS lud die Datei, spielte aber nicht ab, solange `<track>`-Elemente im `<video>` standen (auch ohne Video.js; WebKit hält den Ladezustand an, bis alle Spuren geladen sind, und lud sie nie). Der Player gibt die Spuren jetzt in `<template data-videojs-tracks>` aus, das Skript hängt sie beim Start an – Untertitel-Auswahl erscheint dann wie gewohnt.

## 1.0.0-beta.12 – 2026-12-08

- Neuer optionaler Port `Stills` (`Ports::registerStills()`): Standbilder für YouTube und Vimeo ohne consent_kit (#9). Bisher zeigte der Player ohne Consent-Port bis zum Abspielen eine schwarze Fläche. Reihenfolge: eigenes Standbild im Aufruf, dann der Consent-Port (consent_kit holt die Bilder, wenn er aktiv ist), erst dann der Stills-Port. Die Hülle holt das Bild auf dem Server und liefert es von der eigenen Domain aus.

## 1.0.0-beta.11 – 2026-12-03

- `Design::VARIABLES` kennt `fit` (Typ `keyword`, Standard `cover`); erlaubte Wörter in `Design::KEYWORDS` (`cover`, `contain`). `clean()`, `css()` und `file()` schreiben damit auch `--videojs-fit` – Design-Seiten und Konfiguration der Hüllen zeigen es von selbst.

## 1.0.0-beta.10 – 2026-12-03

- Audio-Player folgt den Ecken des Players (`--videojs-radius`, Standard eckig) statt der festen Pillenform der Skin.

## 1.0.0-beta.9 – 2026-12-03

- **Strenge CSP** (`style-src` ohne `'unsafe-inline'`): Das Bundle erzeugt keine `<style>`-Elemente und `style`-Attribute mehr. Globale Regeln der Skins, Standbild/Vorschaubild und die Icons (Lade-Kreisel) nutzen jetzt Constructable Stylesheets (`adoptedStyleSheets`), Positionen von Reglern und Menüs `element.style`. Vorher ~60–95 CSP-Meldungen je Seite. Umgesetzt als Build-Patch (`build/csp-patches.mjs`), der bei einem Video.js-Update abbricht, wenn die Stellen sich ändern.

## 1.0.0-beta.8 – 2026-12-03

- Standard ohne Rundungen: `--videojs-radius` ist ohne Angabe `0px` (Video.js rundet sonst mit 28px).
- Keine Balken mehr: Standbild und Video füllen den Player (`--videojs-fit: cover`, umstellbar auf `contain`); im Vollbild bleibt alles sichtbar.
- Seitenverhältnis ohne `ratio()` aus Breite/Höhe der Datei im Medienpool (`Player::nearestRatio()`).

## 1.0.0-beta.7 – 2026-12-03

- `Embed::rewrite()`: Nur `<video>` mit `controls` wird zum Player. Videos ohne Bedienelemente sind Hintergrund- oder Deko-Videos (Hero, `autoplay muted loop`) und bleiben unverändert. Editor-Videos aus TinyMCE-Mediendialogen haben `controls`.
- Ausstieg je Element: `data-videojs="off"` oder `data-no-videojs` an `<video>`, `<oembed>` oder `<iframe>`.

## 1.0.0-beta.6 – 2026-12-03

- `Design::file($dir, $werte)`: schreibt die Gestaltung als `videojs-design-{prüfsumme}.css` (strenge CSP: keine Inline-Styles), entfernt ältere Dateien, liefert den Dateinamen (null ohne Werte). `Head::inject($html, $designUrl)` / `Head::tags($designUrl)` binden sie per `<link>` ein.
- Selbsttest: 46 Prüfungen.

## 1.0.0-beta.5 – 2026-12-03

- **Gestaltung** (`Design`): Variablen `accent`, `accent-text`, `radius`, `border`, `focus`, `font`, `scale` mit Prüfung (`clean()`) und CSS (`css()`) – Grundlage für die Design-Seiten der Hüllen. `scale` steuert die Größe der Bedienelemente (`--media-scale-unit`).
- **Skins:** `default` (Milchglas) und `neutral` (schlicht), `Player::skin()` und `Player::defaults(['skin' => …])` für den Standard der Hülle. Die Neutral-Skins lädt das Bundle nur, wenn eine Seite sie nutzt.
- Selbsttest: 43 Prüfungen.

## 1.0.0-beta.4 – 2026-12-03

- Standbild am Player (`<video-player poster>`): Die Skin zeigt nur das Standbild des Players. Bei Dateien fiel das nicht auf (der Browser zeigt sein eigenes `poster` am `<video>`), YouTube/Vimeo blieben nach der Einwilligung schwarz. `poster` am `<video>` bleibt für den Fall ohne JavaScript.
- Selbsttest: 39 Prüfungen.

## 1.0.0-beta.3 – 2026-12-03

- Platzhalter zeigt das Standbild: Der Player gibt das Standbild aus `Consent::poster()` auch an `Consent::wrap()` weiter – Einwilligungsverwaltungen (consent_kit) finden es sonst nur in iframes, nicht in `<youtube-video>`.

## 1.0.0-beta.2 – 2026-12-03

- `Embed::rewrite()`: Stand ein YouTube/Vimeo-Player vor einem `<video>` aus dem Editor, blieb das Video unverändert – die Suche nach `<video` traf `<video-skin` des neuen Players. Jetzt nur noch echte `<video>`-Elemente.
- Selbsttest: 38 Prüfungen.

## 1.0.0-beta.1 – 2026-12-03

- Erster Entwurf des gemeinsamen Kerns für REDAXO 5, REDAXO 6 und KLXM Studio auf Basis von **Video.js 10.7.1**
  (Web Components, Apache-2.0).
- `Player`: Markup für Dateien (mehrere Quellen, Standbild, Untertitel/Kapitel, Vorschaubilder auf der Zeitleiste),
  Audio, HLS, YouTube und Vimeo; Medienpool-Namen über den Port `Media` (Quellen, Standbild und Spuren des Hosts).
- YouTube/Vimeo mit `preload="none"`; mit Consent-Port im Platzhalter, Standbild vom eigenen Server.
- `Embed::rewrite()`: `<oembed>` (CKEditor 5, TinyMCE) und `<video>` aus Editoren → Player; Inhalte in `<template>`,
  `<consent-embed>` und vorhandenen Playern bleiben unberührt.
- `Head`: Stylesheet und Modul nur auf Seiten mit Player.
- Bundle `dist/` (≈ 960 KB, Hauptmodul 410 KB, Anbieter und Sprachen bei Bedarf), Oberfläche deutsch.
- Klassen `videojs-player…` (neutral, `rex-` gehört dem REDAXO-Core); `crossorigin` nur bei Spuren von anderer Adresse; DASH → Link.
- YouTube über `youtube-nocookie.com` (im Browser geprüft: Player von youtube-nocookie, keine Anfragen an doubleclick).
- Selbsttest: 37 Prüfungen.
