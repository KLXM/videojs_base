# videojs_base

Gemeinsamer Kern des **Video.js-Players** für REDAXO 5 ([FriendsOfREDAXO/videojs](https://github.com/FriendsOfREDAXO/videojs)),
REDAXO 6 ([KLXM/videojs](https://github.com/KLXM/videojs)) und KLXM Studio. Er erzeugt das Markup für
[Video.js 10](https://videojs.org) (Web Components), wandelt Editor-Inhalte in Player um und bringt das fertige Bundle mit.
Die Hüllen verbinden ihn über wenige Schnittstellen mit Medienpool, Sprache und Einwilligung.

- **Dateien** (MP4, WebM, mehrere Quellen, Standbild), **Audio** (MP3, M4A, OGG …), **HLS**-Streams
- **YouTube und Vimeo** ohne Datenübertragung vor dem Abspielen; mit Einwilligungsverwaltung im 2-Klick-Platzhalter
- **Untertitel, Kapitel, Vorschaubilder** auf der Zeitleiste; Oberfläche in der Sprache der Seite
- **Editor-Inhalte:** `<oembed>` aus CKEditor 5/TinyMCE und `<video>` aus Medien-Dialogen werden zu Playern
- **CSP-tauglich:** kein Inline-Code, keine `style`-Attribute, keine `<style>`-Elemente – auch nicht aus Video.js selbst
  (`style-src 'self'` reicht; Details in `build/csp-patches.mjs`)

## Verwendung

```php
use Klxm\VideojsBase\Player;

// Datei aus dem Medienpool – Quellen, Standbild und Spuren liefert die Hülle
echo Player::for('trailer.mp4')->title('Trailer')->html();

// Datei mit eigenen Angaben
echo Player::for('/media/vortrag.mp4')
    ->title('Vortrag')
    ->poster('vortrag.jpg')
    ->captions('vortrag.de.vtt', 'de', 'Deutsch', true)
    ->chapters('vortrag.kapitel.vtt', 'de')
    ->thumbnails('vortrag.storyboard.vtt')
    ->ratio('16/9')
    ->html();

// YouTube/Vimeo – lädt nichts vom Anbieter, bis jemand abspielt bzw. einwilligt
echo Player::for('https://www.youtube.com/watch?v=…')->title('Interview')->html();

// Audio, HLS, Hintergrund-Schleife (immer stumm)
echo Player::for('folge-12.mp3')->title('Podcast, Folge 12')->html();
echo Player::for('https://cdn.example.org/live/index.m3u8')->title('Livestream')->html();
echo Player::for('loop.mp4')->ambient()->html();
```

Weitere Methoden: `source($url, $type, $media)` (zusätzliche Fassung, z. B. kleinere Datei für Telefone),
`subtitles()`, `track()`, `loop()`, `muted()`, `preload()`, `audio()`, `lang()`, `addClass()`, `id()`, `crossorigin()`.

Klassen am Player: `videojs-player`, `videojs-player--r16-9` (Seitenverhältnis), `videojs-player--audio`, `videojs-player__skin`.
`crossorigin` setzt der Player nur, wenn Untertitel oder Vorschaubilder von einer absoluten Adresse kommen – sonst spielten
fremde Dateien ohne CORS-Header nicht ab. DASH ist nicht im Bundle; statt eines Players erscheint ein Link.

**Editor-Inhalte** (im Ausgabefilter der Hülle, vor dem der Einwilligungsverwaltung):

```php
$html = Klxm\VideojsBase\Embed::rewrite($html);                    // <oembed>, <video>
$html = Klxm\VideojsBase\Embed::rewrite($html, ['iframes' => true]); // auch YouTube-/Vimeo-iframes
$html = Klxm\VideojsBase\Head::inject($html);                      // CSS + Modul nur auf Seiten mit Player
```

Zum Player wird nur ein `<video>` mit `controls`; Videos ohne Bedienelemente (Hintergrund, Deko, `autoplay muted loop`)
bleiben, wie sie sind. Einzelne Elemente lassen sich mit `data-videojs="off"` (oder `data-no-videojs`) ausnehmen.

## Schnittstellen für Hüllen

```php
use Klxm\VideojsBase\Ports;

Ports::register($assets, $media, $texts);   // Pflicht
Ports::registerConsent($consent);           // optional
Ports::registerStills($stills);             // optional
```

| Port | Aufgabe |
|---|---|
| `Assets::url($file)` | öffentliche Adresse der Dateien in `dist/` |
| `Media::resolve($name)` | Datei des Medienpools: `sources` (mehrere Fassungen mit `type`/`media`), `poster`, `tracks`, `width`, `height`, `title`, `alt` |
| `Media::url($name)` | öffentliche Adresse beliebiger Medien (Standbild, VTT) |
| `Texts::language()` | Sprache der Seite (`de`, `en` …) |
| `Consent::wrap($service, $html, $options)` | Player hinter dem Platzhalter (consent_kit: `<consent-embed><template>`) |
| `Consent::poster($service, $id)` | Standbild von YouTube/Vimeo vom eigenen Server (consent_kit: Thumbnail-Proxy) |
| `Stills::still($service, $id)` | Standbild von YouTube/Vimeo vom eigenen Server, wenn kein Consent-Port registriert ist (z. B. einmal geholt und in den Assets der Hülle abgelegt). Ist ein Consent-Port da, wird dieser Port nicht gefragt. |

## Zusammenspiel

- **consent_kit:** YouTube/Vimeo-Player stecken mit Consent-Port im `<consent-embed>`. Nach der Einwilligung klont
  consent_kit das Template; das Modul erkennt das neue `<youtube-video>` und lädt den Anbieter-Teil nach. Ohne eigenes
  Standbild setzt consent_kit das Standbild über den eigenen Server. `Embed::rewrite()` läuft vor dem Ausgabefilter von
  consent_kit; der lässt vorhandene Platzhalter in Ruhe.
- **TinyMCE (REDAXO 5), TipTap (REDAXO 6):** beide speichern Videos als `<oembed>` bzw. `<video>` – `Embed::rewrite()`
  macht daraus Player.

## Gestaltung

**Skin:** `default` (Milchglas) oder `neutral` (schlicht) – je Player mit `->skin('neutral')` oder als Standard der Hülle
mit `Player::defaults(['skin' => 'neutral'])`. Die Neutral-Skins lädt das Bundle nur bei Bedarf.

**Design-Seiten der Hüllen** bauen auf `Klxm\VideojsBase\Design` auf: `Design::VARIABLES` (Name → Typ, Standard von
Video.js; Typ `keyword` mit erlaubten Wörtern in `Design::KEYWORDS`), `Design::clean($werte)` (nur gültige Werte) und `Design::css($werte)` (z. B. `:root{--videojs-accent:#0071a5}`) und `Design::file($ordner, $werte)` (dasselbe als Datei
`videojs-design-{prüfsumme}.css` für strenge CSP; einbinden mit `Head::inject($html, $adresseDerDatei)`).

Video.js bringt seine Skins selbst mit. Anpassen über CSS-Variablen an einem Elternelement oder `:root`:

| Variable | wirkt auf |
|---|---|
| `--videojs-accent`, `--videojs-accent-text` | Fortschritt, aktive Elemente, Schrift darauf |
| `--videojs-radius`, `--videojs-border` | Ecken (Standard `0px`, eckig), Rahmen |
| `--videojs-fit` | `cover` (Standard: Standbild und Video füllen den Player, keine Balken) oder `contain` (alles sichtbar, ggf. Balken); im Vollbild immer vollständig |
| `--videojs-focus` | Fokusrahmen |
| `--videojs-font` | Schrift (Standard: die der Seite) |
| `--videojs-scale` | Größe der Bedienelemente (Standard `16px`) |

Ohne Angabe: eckig, ohne Balken, sonst die Standards von Video.js. Das Seitenverhältnis kommt ohne `ratio()` aus den Maßen der
Datei im Medienpool (nächstliegendes). Seitenverhältnisse: `16/9`, `4/3`, `1/1`, `9/16`, `21/9`, `3/2`.

## Entwicklung

```bash
php bin/selftest                       # Selbsttest ohne Host
cd build && npm ci && npm run build    # dist/ neu bauen (wird eingecheckt)
```

Regeln für Beiträge: [AGENTS.md](AGENTS.md). Video.js-Version nur über `build/package.json`; Dependabot schlägt Updates vor,
die CI prüft, dass `dist/` zum Build passt.

## Lizenz

[MIT](LICENSE), KLXM Crossmedia GmbH. Das Bundle in `dist/` enthält Video.js (Apache-2.0) und Lit (BSD-3-Clause), siehe
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
