<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

use Klxm\VideojsBase\Testing\MemoryPorts;

/** php bin/selftest – checks without a host (MemoryPorts) */
final class SelfTest
{
    private int $ok = 0;
    private int $failed = 0;

    public static function run(): int
    {
        $t = new self();
        $t->sources();
        $t->player();
        $t->external();
        $t->embed();
        $t->head();
        $t->design();
        $t->dist();
        echo "\nvideojs_base selftest: {$t->ok} ok, {$t->failed} Fehler\n";
        return $t->failed > 0 ? 1 : 0;
    }

    private function check(bool $condition, string $label): void
    {
        $condition ? ++$this->ok : ++$this->failed;
        echo ($condition ? '  ok     ' : '  FEHLER ') . $label . "\n";
    }

    private function sources(): void
    {
        echo "Quellen (Source::detect)\n";
        $yt = Source::detect('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s');
        $this->check(Source::YOUTUBE === ($yt['kind'] ?? '') && 'dQw4w9WgXcQ' === $yt['id'] && 90 === ($yt['start'] ?? 0) && str_contains($yt['url'], 'youtube-nocookie.com'), 'YouTube mit Startzeit → youtube-nocookie');
        foreach (['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'] as $u) {
            $this->check('dQw4w9WgXcQ' === (Source::detect($u)['id'] ?? ''), "YouTube-Variante $u");
        }
        $vi = Source::detect('https://vimeo.com/76979871/abc123ef');
        $this->check(Source::VIMEO === ($vi['kind'] ?? '') && '76979871' === $vi['id'] && str_ends_with($vi['url'], '/abc123ef'), 'Vimeo mit Hash (nicht gelistet)');
        $this->check(Source::FILE === (Source::detect('/media/film.mp4?v=3')['kind'] ?? '') && 'video/mp4' === Source::detect('film.MP4')['type'], 'MP4 (auch mit Query, Großbuchstaben)');
        $this->check(Source::AUDIO === (Source::detect('podcast.mp3')['kind'] ?? ''), 'MP3 → Audio');
        $this->check(Source::HLS === (Source::detect('https://cdn.example.org/stream/index.m3u8')['kind'] ?? ''), 'HLS (.m3u8)');
        $this->check(null === Source::detect('https://example.org/page.html') && null === Source::detect(''), 'Unbekanntes → null');
        $this->check(Source::isMediaName('film.mp4') && !Source::isMediaName('/media/film.mp4') && !Source::isMediaName('https://x.org/a.mp4'), 'Medienpool-Name erkannt');
    }

    private function player(): void
    {
        echo "Player\n";
        $p = MemoryPorts::register();
        $html = Player::for('/media/film.mp4')->title('Film <1>')->captions('/media/film.de.vtt', 'de', 'Deutsch', true)->thumbnails('/media/film.thumbs.vtt')->ratio('4:3')->html();
        $this->check(str_starts_with($html, '<media-i18n lang="de"><video-player class="videojs-player videojs-player--r4-3">'), 'Hülle mit Sprache und Seitenverhältnis als Klasse');
        $this->check(str_contains($html, '<source src="/media/film.mp4" type="video/mp4">') && str_contains($html, 'title="Film &lt;1&gt;"'), 'Quelle mit Typ, Titel maskiert');
        $this->check(str_contains($html, '<track kind="captions" src="/media/film.de.vtt" srclang="de" label="Deutsch" default>'), 'Untertitel-Spur');
        $this->check(str_contains($html, '<track kind="metadata" label="thumbnails" src="/media/film.thumbs.vtt" default>'), 'Vorschaubilder für die Zeitleiste');
        $this->check(!str_contains($html, 'style='), 'kein style-Attribut (CSP)');
        $p->files['trailer.mp4'] = ['sources' => [['url' => '/media/trailer.webm', 'type' => 'video/webm'], ['url' => '/media/trailer.mp4', 'type' => 'video/mp4']], 'poster' => '/media/trailer.jpg',
            'tracks' => [['src' => '/media/trailer.de.vtt', 'kind' => 'subtitles', 'srclang' => 'de', 'label' => 'Deutsch']], 'title' => 'Trailer'];
        $html = Player::for('trailer.mp4')->html();
        $this->check(str_contains($html, '<video-player class="videojs-player videojs-player--r16-9" poster="/media/trailer.jpg">'), 'Standbild am Player (die Skin zeigt nur dieses)');
        $this->check(str_contains($html, 'src="/media/trailer.webm" type="video/webm"') && str_contains($html, 'poster="/media/trailer.jpg"') && str_contains($html, 'srclang="de"') && str_contains($html, 'title="Trailer"'), 'Medienpool: Quellen, Standbild, Spuren und Titel des Hosts');
        $html = Player::for('trailer.mp4')->source('/x/small.mp4', '', '(max-width: 600px)')->html();
        $this->check(str_contains($html, 'media="(max-width: 600px)"') && !str_contains($html, 'trailer.webm'), 'eigene Quellen ersetzen die des Hosts');
        $audio = Player::for('/media/podcast.mp3')->title('Folge 1')->html();
        $this->check(str_contains($audio, '<audio-player class="videojs-player videojs-player--audio">') && str_contains($audio, '<audio ') && !str_contains($audio, 'poster='), 'Audio-Player');
        $hls = Player::for('https://cdn.example.org/s/index.m3u8')->html();
        $this->check(str_contains($hls, '<hls-video src="https://cdn.example.org/s/index.m3u8"'), 'HLS-Element');
        $amb = Player::for('/media/loop.mp4')->ambient()->html();
        $this->check(str_contains($amb, ' autoplay') && str_contains($amb, ' muted') && str_contains($amb, ' loop'), 'Hintergrund-Schleife nur stumm');
        $this->check('' === Player::for('https://example.org/x.html')->html(), 'nicht abspielbar → leer');
        $this->check(str_contains(Player::for('/stream.mpd')->title('Live')->html(), '<a href="/stream.mpd">Live (DASH)</a>'), 'DASH → Link statt nichts');
        $plain = Player::for('https://cdn.example.org/film.mp4')->captions('/media/f.vtt', 'de', 'Deutsch')->html();
        $remote = Player::for('/media/film.mp4')->captions('https://cdn.example.org/f.vtt', 'de', 'Deutsch')->html();
        $this->check(!str_contains($plain, 'crossorigin') && str_contains($remote, 'crossorigin="anonymous"') && str_contains(Player::for('/a.mp4')->crossorigin()->html(), 'crossorigin'), 'crossorigin nur für Spuren von anderer Adresse (oder ausdrücklich)');
    }

    private function external(): void
    {
        echo "YouTube/Vimeo und Einwilligung\n";
        MemoryPorts::register();
        $html = Player::for('https://www.youtube.com/watch?v=dQw4w9WgXcQ')->title('Talk')->html();
        $this->check(str_contains($html, '<youtube-video src="https://www.youtube-nocookie.com/watch?v=dQw4w9WgXcQ" preload="none"') && str_contains($html, '<noscript>'), 'ohne Einwilligungs-Port: preload="none", noscript-Link');
        $p = MemoryPorts::register(true);
        $html = Player::for('https://vimeo.com/76979871')->title('Talk')->html();
        $this->check(str_starts_with($html, '<consent-embed service="vimeo"><template><media-i18n') && str_contains($html, '<vimeo-video '), 'mit Port: Player im Platzhalter');
        $this->check(str_contains($html, '<video-player class="videojs-player videojs-player--r16-9" poster="/thumbs/vimeo-76979871.jpg">') && '/thumbs/vimeo-76979871.jpg' === ($p->wrapped[0]['options']['poster'] ?? ''), 'Standbild vom eigenen Server – im Player und im Platzhalter');
        Player::for('https://youtu.be/dQw4w9WgXcQ')->poster('/media/still.jpg')->html();
        $this->check('/media/still.jpg' === ($p->wrapped[1]['options']['poster'] ?? ''), 'eigenes Standbild geht auch an den Platzhalter');
        MemoryPorts::register(false, true);
        $html = Player::for('https://www.youtube.com/watch?v=dQw4w9WgXcQ')->html();
        $this->check(str_contains($html, 'poster="/stills/youtube-dQw4w9WgXcQ.jpg"') && !str_contains($html, '<consent-embed'), 'ohne Einwilligungs-Port: Standbild über den Stills-Port');
        MemoryPorts::register(true, true);
        $html = Player::for('https://www.youtube.com/watch?v=dQw4w9WgXcQ')->html();
        $this->check(str_contains($html, 'poster="/thumbs/youtube-dQw4w9WgXcQ.jpg"') && !str_contains($html, '/stills/'), 'mit Einwilligungs-Port: dessen Standbild hat Vorrang');
        MemoryPorts::register(false, true);
        $this->check(str_contains(Player::for('https://youtu.be/dQw4w9WgXcQ')->poster('/media/own.jpg')->html(), 'poster="/media/own.jpg"'), 'eigenes Standbild vor dem Stills-Port');
    }

    private function embed(): void
    {
        echo "Editor-Inhalte (Embed::rewrite)\n";
        MemoryPorts::register(true);
        $out = Embed::rewrite('<p>a</p><figure class="media"><oembed url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></oembed></figure><p>b</p>');
        $this->check(str_contains($out, '<consent-embed service="youtube">') && !str_contains($out, '<oembed') && !str_contains($out, '<figure'), '<oembed> von YouTube → Player im Platzhalter');
        $out = Embed::rewrite('<video controls src="/media/film.mp4" poster="/media/still.jpg"><track kind="captions" src="/media/f.vtt" srclang="de" label="Deutsch" default></video>');
        $this->check(str_contains($out, '<video-player') && str_contains($out, 'poster="/media/still.jpg"') && str_contains($out, 'label="Deutsch" default'), '<video> aus dem Editor → Player mit Standbild und Spur');
        $mixed = Embed::rewrite('<oembed url="https://youtu.be/dQw4w9WgXcQ"></oembed><p>x</p><video controls src="/media/b.mp4"></video>');
        $this->check(1 === substr_count($mixed, '<youtube-video') && str_contains($mixed, '<source src="/media/b.mp4"') && !str_contains($mixed, '<video controls'), 'YouTube vor einem Editor-Video: beide umgewandelt (kein Treffer in <video-skin>)');
        $done = Embed::rewrite($out);
        $this->check($done === $out, 'zweiter Durchlauf ändert nichts');
        $tpl = '<template><oembed url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></oembed></template>';
        $this->check(Embed::rewrite($tpl) === $tpl, 'Inhalt in <template> bleibt unberührt');
        $unknown = '<oembed url="https://example.org/page"></oembed>';
        $this->check(Embed::rewrite($unknown) === $unknown, 'unbekannter Anbieter bleibt');
        $this->check('4/3' === Player::nearestRatio(1440, 1080) && '16/9' === Player::nearestRatio(640, 360) && '9/16' === Player::nearestRatio(1080, 1920) && '3/2' === Player::nearestRatio(1600, 1000), 'Seitenverhältnis aus den Maßen (nächstliegendes)');
        $hero = '<video data-hero-video muted loop playsinline autoplay src="/media/hero.mp4"></video>';
        $this->check(Embed::rewrite($hero) === $hero, '<video> ohne controls (Hintergrund/Deko) bleibt unverändert');
        $off = '<video controls data-videojs="off" src="/media/a.mp4"></video><oembed data-no-videojs url="https://youtu.be/dQw4w9WgXcQ"></oembed>';
        $this->check(Embed::rewrite($off) === $off, 'data-videojs="off" / data-no-videojs: Element bleibt unverändert');
        $this->check(str_contains(Embed::rewrite('<video controls="controls" src="/media/a.mp4"></video>'), '<video-player'), 'TinyMCE-Mediendialog (controls="controls") → Player');
        $iframe = '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="X"></iframe>';
        $this->check(Embed::rewrite($iframe) === $iframe && str_contains(Embed::rewrite($iframe, ['iframes' => true]), '<youtube-video'), 'iframes nur auf Wunsch');
    }

    private function head(): void
    {
        echo "Einbindung (Head)\n";
        MemoryPorts::register();
        $page = '<html><head><title>x</title></head><body>' . Player::for('/a.mp4')->html() . '</body></html>';
        $out = Head::inject($page);
        $this->check(str_contains($out, '<script data-videojs-base type="module" src="/assets/videojs/videojs.js"></script></head>'), 'Modul und Stylesheet vor </head>');
        $this->check(Head::inject($out) === $out && Head::inject('<html><head></head><body>x</body></html>') === '<html><head></head><body>x</body></html>', 'nur einmal und nur mit Player');
    }

    private function design(): void
    {
        echo "Gestaltung (Design)\n";
        $clean = Design::clean(['accent' => '#0071a5', 'radius' => '8px', 'font' => 'Inter, sans-serif', 'border' => 'red;}body{display:none', 'focus' => 'url(x)', 'unknown' => '#fff']);
        $this->check(['accent' => '#0071a5', 'radius' => '8px', 'font' => 'Inter, sans-serif'] === $clean, 'nur gültige Werte, keine Ausbrüche aus der Regel');
        $this->check(['fit' => 'contain'] === Design::clean(['fit' => 'contain']) && [] === Design::clean(['fit' => 'fill']) && ':root{--videojs-fit:contain}' === Design::css(['fit' => 'contain']), 'fit: nur cover/contain, landet im CSS');
        $this->check(':root{--videojs-accent:#0071a5;--videojs-radius:8px}' === Design::css(['accent' => '#0071a5', 'radius' => '8px']) && '' === Design::css([]), 'CSS aus den Werten, leer ohne Werte');
        MemoryPorts::register();
        $neutral = Player::for('/a.mp4')->skin('neutral')->html();
        $this->check(str_contains($neutral, '<video-neutral-skin class="videojs-player__skin">') && str_contains(Player::for('/a.mp3')->skin('neutral')->html(), '<audio-neutral-skin'), 'Skin „neutral“ für Video und Audio');
        Player::defaults(['skin' => 'neutral']);
        $this->check(str_contains(Player::for('/a.mp4')->html(), '<video-neutral-skin') && str_contains(Player::for('/a.mp4')->skin('default')->html(), '<video-skin'), 'Standard-Skin der Hülle, im Aufruf überschreibbar');
        Player::defaults(['skin' => 'default']);
        $dir = sys_get_temp_dir() . '/videojs-selftest-' . bin2hex(random_bytes(3));
        $a = Design::file($dir, ['accent' => '#0071a5']);
        $b = Design::file($dir, ['accent' => '#e8590c']);
        $this->check(null !== $a && null !== $b && $a !== $b && 1 === preg_match('~^videojs-design-[0-9a-f]{12}\.css$~', (string) $b)
            && !is_file($dir . '/' . $a) && ':root{--videojs-accent:#e8590c}' === trim((string) file_get_contents($dir . '/' . $b)), 'Design-Datei mit Prüfsumme, alte wird entfernt (strenge CSP)');
        $this->check(null === Design::file($dir, []) && [] === glob($dir . '/*.css'), 'ohne Werte keine Datei');
        @rmdir($dir);
        $page = Head::inject('<html><head></head><body><video-player></video-player></body></html>', '/assets/videojs-design-abc.css');
        $this->check(str_contains($page, '<link data-videojs-base rel="stylesheet" href="/assets/videojs-design-abc.css">') && !str_contains($page, '<style'), 'Head bindet die Design-Datei per <link> ein');
    }

    private function dist(): void
    {
        echo "Gebaute Dateien (dist/)\n";
        $dir = dirname(__DIR__) . '/dist/';
        $this->check(is_file($dir . 'videojs.js') && is_file($dir . 'videojs.css'), 'dist/videojs.js und dist/videojs.css vorhanden');
        $js = (string) @file_get_contents($dir . 'videojs.js');
        $this->check(str_contains($js, 'youtube-video') && !str_contains($js, 'www.youtube.com/iframe_api'), 'YouTube wird erst bei Bedarf geladen (nicht im Hauptmodul)');
    }
}
