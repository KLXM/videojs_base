// Video.js 10 for REDAXO (klxm/videojs_base) – one module for every page with a player.
// Player, skins (video/audio) and German texts load at once; providers (YouTube, Vimeo, HLS) only when such an
// element appears – also later, when consent_kit clones the player from <consent-embed><template> after consent.
import '@videojs/html/video/player';
import '@videojs/html/video/skin';
import '@videojs/html/audio/player';
import '@videojs/html/audio/skin';
import '@videojs/html/i18n';
import '@videojs/html/i18n/locales/de/register';

const providers = {
    // the plain skins only when a page uses them (Design::SKINS 'neutral')
    'video-neutral-skin': () => import('@videojs/html/video/neutral-skin'),
    'audio-neutral-skin': () => import('@videojs/html/audio/neutral-skin'),
    'youtube-video': () => import('@videojs/html/media/youtube-video'),
    'vimeo-video': () => import('@videojs/html/media/vimeo-video'),
    'hls-video': () => import('@videojs/html/media/hls-video'),
};
const requested = new Set();

function load(tag) {
    if (requested.has(tag) || customElements.get(tag)) return;
    requested.add(tag);
    providers[tag]().catch((error) => console.error('[videojs] ' + tag, error));
}

// iOS Safari loads a <video> with <track> children but never starts it (also without Video.js). Player.php puts the
// tracks into <template data-videojs-tracks>; they join the video once it plays.
const deferred = new WeakSet();

function deferTracks(root) {
    const templates = root.matches?.('video > template[data-videojs-tracks]') ? [root] : root.querySelectorAll?.('video > template[data-videojs-tracks]') ?? [];
    for (const template of templates) {
        const video = template.parentElement;
        if (deferred.has(video)) continue;
        deferred.add(video);
        video.addEventListener('playing', () => {
            const current = video.querySelector(':scope > template[data-videojs-tracks]');
            if (!current) return;
            current.remove();
            video.append(current.content);
        }, { once: true });
    }
}

function scan(root) {
    for (const tag of Object.keys(providers)) {
        if (root.localName === tag || root.querySelector?.(tag)) load(tag);
    }
    deferTracks(root);
}

scan(document);
new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (node.nodeType === 1) scan(node);
        }
    }
}).observe(document.documentElement, { childList: true, subtree: true });
