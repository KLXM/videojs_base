<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

/**
 * Markup of a Video.js 10 player (web components) for one source:
 *
 *     echo Player::for('trailer.mp4')->title('Trailer')->captions('trailer.de.vtt', 'de', 'Deutsch', true)->html();
 *     echo Player::for('https://www.youtube.com/watch?v=…')->title('Vortrag')->html();
 *
 * Media pool names are resolved through Ports::media() (web versions, still and tracks of the host are taken over
 * unless the call sets its own). YouTube/Vimeo get preload="none" and, with a consent port, sit behind its
 * placeholder. No style attributes (CSP): the aspect ratio is a class, see dist/videojs.css.
 */
final class Player
{
    public const RATIOS = ['16/9', '4/3', '1/1', '9/16', '21/9', '3/2'];

    private string $title = '';
    private string $poster = '';
    private string $ratio = '16/9';
    private bool $ratioSet = false;
    private string $lang = '';
    private string $preload = 'metadata';
    private string $thumbnails = '';
    private bool $autoplay = false;
    private bool $muted = false;
    private bool $loop = false;
    private bool $audio = false;
    /** @var list<array{url: string, type: string, media?: string}> */
    private array $sources = [];
    /** @var list<array{src: string, kind: string, srclang: string, label: string, default?: bool}> */
    private array $tracks = [];
    /** @var list<string> */
    private array $classes = [];
    private string $id = '';
    private ?bool $crossorigin = null;
    private string $skin = '';
    private static string $defaultSkin = 'default';

    private function __construct(private readonly string $source)
    {
    }

    public static function for(string $source): self
    {
        return new self($source);
    }

    /** Defaults of the host (design page), e.g. Player::defaults(['skin' => 'neutral']) while booting */
    public static function defaults(array $defaults): void
    {
        if (isset($defaults['skin'])) {
            self::$defaultSkin = Design::skin((string) $defaults['skin']);
        }
    }

    /** default (frosted glass) | neutral (plain) – see Design::SKINS */
    public function skin(string $skin): self
    {
        $this->skin = Design::skin($skin);
        return $this;
    }

    public function title(string $title): self
    {
        $this->title = trim($title);
        return $this;
    }

    /** Still before playback: media pool name or address */
    public function poster(string $poster): self
    {
        $this->poster = trim($poster);
        return $this;
    }

    public function ratio(string $ratio): self
    {
        $ratio = str_replace([':', ' '], ['/', ''], $ratio);
        $this->ratio = in_array($ratio, self::RATIOS, true) ? $ratio : '16/9';
        $this->ratioSet = true;
        return $this;
    }

    /** Language of the player labels (default: Ports::texts()->language()) */
    public function lang(string $lang): self
    {
        $this->lang = 1 === preg_match('~^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$~', $lang) ? $lang : '';
        return $this;
    }

    /** Additional/alternative file of the same video (e.g. WebM next to MP4, a small version for phones) */
    public function source(string $url, string $type = '', string $media = ''): self
    {
        $type = '' !== $type ? $type : (Source::detect($url)['type'] ?? '');
        $this->sources[] = ['url' => $url, 'type' => $type] + ('' !== $media ? ['media' => $media] : []);
        return $this;
    }

    public function captions(string $src, string $srclang, string $label, bool $default = false): self
    {
        return $this->track('captions', $src, $srclang, $label, $default);
    }

    public function subtitles(string $src, string $srclang, string $label, bool $default = false): self
    {
        return $this->track('subtitles', $src, $srclang, $label, $default);
    }

    public function chapters(string $src, string $srclang, string $label = ''): self
    {
        return $this->track('chapters', $src, $srclang, '' !== $label ? $label : 'Chapters');
    }

    /** Storyboard VTT for previews on the timeline (cue text: image#xywh=…) */
    public function thumbnails(string $src): self
    {
        $this->thumbnails = trim($src);
        return $this;
    }

    public function track(string $kind, string $src, string $srclang, string $label, bool $default = false): self
    {
        if (in_array($kind, ['captions', 'subtitles', 'chapters', 'descriptions', 'metadata'], true) && '' !== trim($src)) {
            $this->tracks[] = ['src' => trim($src), 'kind' => $kind, 'srclang' => $srclang, 'label' => $label] + ($default ? ['default' => true] : []);
        }
        return $this;
    }

    /** Decorative loop without sound (autoplay is only allowed muted) */
    public function ambient(): self
    {
        $this->autoplay = $this->muted = $this->loop = true;
        return $this;
    }

    public function loop(bool $loop = true): self
    {
        $this->loop = $loop;
        return $this;
    }

    public function muted(bool $muted = true): self
    {
        $this->muted = $muted;
        return $this;
    }

    /** none | metadata | auto (external services always none) */
    public function preload(string $preload): self
    {
        $this->preload = in_array($preload, ['none', 'metadata', 'auto'], true) ? $preload : 'metadata';
        return $this;
    }

    /** Force the audio player (e.g. for an MP4 that only carries sound) */
    public function audio(bool $audio = true): self
    {
        $this->audio = $audio;
        return $this;
    }

    public function addClass(string $class): self
    {
        foreach (preg_split('~\s+~', trim($class)) ?: [] as $c) {
            if (1 === preg_match('~^[A-Za-z_][\w-]*$~', $c)) {
                $this->classes[] = $c;
            }
        }
        return $this;
    }

    /** CORS for media and tracks: null = automatic (only when tracks/previews come from an absolute address) */
    public function crossorigin(?bool $crossorigin = true): self
    {
        $this->crossorigin = $crossorigin;
        return $this;
    }

    public function id(string $id): self
    {
        $this->id = 1 === preg_match('~^[A-Za-z][\w-]*$~', $id) ? $id : '';
        return $this;
    }

    /** Closest of RATIOS to the real size of a file – the player gets the format of the video, without bars */
    public static function nearestRatio(int $width, int $height): string
    {
        $target = log($width / $height);
        $best = '16/9';
        $distance = INF;
        foreach (self::RATIOS as $ratio) {
            [$w, $h] = explode('/', $ratio);
            $d = abs(log((int) $w / (int) $h) - $target);
            if ($d < $distance) {
                [$best, $distance] = [$ratio, $d];
            }
        }

        return $best;
    }

    /** Markup of the player, or '' when the source is not playable */
    public function html(): string
    {
        $media = Source::isMediaName($this->source) && Ports::registered() ? Ports::media()->resolve($this->source) : null;
        $detected = null !== $media ? null : Source::detect($this->source);
        if (null === $media && null === $detected) {
            return '';
        }

        if (!$this->ratioSet && (int) ($media['width'] ?? 0) > 0 && (int) ($media['height'] ?? 0) > 0) {
            $this->ratio = self::nearestRatio((int) $media['width'], (int) $media['height']);
        }
        $lang = '' !== $this->lang ? $this->lang : (Ports::registered() ? Ports::texts()->language() : 'en');
        $title = '' !== $this->title ? $this->title : (string) ($media['title'] ?? '');

        if (null !== $detected && in_array($detected['kind'], [Source::YOUTUBE, Source::VIMEO], true)) {
            return $this->external($detected, $title, $lang);
        }
        if (null !== $detected && Source::DASH === $detected['kind']) {
            // not in the bundle (dash.js is large) – a link instead of nothing, so editors notice; convert to HLS or MP4
            return '<p class="videojs-player__fallback"><a href="' . self::e($detected['url']) . '">' . self::e('' !== $title ? $title : 'Video') . ' (DASH)</a></p>';
        }

        $sources = [] !== $this->sources ? $this->sources : ($media['sources'] ?? [['url' => $detected['url'], 'type' => $detected['type']]]);
        $tracks = [] !== $this->tracks ? $this->tracks : ($media['tracks'] ?? []);
        $poster = '' !== $this->poster ? $this->url($this->poster) : (string) ($media['poster'] ?? '');
        $isAudio = $this->audio || Source::AUDIO === ($detected['kind'] ?? '') || ([] !== $sources && str_starts_with((string) $sources[0]['type'], 'audio/'));
        $isHls = Source::HLS === ($detected['kind'] ?? '') || ([] !== $sources && 'application/x-mpegurl' === strtolower((string) $sources[0]['type']));

        $trackUrls = array_merge(array_map(fn (array $t): string => $this->url($t['src']), $tracks), '' !== $this->thumbnails ? [$this->url($this->thumbnails)] : []);
        $cors = $this->crossorigin ?? [] !== array_filter($trackUrls, static fn (string $u): bool => 1 === preg_match('~^(https?:)?//~i', $u));
        $attributes = $this->mediaAttributes($title, $poster, $isAudio, $cors);
        if ($isHls) {
            $inner = '<hls-video src="' . self::e((string) $sources[0]['url']) . '"' . $attributes . '>' . self::trackTags($tracks, $this->thumbnails) . '</hls-video>';
        } else {
            $tag = $isAudio ? 'audio' : 'video';
            $inner = '<' . $tag . $attributes . '>';
            foreach ($sources as $source) {
                $inner .= '<source src="' . self::e($this->url((string) $source['url'])) . '"'
                    . ('' !== (string) ($source['type'] ?? '') ? ' type="' . self::e((string) $source['type']) . '"' : '')
                    . ('' !== (string) ($source['media'] ?? '') ? ' media="' . self::e((string) $source['media']) . '"' : '') . '>';
            }
            $trackTags = self::trackTags(array_map(fn (array $t): array => ['src' => $this->url($t['src'])] + $t, $tracks), $isAudio ? '' : $this->url($this->thumbnails));
            // iOS Safari loads a <video> with <track> children but never starts it (also without Video.js). The tracks
            // wait in a template and join the video once it plays (videojs.js).
            $inner .= '' === $trackTags || $isAudio ? $trackTags : '<template data-videojs-tracks>' . $trackTags . '</template>';
            $inner .= self::fallback($sources, $title, $isAudio) . '</' . $tag . '>';
        }

        return $this->wrap($inner, $lang, $isAudio, $isAudio ? '' : $poster);
    }

    /** @param array{kind: string, url: string, type: string, id?: string, start?: int} $detected */
    private function external(array $detected, string $title, string $lang): string
    {
        $service = $detected['kind'];
        $id = (string) ($detected['id'] ?? '');
        $poster = '' !== $this->poster ? $this->url($this->poster) : '';
        // still from the own server: consent port first (consent_kit), otherwise the stills port of the host
        if ('' === $poster && Ports::hasConsent()) {
            $poster = (string) Ports::consent()->poster($service, $id);
        } elseif ('' === $poster && '' !== $id && Ports::hasStills()) {
            $poster = (string) Ports::stills()->still($service, $id);
        }
        $tag = $service . '-video';
        $inner = '<' . $tag . ' src="' . self::e($detected['url']) . '" preload="none"'
            . ('' !== $poster ? ' poster="' . self::e($poster) . '"' : '')
            . ('' !== $title ? ' title="' . self::e($title) . '"' : '')
            . ($this->loop ? ' loop' : '') . ($this->muted ? ' muted' : '') . '></' . $tag . '>';
        $html = $this->wrap($inner, $lang, false, $poster);

        if (!Ports::hasConsent()) {
            return $html . self::noscript($detected['url'], $title, $service);
        }
        // the placeholder gets the same still: consent managers find stills only in iframes, not in <youtube-video>
        $options = ['ratio' => $this->ratio] + ('' !== $title ? ['title' => $title] : []) + ('' !== $poster ? ['poster' => $poster] : []);

        return Ports::consent()->wrap($service, $html, $options);
    }

    /** The skin shows the player's poster (<video-player poster>); a poster on <video> is only the browser's own */
    private function wrap(string $inner, string $lang, bool $audio, string $poster = ''): string
    {
        $classes = array_merge(['videojs-player', $audio ? 'videojs-player--audio' : 'videojs-player--r' . str_replace('/', '-', $this->ratio)], $this->classes);
        $type = $audio ? 'audio' : 'video';
        $skin = $type . ('neutral' === ('' !== $this->skin ? $this->skin : self::$defaultSkin) ? '-neutral' : '') . '-skin';

        return '<media-i18n lang="' . self::e($lang) . '"><' . $type . '-player class="' . self::e(implode(' ', array_unique($classes))) . '"' . ('' !== $this->id ? ' id="' . self::e($this->id) . '"' : '')
            . ('' !== $poster ? ' poster="' . self::e($poster) . '"' : '') . '>'
            . '<' . $skin . ' class="videojs-player__skin">' . $inner . '</' . $skin . '></' . $type . '-player></media-i18n>';
    }

    private function mediaAttributes(string $title, string $poster, bool $audio, bool $cors): string
    {
        $a = ' preload="' . ($this->autoplay ? 'auto' : $this->preload) . '"';
        if (!$audio) {
            $a .= ' playsinline' . ('' !== $poster ? ' poster="' . self::e($poster) . '"' : '');
        }
        if ('' !== $title) {
            $a .= ' title="' . self::e($title) . '"';
        }
        // Tracks/previews from another host need CORS – but crossorigin also applies to the media file itself, so set
        // it only then: external MP4/HLS without Access-Control-Allow-Origin would not play at all
        if ($cors) {
            $a .= ' crossorigin="anonymous"';
        }

        return $a . ($this->autoplay ? ' autoplay' : '') . ($this->muted || $this->autoplay ? ' muted' : '') . ($this->loop ? ' loop' : '');
    }

    /** @param list<array{src: string, kind: string, srclang: string, label: string, default?: bool}> $tracks */
    private static function trackTags(array $tracks, string $thumbnails): string
    {
        $out = '';
        foreach ($tracks as $track) {
            $out .= '<track kind="' . self::e($track['kind']) . '" src="' . self::e($track['src']) . '" srclang="' . self::e($track['srclang']) . '" label="' . self::e($track['label']) . '"' . (!empty($track['default']) ? ' default' : '') . '>';
        }
        if ('' !== $thumbnails) {
            // Video.js reads previews only from a default metadata track labelled "thumbnails"
            $out .= '<track kind="metadata" label="thumbnails" src="' . self::e($thumbnails) . '" default>';
        }

        return $out;
    }

    /** @param list<array{url: string, type: string, media?: string}> $sources */
    private static function fallback(array $sources, string $title, bool $audio): string
    {
        $url = (string) ($sources[0]['url'] ?? '');
        return '' === $url ? '' : '<a href="' . self::e($url) . '">' . self::e('' !== $title ? $title : ($audio ? 'Audio' : 'Video')) . '</a>';
    }

    private static function noscript(string $url, string $title, string $service): string
    {
        $name = Source::YOUTUBE === $service ? 'YouTube' : 'Vimeo';
        $watch = Source::YOUTUBE === $service ? str_replace('youtube-nocookie.com', 'youtube.com', $url) : $url;

        return '<noscript><p class="videojs-player__noscript"><a href="' . self::e($watch) . '" rel="noopener" target="_blank">'
            . self::e(('' !== $title ? $title . ' – ' : '') . $name) . '</a></p></noscript>';
    }

    /** Media pool name → public address (through the port); addresses stay as they are */
    private function url(string $value): string
    {
        if ('' === $value || !Source::isMediaName($value) || !Ports::registered()) {
            return $value;
        }
        return Ports::media()->url($value) ?? $value;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
