/**
 * Look and tiles, picked by their pictures. The admin of Grav 2 loads this file for fields of the type
 * "tessella", admin/templates loads it in the admin of Grav 1.7.
 *
 * The field "look" shows every look with the name of the site. Any other field holds the number
 * behind the tiles and shows twelve drawings to choose from.
 */
const TAG = window.__GRAV_FIELD_TAG;

class TessellaField extends HTMLElement {
	#field = {};
	#value = null;
	#kit = null;
	#numbers = [];
	#look = 'lisbon';
	#timer = 0;

	set field(field) {
		this.#field = field || {};
		try {
			this.#kit = JSON.parse(this.#field.content);
		} catch {
			this.#kit = null;
		}
		this.#draw();
	}
	get field() { return this.#field; }

	set value(value) {
		if (value !== this.#value) {
			this.#value = value;
			this.#draw();
		}
	}
	get value() { return this.#value; }

	connectedCallback() {
		this.#draw();
		document.addEventListener('tessella:look', this.#hear);
		// The other field of the form may not be there yet
		this.#timer = setTimeout(() => this.#isLook() && this.#tell(), 300);
	}
	disconnectedCallback() {
		document.removeEventListener('tessella:look', this.#hear);
		clearTimeout(this.#timer);
	}

	#isLook() { return /(^|\.)look$/.test(this.#field.name || ''); }
	#tell() { document.dispatchEvent(new CustomEvent('tessella:look', { detail: this.#value || 'lisbon' })); }
	#hear = (event) => {
		if (!this.#isLook() && event.detail !== this.#look) {
			this.#look = event.detail;
			this.#draw();
		}
	};

	#pick(value) {
		this.#value = value;
		this.#draw();
		this.dispatchEvent(new CustomEvent('change', { detail: value, bubbles: true }));
		if (this.#isLook()) {
			this.#tell();
		}
	}

	#draw() {
		if (!this.isConnected || !this.#field.name) {
			return;
		}
		if (!this.#kit) {
			this.#plain();
			return;
		}
		const root = this.shadowRoot || this.attachShadow({ mode: 'open' });
		const focus = root.activeElement?.dataset.value;
		const { looks, words } = this.#kit;
		const text = (string) => string.replace(/[&<>"]/g, (sign) => `&#${sign.charCodeAt(0)};`);
		const button = (value, chosen, inside) => `<button type="button" data-value="${text(String(value))}" aria-pressed="${chosen}">${inside}</button>`;

		let html;
		if (this.#isLook()) {
			const now = looks[this.#value] ? this.#value : 'lisbon';
			html = Object.entries(looks).map(([name, look]) => {
				if (look.font && !TessellaField.fonts.has(look.font)) {
					TessellaField.fonts.add(look.font);
					document.fonts.add(new FontFace(look.font, `url("${look.font}")`, { weight: '100 900' }));
				}
				const style = `background:${look.colors.base};color:${look.colors.a};font:${look.weight} 1.2rem/1.2 '${look.font}',sans-serif`;
				return button(name, name === now, this.#mosaic(words, name, 0, look.colors, 6, 3, 2) + `<span style="${style}">${text(look.title)}</span>`);
			}).join('');
		} else {
			const now = Number(this.#value) || 0;
			const look = looks[this.#look] ? this.#look : 'lisbon';
			if (!this.#numbers.includes(now)) {
				this.#numbers = [now, ...[...Array(12).keys()].filter((number) => number !== now)].slice(0, 12);
			}
			html = this.#numbers.map((number) => button(number, number === now, this.#mosaic(words, look, number, looks[look].colors, 6, 3, 2))).join('')
				+ '<button type="button" class="more" aria-label="+"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h3c6 0 4 10 10 10h3M4 17h3c2 0 3-1 4-2.5M13 9.5C14 8 15 7 17 7h3M17 4l3 3-3 3M17 14l3 3-3 3"/></svg></button>';
		}
		root.innerHTML = `<style>
			:host { display: block; }
			div { display: grid; grid-template-columns: repeat(auto-fill, minmax(${this.#isLook() ? 11 : 8}rem, 1fr)); gap: 0.75rem; }
			button { display: flex; flex-direction: column; padding: 0; border: 0; background: none; color: inherit; cursor: pointer; outline: 1px solid rgb(127 127 127 / 0.35); }
			button:hover { outline: 2px solid currentColor; }
			button:focus-visible { outline: 3px solid currentColor; outline-offset: 3px; }
			button[aria-pressed="true"] { outline: 4px solid currentColor; outline-offset: 2px; }
			button svg { display: block; width: 100%; }
			button span { box-sizing: border-box; width: 100%; padding: 0.6rem 0.75rem; text-align: start; }
			.more { align-items: center; justify-content: center; min-height: 4rem; }
			.more svg { width: 1.75rem; }
		</style><div role="group" aria-label="${text(this.#field.label || '')}">${html}</div>`;
		root.querySelectorAll('[data-value]').forEach((one) => one.addEventListener('click', () => {
			this.#pick(this.#isLook() ? one.dataset.value : Number(one.dataset.value));
		}));
		root.querySelector('.more')?.addEventListener('click', () => {
			const now = Number(this.#value) || 0;
			this.#numbers = [now, ...Array.from({ length: 11 }, () => 12 + Math.floor(Math.random() * 999988))];
			this.#draw();
		});
		if (focus) {
			root.querySelector(`[data-value="${CSS.escape(focus)}"]`)?.focus();
		}
	}

	/** Without the drawings: a plain field */
	#plain() {
		const options = this.#field.options;
		const list = Array.isArray(options) ? options : Object.entries(options || {}).map(([value, label]) => ({ value, label }));
		const input = document.createElement(this.#isLook() ? 'select' : 'input');
		list.forEach(({ value, label }) => input.add?.(new Option(label, value)));
		input.value = this.#value ?? '';
		input.addEventListener('change', () => this.#pick(this.#isLook() ? input.value : Number(input.value) || 0));
		this.replaceChildren(input);
	}

	/** The same drawing as Mosaic::draw() in classes/Mosaic.php */
	#mosaic(words, name, seed, colors, cols, rows, large) {
		let state = TessellaField.crc32(`${name}|${seed}|${words}`);
		const next = (max) => {
			state = (state * 1664525 + 1013904223) % 4294967296;
			return Math.floor(state / 4096) % Math.max(1, max);
		};
		for (let i = 0; i < 5; i++) {
			next(2);
		}
		const accents = ['1', '2', '3', '4'];
		const lead = accents.splice(next(4), 1)[0];
		const second = accents.splice(next(3), 1)[0];
		const tones = [lead, second, 'b', 'a', accents[0]];

		const taken = new Set();
		const placed = [];
		for (let tries = 40; large > 0 && tries > 0; tries--) {
			const x = next(cols - 1);
			const y = next(rows - 1);
			const cells = [`${x},${y}`, `${x + 1},${y}`, `${x},${y + 1}`, `${x + 1},${y + 1}`];
			if (!cells.some((cell) => taken.has(cell))) {
				cells.forEach((cell) => taken.add(cell));
				placed.push([x, y, 2]);
				large--;
			}
		}
		for (let y = 0; y < rows; y++) {
			for (let x = 0; x < cols; x++) {
				if (!taken.has(`${x},${y}`)) {
					placed.push([x, y, 1]);
				}
			}
		}

		const set = this.#kit.sets[name];
		let last = '';
		return `<svg viewBox="0 0 ${cols * 100} ${rows * 100}" aria-hidden="true">${placed.map(([x, y, size]) => {
			const ground = next(100) < 45 ? tones[0] : tones[next(tones.length)];
			let rest = tones.filter((tone) => tone !== ground);
			const first = rest[next(rest.length)];
			rest = rest.filter((tone) => tone !== first);
			const other = rest[next(rest.length)];
			let shape = set[next(set.length)];
			if (shape === last) {
				shape = set[next(set.length)];
			}
			last = shape;
			const fills = [ground, first, other].map((tone) => `fill="${colors[tone]}"`);
			const art = this.#kit.shapes[shape].replace(/class="([012])"/g, (all, number) => fills[number]);
			const turns = next(4);
			return `<g transform="translate(${x * 100} ${y * 100})${size > 1 ? ' scale(2)' : ''}${turns ? ` rotate(${turns * 90} 50 50)` : ''}"><path ${fills[0]} shape-rendering="crispEdges" d="M0 0H100V100H0Z"/>${art}</g>`;
		}).join('')}</svg>`;
	}

	static fonts = new Set();

	static crc32(string) {
		let crc = -1;
		for (const byte of new TextEncoder().encode(string)) {
			crc ^= byte;
			for (let i = 0; i < 8; i++) {
				crc = (crc >>> 1) ^ (0xedb88320 & -(crc & 1));
			}
		}
		return (crc ^ -1) >>> 0;
	}
}

if (!customElements.get(TAG)) {
	customElements.define(TAG, TessellaField);
}
