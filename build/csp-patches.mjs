// Strict CSP (style-src without 'unsafe-inline'): Video.js 10 injects <style> elements and style="" attributes in a
// few places. Both count as inline styles. These patches switch them to the CSSOM (constructable stylesheets,
// element.style), which CSP allows. Every replacement must match exactly – the build fails otherwise, so a Video.js
// update that changes these places is noticed (re-check them, then adjust the patterns).

const ADOPT = `function __vjsAdopt(root, css) {
	if (typeof globalThis.CSSStyleSheet !== "undefined" && root && "adoptedStyleSheets" in root) {
		try {
			const sheet = new globalThis.CSSStyleSheet();
			sheet.replaceSync(css);
			root.adoptedStyleSheets = [...root.adoptedStyleSheets, sheet];
			return true;
		} catch {}
	}
	return false;
}
`;

export const PATCHES = [
    {
        // not CSP, same mechanism: the audio player is only its control bar – let it follow the player's corners
        // (--media-border-radius ← --videojs-radius, default 0) instead of the skin's fixed pill shape
        file: /@videojs\/html\/dist\/default\/define\/audio\/(skin2|neutral-skin2)\.js$/,
        replace: [[
            `.audio-controls-content{z-index:20;`,
            `.audio-controls-content{z-index:20;border-radius:var(--media-border-radius,var(--media-controls-radius))!important;`,
        ]],
    },
    {
        // global rules of the skins: document.adoptedStyleSheets instead of <style> in <head>
        file: /@videojs\/utils\/dist\/dom\/shadow-styles\.js$/,
        replace: [[
            `function ensureGlobalStyle(id, css) {
	const doc = globalThis.document;
	if (!doc || doc.getElementById(id)) return;
	const style = doc.createElement("style");`,
            `${ADOPT}const __vjsGlobalStyles = new Set();
function ensureGlobalStyle(id, css) {
	const doc = globalThis.document;
	if (!doc || doc.getElementById(id) || __vjsGlobalStyles.has(id)) return;
	__vjsGlobalStyles.add(id);
	if (__vjsAdopt(doc, css)) return;
	const style = doc.createElement("style");`,
        ]],
    },
    {
        // poster and thumbnail: shadow styles via adoptedStyleSheets
        file: /@videojs\/html\/dist\/default\/ui\/(poster|thumbnail)\/element\.js$/,
        replace: [[
            `		const style = document.createElement("style");
		style.textContent = SHADOW_CSS;
		this.#shadow.append(style, document.createElement("slot"), this.#fallback);`,
            `		if (__vjsAdopt(this.#shadow, SHADOW_CSS)) this.#shadow.append(document.createElement("slot"), this.#fallback);
		else {
			const style = document.createElement("style");
			style.textContent = SHADOW_CSS;
			this.#shadow.append(style, document.createElement("slot"), this.#fallback);
		}`,
        ]],
        prepend: ADOPT,
    },
    {
        // <media-icon>: icons come as SVG strings via innerHTML; the spinner carries <style> and style="" – move them
        // into an adopted stylesheet of the icon's root and into element.style
        file: /@videojs\/html\/dist\/default\/icons\/dist\/element\/base\.js$/,
        replace: [[
            `			if (this.innerHTML !== svg) this.innerHTML = svg;`,
            `			if (this.__vjsSvg !== svg) {
				this.__vjsSvg = svg;
				const sheets = [];
				const html = svg.replace(/<style>([\\s\\S]*?)<\\/style>/g, (m, css) => (sheets.push(css), "")).replace(/\\sstyle="([^"]*)"/g, ' data-vjs-style="$1"');
				this.innerHTML = html;
				const root = this.getRootNode();
				for (const css of sheets) __vjsAdoptOnce(root, css);
				for (const el of this.querySelectorAll("[data-vjs-style]")) {
					el.style.cssText = el.getAttribute("data-vjs-style");
					el.removeAttribute("data-vjs-style");
				}
			}`,
        ]],
        prepend: ADOPT + `const __vjsAdopted = new WeakMap();
function __vjsAdoptOnce(root, css) {
	const done = __vjsAdopted.get(root) ?? new Set();
	__vjsAdopted.set(root, done);
	if (done.has(css)) return;
	done.add(css);
	__vjsAdopt(root, css);
}
`,
    },
    {
        // props with a style string (positions of sliders, popovers …): element.style instead of the attribute
        file: /@videojs\/core\/dist\/default\/dom\/utils\/element-props\.js$/,
        replace: [[
            `	else element.setAttribute(key, String(value));`,
            `	else if (key === "style" && element.style) element.style.cssText = String(value);
	else element.setAttribute(key, String(value));`,
        ]],
    },
];

/** esbuild plugin applying PATCHES */
export function cspPatches() {
    return {
        name: 'csp-patches',
        setup(build) {
            const used = new Set();
            build.onLoad({ filter: /@videojs\/.*\.js$/ }, async (args) => {
                const patch = PATCHES.find((p) => p.file.test(args.path.replaceAll('\\', '/')));
                if (!patch) {
                    return undefined;
                }
                const { readFile } = await import('node:fs/promises');
                let code = await readFile(args.path, 'utf8');
                for (const [from, to] of patch.replace) {
                    if (!code.includes(from)) {
                        throw new Error(`csp-patches: pattern not found in ${args.path} – Video.js changed, adjust build/csp-patches.mjs`);
                    }
                    code = code.replace(from, to);
                }
                used.add(patch);
                return { contents: (patch.prepend ?? '') + code, loader: 'js' };
            });
            build.onEnd(() => {
                const missing = PATCHES.filter((p) => !used.has(p));
                if (missing.length) {
                    throw new Error('csp-patches: not applied to ' + missing.map((p) => p.file).join(', '));
                }
            });
        },
    };
}
